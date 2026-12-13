<?php

declare(strict_types=1);

return [
    'cauce_editorial_propose' => [
        'path' => '/cauce/editorial/propose',
        'target' => \Cauce\Ai\Editorial\EditorialAjaxController::class . '::proposeAction',
        'methods' => ['POST'],
    ],
];
