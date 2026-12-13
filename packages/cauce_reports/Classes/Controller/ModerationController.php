<?php

declare(strict_types=1);

namespace Cauce\Reports\Controller;

use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use Cauce\Reports\Image\ImageRejected;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsController]
final class ModerationController
{
    private const REPORT_ACTIONS = ['publish', 'reject', 'intervene', 'resolve', 'request_information', 'return_review', 'upload', 'share_evidence', 'hide_evidence'];
    private const COMMUNIQUE_ACTIONS = ['draft', 'save_communique', 'publish_communique'];

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
        private readonly UriBuilder $uriBuilder,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $GLOBALS['BE_USER'];
        $moderate = $backendUser->isAdmin() || $backendUser->check('custom_options', 'cauceReports:moderate');
        $publishCommuniques = $backendUser->isAdmin() || $backendUser->check('custom_options', 'cauceReports:publishCommuniques');
        if (!$moderate && !$publishCommuniques) {
            return new HtmlResponse('Acceso denegado.', 403);
        }

        $filters = $request->getQueryParams();
        $caseCode = is_string($filters['case'] ?? null) ? $filters['case'] : '';
        if (isset($filters['evidence'])) {
            if (!$moderate) {
                return new HtmlResponse('Acceso denegado.', 403);
            }
            try {
                $file = $this->workflow->moderationEvidence($caseCode, (int)$filters['evidence']);
                $stream = new Stream('php://temp', 'wb+');
                $stream->write($file['bytes']);
                $stream->rewind();
                return new Response($stream, 200, [
                    'Content-Type' => $file['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
                ]);
            } catch (WorkflowException | \TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException) {
                return new HtmlResponse('Evidencia no disponible.', 404);
            }
        }

        $body = $request->getParsedBody();
        $action = is_array($body) && is_string($body['action'] ?? null) ? $body['action'] : '';
        if ($action !== '' && !(($moderate && in_array($action, self::REPORT_ACTIONS, true))
            || ($publishCommuniques && in_array($action, self::COMMUNIQUE_ACTIONS, true)))) {
            return new HtmlResponse('Acción no autorizada.', 403);
        }

        $protection = GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest($request);
        $message = '';
        if ($action !== '') {
            $token = is_string($body['token'] ?? null) ? $body['token'] : '';
            if (!$protection->validateToken($token, 'cauceReports', 'transition')) {
                $message = 'El formulario expiró. Vuelve a intentarlo.';
            } else {
                try {
                    $code = (string)($body['publicCode'] ?? '');
                    if ($action === 'draft') {
                        $draft = $this->communiques->draft($code);
                        $message = 'Borrador listo (' . $draft['origin'] . '). Revísalo antes de publicar.';
                    } elseif ($action === 'save_communique' || $action === 'publish_communique') {
                        $saved = $this->communiques->save(
                            $code,
                            (string)($body['communiqueTitle'] ?? ''),
                            (string)($body['communiqueBody'] ?? ''),
                            $action === 'publish_communique',
                        );
                        $message = $saved['status'] === 'published' ? 'Comunicado publicado.' : 'Borrador guardado.';
                    } elseif ($action === 'upload') {
                        $upload = $request->getUploadedFiles()['photo'] ?? null;
                        if (!$upload instanceof \Psr\Http\Message\UploadedFileInterface || $upload->getError() !== UPLOAD_ERR_OK
                            || ($upload->getSize() ?? 0) > 8_000_000
                        ) {
                            throw new WorkflowException('Selecciona una imagen válida de hasta 8 MB.');
                        }
                        $this->workflow->uploadModerationEvidence($code, (string)($body['role'] ?? ''), $upload->getStream()->read(8_000_001));
                        $message = 'Evidencia interna registrada.';
                    } elseif ($action === 'share_evidence' || $action === 'hide_evidence') {
                        $this->workflow->setEvidenceVisibility($code, (int)($body['evidenceUid'] ?? 0), $action === 'share_evidence');
                        $message = 'Visibilidad de la evidencia actualizada.';
                    } else {
                        $status = $this->workflow->transition($code, $action, (string)($body['note'] ?? ''), (string)($body['publicSummary'] ?? ''));
                        $message = 'Estado actual: ' . $status;
                    }
                } catch (WorkflowException | ImageRejected $exception) {
                    $message = $exception->getMessage();
                } finally {
                    $GLOBALS['BE_USER'] = $backendUser;
                }
            }
        }
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Reportes Cauce', 'Moderación');
        $reports = $this->workflow->moderationQueue(onlyCommuniqueCandidates: !$moderate, filters: $filters);
        if ($publishCommuniques) {
            $reports = $this->communiques->enrichQueue($reports);
        }
        $detail = $moderate && $caseCode !== '' ? $this->workflow->moderationDetail($caseCode) : null;
        if ($detail !== null) {
            foreach ($detail['evidence'] as &$image) {
                $image['url'] = (string)$this->uriBuilder->buildUriFromRoute('web_cauce_reports', [
                    'case' => $caseCode, 'evidence' => (int)$image['uid'],
                ]);
            }
            unset($image);
        }
        if ($moderate) {
            foreach ($reports as &$report) {
                $report['detailUrl'] = (string)$this->uriBuilder->buildUriFromRoute('web_cauce_reports', ['case' => $report['publicCode']]);
            }
            unset($report);
        }
        $query = $this->uriBuilder->buildUriFromRoute('web_cauce_reports');
        $view->assignMultiple([
            'reports' => $reports,
            'detail' => $detail,
            'filterAction' => (string)$query->withQuery(''),
            'filterToken' => $this->routeToken($query->getQuery()),
            'scopeFilter' => is_string($filters['scope'] ?? null) ? $filters['scope'] : '',
            'statusFilter' => is_string($filters['status'] ?? null) ? $filters['status'] : '',
            'caseFilter' => $caseCode,
            'canModerate' => $moderate,
            'token' => $protection->generateToken('cauceReports', 'transition'),
            'message' => $message,
        ]);
        return $view->renderResponse('Moderation/Index');
    }

    private function routeToken(string $query): string
    {
        parse_str($query, $parameters);
        return (string)($parameters['token'] ?? '');
    }
}
