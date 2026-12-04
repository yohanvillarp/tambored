<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Trámites',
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
        'keywords' => [
            'label' => 'Palabras',
            'config' => ['type' => 'input'],
        ],
        'disclaimer' => [
            'label' => 'Aviso',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
        'blocks_json' => [
            'label' => 'Bloques',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
    ],
    'types' => ['0' => ['showitem' => 'identifier, title, keywords, disclaimer, blocks_json']],
];
