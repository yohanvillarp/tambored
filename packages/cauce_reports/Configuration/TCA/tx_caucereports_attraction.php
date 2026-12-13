<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Atractivos',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'versioningWS' => true,
        'enablecolumns' => ['disabled' => 'hidden'],
        'searchFields' => 'title',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'catalog_metadata_initialized' => ['config' => ['type' => 'passthrough']],
        'hidden' => ['label' => 'Ocultar del catálogo público', 'config' => ['type' => 'check']],
        'photos' => ['label' => 'Fotografías con texto alternativo y crédito en la descripción', 'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 8]],
        'initial_photo_seeded' => ['config' => ['type' => 'passthrough']],
        'activities' => ['label' => 'Actividades permitidas', 'config' => ['type' => 'text', 'rows' => 3]],
        'access_type' => [
            'label' => 'Acceso documentado',
            'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [
                ['label' => 'Por confirmar', 'value' => 'unverified'],
                ['label' => 'Terrestre, sin navegación', 'value' => 'land'],
                ['label' => 'Incluye navegación', 'value' => 'boat'],
            ]],
        ],
        'access_details' => ['label' => 'Acceso desde Puerto Maldonado', 'config' => ['type' => 'text', 'rows' => 3]],
        'documented_duration' => ['label' => 'Duración documentada y unidad', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'duration_minutes' => ['label' => 'Duración de la visita en minutos (0 si falta respaldo)', 'config' => ['type' => 'number', 'range' => ['lower' => 0, 'upper' => 4320]]],
        'visit_restrictions' => ['label' => 'Restricciones de visita', 'config' => ['type' => 'text', 'rows' => 3]],
        'official_url' => [
            'label' => 'Fuente o canal oficial (URL HTTPS)',
            'config' => ['type' => 'input', 'eval' => 'trim', 'max' => 512],
        ],
        'visit_details' => [
            'label' => 'Acceso, condiciones y recomendaciones de visita',
            'config' => ['type' => 'text', 'rows' => 6],
        ],
        'reviewed_on' => [
            'label' => 'Revisado el (AAAA-MM-DD)',
            'config' => ['type' => 'input', 'eval' => 'trim', 'max' => 10],
        ],
        'identifier' => [
            'label' => 'Identificador',
            'config' => ['type' => 'slug', 'generatorOptions' => ['fields' => ['title'], 'fieldSeparator' => '-'], 'fallbackCharacter' => '-', 'eval' => 'unique'],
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
    'types' => ['0' => ['showitem' => 'title, identifier, tag, slot, note, photos, --div--;Visita, activities, access_type, access_details, documented_duration, duration_minutes, visit_restrictions, visit_details, --div--;Ubicación y fuentes, latitude, longitude, official_url, reviewed_on, --div--;Visibilidad, hidden']],
];
