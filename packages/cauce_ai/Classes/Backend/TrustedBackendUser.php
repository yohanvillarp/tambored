<?php

declare(strict_types=1);

namespace Cauce\Ai\Backend;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Prepara el usuario de backend de CLI para escrituras de DataHandler
 * iniciadas por un servicio del servidor, también desde una petición web.
 */
final class TrustedBackendUser
{
    public function authenticate(): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if ($backendUser instanceof BackendUserAuthentication && (int)($backendUser->user['uid'] ?? 0) > 0) {
            return;
        }
        $backendUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $backendUser->dontSetCookie = true;
        $backendUser->setBeUserByName('_cli_');
        if ((int)($backendUser->user['uid'] ?? 0) === 0) {
            throw new \RuntimeException('No existe el usuario de backend _cli_.');
        }
        $backendUser->fetchGroupData();
        $GLOBALS['BE_USER'] = $backendUser;
    }
}
