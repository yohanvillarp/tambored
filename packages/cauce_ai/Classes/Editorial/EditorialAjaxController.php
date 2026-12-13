<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\JsonResponse;

#[AsController]
final class EditorialAjaxController
{
    public function __construct(
        private readonly EditorialAssistant $assistant,
        private readonly EditorialFieldAccess $access,
        private readonly FormProtectionFactory $forms,
    ) {}

    public function proposeAction(ServerRequestInterface $request): JsonResponse
    {
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || (int)($user->user['uid'] ?? 0) < 1) {
            return new JsonResponse(['error' => 'forbidden'], 403);
        }
        $raw = $request->getBody()->read(20_001);
        $input = strlen($raw) <= 20_000 ? json_decode($raw, true) : null;
        if (!is_array($input)) {
            return new JsonResponse(['error' => 'invalid_input'], 400);
        }
        $table = is_string($input['table'] ?? null) ? $input['table'] : '';
        $field = is_string($input['field'] ?? null) ? $input['field'] : '';
        $uid = is_int($input['uid'] ?? null) ? $input['uid'] : 0;
        $token = is_string($input['token'] ?? null) ? $input['token'] : '';
        if (!$this->access->allows($user, $table, $uid, $field) || !$this->forms->createFromRequest($request)
            ->validateToken($token, 'cauceEditorial', 'propose', $table . ':' . $uid . ':' . $field)
        ) {
            return new JsonResponse(['error' => 'forbidden'], 403);
        }
        if (($input['confirmed'] ?? null) !== true) {
            return new JsonResponse(['error' => 'confirmation_required'], 400);
        }
        try {
            $operation = is_string($input['operation'] ?? null) ? $input['operation'] : '';
            $source = is_string($input['text'] ?? null) ? trim($input['text']) : '';
            $result = $this->assistant->propose((int)$user->user['uid'], $operation, $table, $source);
            return new JsonResponse($result, headers: ['Cache-Control' => 'private, no-store']);
        } catch (\DomainException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getMessage() === 'limit' ? 429 : 400);
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'provider_unavailable'], 503);
        }
    }
}
