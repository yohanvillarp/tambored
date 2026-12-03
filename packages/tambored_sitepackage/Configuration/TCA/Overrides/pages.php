<?php

declare(strict_types=1);

defined('TYPO3') or die();

$GLOBALS['TCA']['pages']['columns']['tx_tambored_sitepackage_sitekey'] = [
    'label' => 'Clave de sitio Cauce',
    'config' => [
        'type' => 'input',
        'size' => 32,
        'max' => 64,
    ],
];
