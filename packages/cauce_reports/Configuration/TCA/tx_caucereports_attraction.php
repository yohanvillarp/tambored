<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Atractivos',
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
        'tag' => [
            'label' => 'Etiqueta',
            'config' => ['type' => 'input'],
        ],
        'slot' => [
            'label' => 'Momento',
            'config' => ['type' => 'input'],
        ],
        'note' => [
            'label' => 'Nota',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
        'latitude' => [
            'label' => 'Latitud',
            'config' => ['type' => 'input'],
        ],
        'longitude' => [
            'label' => 'Longitud',
            'config' => ['type' => 'input'],
        ],
    ],
    'types' => ['0' => ['showitem' => 'identifier, title, tag, slot, note, latitude, longitude']],
];
