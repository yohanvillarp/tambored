<?php

declare(strict_types=1);

use Cauce\Reports\Controller\ModerationController;

return [
    'web_cauce_reports' => [
        'parent' => 'content',
        'position' => ['after' => 'records'],
        'access' => 'user',
        'path' => '/module/content/cauce-reports',
        'iconIdentifier' => 'module-list',
        'labels' => 'LLL:EXT:cauce_reports/Resources/Private/Language/locallang_mod.xlf',
        'extensionName' => 'CauceReports',
        'routes' => [
            '_default' => [
                'target' => ModerationController::class . '::indexAction',
            ],
        ],
    ],
];
