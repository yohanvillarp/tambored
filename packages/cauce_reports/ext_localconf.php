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


// Record search decisions outside the public document root with bounded rotation.
$GLOBALS['TYPO3_CONF_VARS']['LOG']['Cauce']['Reports']['Search']['writerConfiguration'] = [
    \Psr\Log\LogLevel::INFO => [
        \TYPO3\CMS\Core\Log\Writer\RotatingFileWriter::class => [
            'logFileInfix' => 'cauce_search',
            'maxFiles' => 5,
        ],
    ],
];
