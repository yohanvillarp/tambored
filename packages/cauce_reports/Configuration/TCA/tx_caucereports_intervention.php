<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Intervenciones',
        'label' => 'summary',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'summary',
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
        'department' => [
            'label' => 'Departamento',
            'config' => ['type' => 'number'],
        ],
        'summary' => [
            'label' => 'Resumen',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
        'status' => [
            'label' => 'Estado',
            'config' => ['type' => 'input'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'report, department, status, summary',
        ],
    ],
];
