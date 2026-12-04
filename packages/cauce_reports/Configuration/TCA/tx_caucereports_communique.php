<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Comunicados',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'title,body',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'report' => [
            'label' => 'Reporte',
            'config' => ['type' => 'number'],
        ],
        'title' => [
            'label' => 'Título',
            'config' => ['type' => 'input', 'required' => true, 'max' => 255],
        ],
        'body' => [
            'label' => 'Cuerpo',
            'config' => ['type' => 'text', 'rows' => 8, 'required' => true],
        ],
        'status' => [
            'label' => 'Estado',
            'config' => ['type' => 'input'],
        ],
        'origin' => [
            'label' => 'Origen',
            'config' => ['type' => 'input'],
        ],
        'source_json' => [
            'label' => 'Ficha usada',
            'config' => ['type' => 'text', 'rows' => 6],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'report, status, origin, title, body, source_json',
        ],
    ],
];
