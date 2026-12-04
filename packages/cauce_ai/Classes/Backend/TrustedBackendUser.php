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
        // Las escrituras de reportes las hace el usuario de sistema. Así el alta
        // pública y la moderación no dependen de los permisos de página del editor.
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
