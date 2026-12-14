<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Historial de estados',
        'label' => 'to_status',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'to_status',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'report' => [
            'label' => 'Reporte',
            'config' => ['type' => 'number'],
        ],
        'from_status' => [
            'label' => 'Desde',
            'config' => ['type' => 'input'],
        ],
        'to_status' => [
            'label' => 'Hacia',
            'config' => ['type' => 'input'],
        ],
        'actor' => [
            'label' => 'Actor',
            'config' => ['type' => 'input'],
        ],
        'citizen_message' => ['config' => ['type' => 'passthrough']],
        'backend_actor' => ['config' => ['type' => 'passthrough']],
        'note' => [
            'label' => 'Nota',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'report, from_status, to_status, actor, note',
        ],
    ],
];
