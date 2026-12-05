<?php

declare(strict_types=1);

return [
    'frontend' => [
        'tambored/legacy-legal-redirect' => [
            'target' => \TamboRed\Sitepackage\Middleware\LegacyLegalRedirectMiddleware::class,
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
            'after' => [
                'typo3/cms-core/normalized-params-attribute',
            ],
        ],
    ],
];
