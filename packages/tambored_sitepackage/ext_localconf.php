<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Los enlaces de consulta seleccionan contenido en el navegador sin variar el HTML de TYPO3.
$GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'] = array_values(array_unique(array_merge(
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'],
    ['codigo', 'caso', 'pagina-casos', 'buscar-caso', 'origen-caso', 'estado-caso', 'categoria-caso', 'volver', 'scenario', 'documento', 'pagina', 'atractivo', 'tramite'],
)));

// Personalización nativa del backend de TYPO3 14.3 para el entorno editorial de Cauce
$GLOBALS['TYPO3_CONF_VARS']['SYS']['sitename'] = 'Cauce — Madre de Dios';

$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['backend'] = array_merge(
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['backend'] ?? [],
    [
        'loginLogo' => 'EXT:tambored_sitepackage/Resources/Public/Brand/cauce-logo-light.svg',
        'loginLogoAlt' => 'Cauce — Desarrollo y gestión territorial en Madre de Dios',
        'loginHighlightColor' => '#1F5C43',
        'loginFootnote' => 'Cauce · Entorno editorial sobre TYPO3 CMS',
        'loginBackgroundImage' => 'fileadmin/cauce/territorio/puerto-maldonado-aerea.jpg',
        'backendLogo' => 'EXT:tambored_sitepackage/Resources/Public/Brand/cauce-isotipo-light.svg',
        'backendFavicon' => 'EXT:tambored_sitepackage/Resources/Public/Brand/favicon.svg',
    ]
);

// Proveedor nativo de acceso editorial de Cauce (mantiene autenticación, CSRF y recuperación de TYPO3)
$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['backend']['loginProviders'][1433416747]['provider']
    = \TamboRed\Sitepackage\Backend\LoginProvider\CauceLoginProvider::class;
