<?php

declare(strict_types=1);

namespace Cauce\Reports\Controller;

use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsController]
final class ModerationController
{
    private const REPORT_ACTIONS = ['publish', 'reject', 'intervene', 'resolve'];
    private const COMMUNIQUE_ACTIONS = ['draft', 'save_communique', 'publish_communique'];

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $GLOBALS['BE_USER'];
        $moderate = $backendUser->isAdmin() || $backendUser->check('custom_options', 'cauceReports:moderate');
        $publishCommuniques = $backendUser->isAdmin() || $backendUser->check('custom_options', 'cauceReports:publishCommuniques');
        if (!$moderate && !$publishCommuniques) {
            return new HtmlResponse('Acceso denegado.', 403);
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
                    } else {
                        $status = $this->workflow->transition($code, $action, (string)($body['note'] ?? ''));
                        $message = 'Estado actual: ' . $status;
                    }
                } catch (WorkflowException $exception) {
                    $message = $exception->getMessage();
                } finally {
                    $GLOBALS['BE_USER'] = $backendUser;
                }
            }
        }
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Reportes Cauce', 'Moderación');
        $view->assignMultiple([
            'reports' => $publishCommuniques
                ? $this->communiques->enrichQueue($this->workflow->moderationQueue(onlyCommuniqueCandidates: !$moderate))
                : $this->workflow->moderationQueue(),
            'canModerate' => $moderate,
            'token' => $protection->generateToken('cauceReports', 'transition'),
            'message' => $message,
        ]);
        return $view->renderResponse('Moderation/Index');
    }
}
