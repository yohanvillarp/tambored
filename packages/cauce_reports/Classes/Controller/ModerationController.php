<?php

declare(strict_types=1);

namespace Cauce\Reports\Controller;

use Cauce\Reports\Backend\ModerationMap;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Image\ImageRejected;
use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Doctrine\DBAL\Exception as DatabaseException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsController]
final class ModerationController
{
    private const ROUTE = 'web_cauce_reports';
    private const REPORT_ACTIONS = ['publish', 'reject', 'intervene', 'resolve', 'request_information', 'return_review', 'withdraw', 'upload', 'share_evidence', 'hide_evidence', 'edit'];
    private const COMMUNIQUE_ACTIONS = ['draft', 'save_communique', 'publish_communique'];
    private const CONFIRM_ACTIONS = ['publish', 'reject', 'withdraw', 'publish_communique'];
    private const SCOPES = ['participacion', 'ambiente'];
    private const STATUSES = [ReportStatus::PENDING, ReportStatus::NEEDS_INFORMATION, ...ReportStatus::PUBLIC_STATUSES, ReportStatus::REJECTED];
    private const PROVENANCES = ['operational', 'synthetic', 'historical', 'reference', 'unverified'];

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
        private readonly UriBuilder $uriBuilder,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'];
        $moderate = $user->isAdmin() || $user->check('custom_options', 'cauceReports:moderate');
        $publishCommuniques = $user->isAdmin() || $user->check('custom_options', 'cauceReports:publishCommuniques');
        if (!$moderate && !$publishCommuniques) {
            return new HtmlResponse('Acceso denegado.', 403);
        }

        $method = $request->getMethod();
        if (!in_array($method, ['GET', 'POST'], true)) {
            return new HtmlResponse('', 405, ['Allow' => 'GET, POST']);
        }
        $query = $request->getQueryParams();
        $filters = array_filter([
            'scope' => $this->filterValue($query, 'scope', self::SCOPES),
            'status' => $this->filterValue($query, 'status', self::STATUSES),
            'provenance' => $this->filterValue($query, 'provenance', self::PROVENANCES),
            'case' => $this->caseCode($this->value($query, 'case')),
            'page' => max(1, min(100000, (int)$this->value($query, 'page'))),
        ]);
        $caseCode = $this->caseCode($this->value($query, 'detail'));
        if ($method === 'GET' && isset($query['evidence'])) {
            if (!$moderate) {
                return new HtmlResponse('Acceso denegado.', 403);
            }
            try {
                $file = $this->workflow->moderationEvidence($caseCode, (int)$this->value($query, 'evidence'));
                $stream = new Stream('php://temp', 'wb+');
                $stream->write($file['bytes']);
                $stream->rewind();
                return new Response($stream, 200, [
                    'Content-Type' => $file['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
                ]);
            } catch (WorkflowException | ResourceDoesNotExistException) {
                return new HtmlResponse('Evidencia no disponible.', 404);
            }
        }

        $protection = GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest($request);
        $view = $this->moduleTemplateFactory->create($request);
        if ($method === 'POST') {
            $body = $request->getParsedBody();
            $body = is_array($body) ? $body : [];
            $action = $this->value($body, 'action');
            if (!(($moderate && in_array($action, self::REPORT_ACTIONS, true))
                || ($publishCommuniques && in_array($action, self::COMMUNIQUE_ACTIONS, true)))) {
                return new HtmlResponse('Acción no autorizada.', 403);
            }
            if ($caseCode === '' || $caseCode !== $this->caseCode($this->value($body, 'publicCode'))
                || !$protection->validateToken($this->value($body, 'formToken'), 'cauceReports', 'transition', $caseCode)) {
                return new HtmlResponse('El formulario expiró. Abre la ficha y vuelve a intentarlo.', 403, ['Cache-Control' => 'private, no-store']);
            }
            $severity = ContextualFeedbackSeverity::OK;
            try {
                $revision = null;
                if (in_array($action, self::CONFIRM_ACTIONS, true)) {
                    if ($this->value($body, 'confirmedAction') !== $action) {
                        throw new WorkflowException('confirmation_required');
                    }
                    $rawRevision = $this->value($body, 'revision');
                    if (!ctype_digit($rawRevision)) {
                        throw new WorkflowException('stale_report');
                    }
                    $revision = (int)$rawRevision;
                }
                $message = $this->executeAction($request, $body, $caseCode, $action, (int)$user->user['uid'], $revision);
            } catch (WorkflowException | ImageRejected $exception) {
                $severity = ContextualFeedbackSeverity::ERROR;
                $message = $this->label('error.' . $exception->getMessage(), 'No se pudo aplicar el cambio. Revisa los datos y el estado del caso.');
            } catch (DatabaseException | \RuntimeException $exception) {
                GeneralUtility::makeInstance(LogManager::class)->getLogger(self::class)->error(
                    'No se pudo completar una operación de moderación.',
                    ['action' => $action, 'exceptionType' => $exception::class],
                );
                $severity = ContextualFeedbackSeverity::ERROR;
                $message = 'No se pudo completar la operación. Revisa la ficha antes de volver a intentarlo.';
            } finally {
                $GLOBALS['BE_USER'] = $user;
            }
            $view->addFlashMessage($message, severity: $severity);
            return new RedirectResponse($this->url($filters + ['detail' => $caseCode]), 303);
        }

        $pageRenderer = GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->loadJavaScriptModule('@cauce/reports/moderation.js');
        $pageRenderer->addCssFile('EXT:cauce_reports/Resources/Public/Css/moderation.css');
        $view->setTitle('Reportes Cauce', 'Moderación');
        $pagination = $this->workflow->moderationQueue(onlyCommuniqueCandidates: !$moderate, filters: $filters);
        $filters['page'] = $pagination['page'];
        $reports = [];
        foreach ($pagination['items'] as $report) {
            $report['detailUrl'] = $this->url($filters + ['detail' => $report['publicCode']]);
            $reports[] = $this->labelCase($report);
        }
        $detail = $caseCode !== '' ? $this->workflow->moderationDetail($caseCode, $moderate) : null;
        if ($detail !== null) {
            $detail = $this->labelCase($detail);
            if ($publishCommuniques) {
                [$detail] = $this->communiques->enrichQueue([$detail]);
            }
            if ($moderate) {
                $detail['categoryLabel'] = $this->label('category.' . $detail['category'], $detail['categoryTitle']);
                $detail['categoryOptions'] = array_map(fn (array $category): array => [
                    'value' => $category['identifier'],
                    'label' => $this->label('category.' . $category['identifier'], $category['title']),
                    'selected' => $category['identifier'] === $detail['category'],
                ], $detail['categoryOptions']);
                $detail['location'] = ModerationMap::forLocation($detail['latitude'], $detail['longitude']);
                foreach ($detail['evidence'] as &$image) {
                    $image['url'] = $this->url(['detail' => $caseCode, 'evidence' => (int)$image['uid']]);
                    $image['roleLabel'] = $this->label('evidence.' . $image['role'], 'Fotografía');
                }
                unset($image);
                foreach ($detail['history'] as &$event) {
                    $event['receipt'] = $event['from'] === '' && $event['actor'] === 'citizen';
                    $event['withdrawal'] = $event['actor'] === 'moderator_withdraw';
                    $event['noteLabel'] = match (true) {
                        $event['receipt'] => 'Recepción inicial',
                        $event['withdrawal'] => 'Motivo interno del retiro',
                        ($event['from'] === ReportStatus::NEEDS_INFORMATION && $event['actor'] === 'citizen') || $event['actor'] === 'citizen_account' => 'Respuesta del ciudadano',
                        default => 'Registro interno',
                    };
                    $event['fromLabel'] = $this->label('status.' . $event['from'], 'Recepción');
                    $event['toLabel'] = $this->label('status.' . $event['to'], 'Estado registrado');
                    $event['actorLabel'] = $event['username'] ?: ($event['backendActor'] > 0
                        ? 'Usuario de backend #' . $event['backendActor']
                        : $this->label('actor.' . $event['actor'], 'Equipo editorial'));
                }
                unset($event);
            }
        }
        $route = $this->uriBuilder->buildUriFromRoute(self::ROUTE);
        parse_str($route->getQuery(), $parameters);
        $view->assignMultiple([
            'reports' => $reports,
            'detail' => $detail,
            'caseNotFound' => $caseCode !== '' && $detail === null,
            'listUrl' => $this->url($filters),
            'filterAction' => (string)$route->withQuery(''),
            'filterToken' => (string)($parameters['token'] ?? ''),
            'scopeOptions' => $this->options('scope', self::SCOPES, $filters['scope'] ?? ''),
            'statusOptions' => $this->options('status', $moderate ? self::STATUSES : [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], $filters['status'] ?? ''),
            'provenanceOptions' => $this->options('provenance', self::PROVENANCES, $filters['provenance'] ?? ''),
            'editScopeOptions' => $this->options('scope', self::SCOPES, $detail['scope'] ?? ''),
            'caseFilter' => $filters['case'] ?? '',
            'canModerate' => $moderate,
            'confirmationCancel' => $this->label('confirmation.cancel', 'Cancelar'),
            'confirmationClose' => $this->label('confirmation.close', 'Cerrar diálogo'),
            'confirmationPublish' => $this->label('confirmation.publish', 'Publicar reporte'),
            'confirmationReject' => $this->label('confirmation.reject', 'Cerrar sin publicar'),
            'confirmationWithdraw' => $this->label('confirmation.withdraw', 'Retirar publicación'),
            'confirmationCommunique' => $this->label('confirmation.publish_communique', 'Publicar comunicado'),
            'postAction' => $this->url($filters + ['detail' => $caseCode]),
            'formToken' => $caseCode !== '' ? $protection->generateToken('cauceReports', 'transition', $caseCode) : '',
            'pagination' => $pagination,
            'previousUrl' => $filters['page'] > 1 ? $this->url(array_replace($filters, ['page' => $filters['page'] - 1])) : '',
            'nextUrl' => $filters['page'] < $pagination['pages'] ? $this->url(array_replace($filters, ['page' => $filters['page'] + 1])) : '',
        ]);
        return $view->renderResponse('Moderation/Index');
    }

    private function executeAction(ServerRequestInterface $request, array $body, string $code, string $action, int $actor, ?int $revision): string
    {
        switch ($action) {
            case 'draft':
                $draft = $this->communiques->draft($code);
                return $draft['origin'] === 'live'
                    ? 'Propuesta guardada como borrador. Revísala antes de publicar.'
                    : 'Borrador de referencia guardado. Revísalo antes de publicar.';
            case 'save_communique':
            case 'publish_communique':
                $saved = $this->communiques->save(
                    $code, $this->value($body, 'communiqueTitle'), $this->value($body, 'communiqueBody'), $action === 'publish_communique', $revision,
                );
                return $saved['status'] === 'published' ? 'Comunicado publicado.' : 'Borrador guardado.';
            case 'upload':
                $upload = $request->getUploadedFiles()['photo'] ?? null;
                if (!$upload instanceof UploadedFileInterface || $upload->getError() !== UPLOAD_ERR_OK || ($upload->getSize() ?? 0) > 8_000_000) {
                    throw new WorkflowException('invalid_evidence');
                }
                $this->workflow->uploadModerationEvidence($code, $this->value($body, 'role'), $upload->getStream()->read(8_000_001));
                return 'Evidencia interna registrada.';
            case 'share_evidence':
            case 'hide_evidence':
                $share = $action === 'share_evidence';
                $this->workflow->setEvidenceVisibility($code, (int)$this->value($body, 'evidenceUid'), $share);
                return $share ? 'Evidencia autorizada para publicación.' : 'Evidencia retirada de la vista pública.';
            case 'edit':
                $this->workflow->editModeratedReport(
                    $code, $this->value($body, 'title'), $this->value($body, 'description'), $this->value($body, 'category'),
                    $this->value($body, 'scope'), $this->value($body, 'editVersion'), $actor,
                );
                return 'Información del reporte guardada.';
            default:
                $status = $this->workflow->transition(
                    $code, $action, $this->value($body, 'note'), $this->value($body, 'publicSummary'),
                    $this->value($body, 'citizenMessage'), $actor, $revision,
                );
                return $action === 'withdraw'
                    ? 'Publicación retirada. El reporte volvió a revisión.'
                    : 'Estado actualizado. ' . $this->label('status.' . $status, 'Consulta el historial.');
        }
    }

    private function labelCase(array $case): array
    {
        return $case + [
            'statusLabel' => $this->label('status.' . $case['status'], 'Estado registrado'),
            'scopeLabel' => $this->label('scope.' . $case['scope'], 'Sin ámbito'),
            'provenanceLabel' => $this->label('provenance.' . $case['provenance'], 'Sin verificar'),
        ];
    }

    private function options(string $prefix, array $values, string $selected): array
    {
        return array_map(fn (string $value): array => [
            'value' => $value, 'label' => $this->label($prefix . '.' . $value, $value), 'selected' => $value === $selected,
        ], $values);
    }

    private function label(string $key, string $fallback): string
    {
        return $GLOBALS['LANG']->sL('LLL:EXT:cauce_reports/Resources/Private/Language/locallang_mod.xlf:' . $key) ?: $fallback;
    }

    private function filterValue(array $data, string $key, array $allowed): string
    {
        $value = $this->value($data, $key);
        return in_array($value, $allowed, true) ? $value : '';
    }

    private function value(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : '';
    }

    private function caseCode(string $value): string
    {
        $value = strtoupper(trim($value));
        return preg_match('/^CAU-[A-Z0-9-]{1,28}$/D', $value) ? $value : '';
    }

    private function url(array $arguments): string
    {
        return (string)$this->uriBuilder->buildUriFromRoute(self::ROUTE, $arguments);
    }
}
