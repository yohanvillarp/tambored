<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Evidencias',
        'label' => 'sha256',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'sha256',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'visual_hash' => ['config' => ['type' => 'passthrough']],
        'publicly_visible' => ['label' => 'Visible en el caso público', 'config' => ['type' => 'check', 'default' => 1]],
        'report' => [
            'label' => 'Reporte',
            'config' => ['type' => 'number'],
        ],
        'role' => [
            'label' => 'Papel',
            'config' => ['type' => 'input'],
        ],
        'sha256' => [
            'label' => 'SHA-256',
            'config' => ['type' => 'input'],
        ],
        'mime_type' => [
            'label' => 'Tipo',
            'config' => ['type' => 'input'],
        ],
        'file_reference' => [
            'label' => 'Archivo',
            'config' => ['type' => 'group', 'allowed' => 'sys_file', 'size' => 1, 'relationship' => 'manyToOne'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'report, role, sha256, mime_type, file_reference',
        ],
    ],
];
