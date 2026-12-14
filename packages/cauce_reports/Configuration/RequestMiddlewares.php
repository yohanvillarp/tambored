<?php

declare(strict_types=1);

return [
    'frontend' => [
        'cauce/reports-api' => [
            'target' => \Cauce\Reports\Middleware\ReportApiMiddleware::class,
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
            'after' => [
                'typo3/cms-core/normalized-params-attribute',
                'typo3/cms-frontend/site',
                'typo3/cms-frontend/authentication',
            ],
        ],
    ],
];
