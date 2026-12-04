<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Documentos',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'title',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'identifier' => [
            'label' => 'Identificador',
            'config' => ['type' => 'input', 'required' => true],
        ],
        'title' => [
            'label' => 'Título',
            'config' => ['type' => 'input', 'required' => true],
        ],
        'summary' => [
            'label' => 'Resumen',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
        'extraction_json' => [
            'label' => 'Extracción',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
        'file_reference' => [
            'label' => 'Archivo',
            'config' => ['type' => 'group', 'allowed' => 'sys_file', 'size' => 1, 'relationship' => 'manyToOne'],
        ],
        'simulated' => [
            'label' => 'Simulado',
            'config' => ['type' => 'check'],
        ],
    ],
    'types' => ['0' => ['showitem' => 'identifier, title, summary, simulated, file_reference, extraction_json']],
];
