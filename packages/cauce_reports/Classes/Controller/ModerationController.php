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
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsController]
final class ModerationController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $protection = GeneralUtility::makeInstance(FormProtectionFactory::class)->createFromRequest($request);
        $body = $request->getParsedBody();
        $message = '';
        if (is_array($body) && is_string($body['action'] ?? null) && $body['action'] !== '') {
            $token = is_string($body['token'] ?? null) ? $body['token'] : '';
            if (!$protection->validateToken($token, 'cauceReports', 'transition')) {
                $message = 'El formulario expiró. Vuelve a intentarlo.';
            } else {
                try {
                    $code = (string)($body['publicCode'] ?? '');
                    $action = (string)$body['action'];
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
                }
            }
        }
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('Reportes Cauce', 'Moderación');
        $view->assignMultiple([
            'reports' => $this->communiques->enrichQueue($this->workflow->moderationQueue()),
            'token' => $protection->generateToken('cauceReports', 'transition'),
            'message' => $message,
        ]);
        return $view->renderResponse('Moderation/Index');
    }
}
