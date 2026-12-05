<?php

declare(strict_types=1);

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['BE']['customPermOptions']['cauceReports'] = [
    'header' => 'Reportes Cauce',
    'items' => [
        'moderate' => ['Moderar reportes e intervenciones'],
        'publishCommuniques' => ['Redactar y publicar comunicados'],
    ],
];
