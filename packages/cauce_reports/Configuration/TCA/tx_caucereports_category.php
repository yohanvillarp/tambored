<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Categorías de incidencia',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'title',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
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
        'scope' => [
            'label' => 'Ámbito',
            'config' => ['type' => 'input'],
        ],
        'department' => [
            'label' => 'Departamento',
            'config' => ['type' => 'number'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'identifier, title, scope, department',
        ],
    ],
];
