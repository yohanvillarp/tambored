<?php

declare(strict_types=1);

return [
    'frontend' => [
        'tambored/public-page-timing' => [
            'target' => \TamboRed\Sitepackage\Middleware\PublicPageTimingMiddleware::class,
            'after' => ['typo3/cms-frontend/page-resolver'],
            'before' => ['typo3/cms-frontend/prepare-tsfe-rendering'],
        ],
        'tambored/robots' => [
            'target' => \TamboRed\Sitepackage\Middleware\RobotsMiddleware::class,
            'after' => ['typo3/cms-frontend/base-redirect-resolver'],
            'before' => ['typo3/cms-frontend/static-route-resolver'],
        ],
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
