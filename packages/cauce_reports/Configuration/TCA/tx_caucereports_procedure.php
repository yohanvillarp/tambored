<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Trámites',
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
        'structured_guide' => ['config' => ['type' => 'passthrough']],
        'hidden' => ['label' => 'Ocultar del catálogo público', 'config' => ['type' => 'check']],
        'responsible_entity' => ['label' => 'Entidad responsable', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'source_url' => ['label' => 'Fuente de los requisitos (URL HTTPS)', 'config' => ['type' => 'input', 'max' => 512, 'eval' => 'trim']],
        'reviewed_on' => ['label' => 'Fecha de revisión', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'nullable' => true]],
        'restrictions' => ['label' => 'Observaciones y restricciones', 'config' => ['type' => 'text', 'rows' => 3]],
        'guide_sections' => ['label' => 'Requisitos, pasos y enlaces', 'config' => ['type' => 'inline', 'foreign_table' => 'tx_caucereports_guidesection', 'foreign_field' => 'procedure', 'foreign_sortby' => 'sorting', 'appearance' => ['collapseAll' => true, 'useSortable' => true, 'expandSingle' => true]]],
        'official_url' => [
            'label' => 'Fuente o canal oficial (URL HTTPS)',
            'config' => ['type' => 'input', 'eval' => 'trim', 'max' => 512],
        ],
        'identifier' => [
            'label' => 'Identificador',
            'config' => ['type' => 'slug', 'generatorOptions' => ['fields' => ['title'], 'fieldSeparator' => '-'], 'fallbackCharacter' => '-', 'eval' => 'unique'],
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
        'blocks_json' => ['config' => ['type' => 'passthrough']],
    ],
    'types' => ['0' => ['showitem' => 'title, identifier, responsible_entity, keywords, --div--;Guía, guide_sections, restrictions, disclaimer, --div--;Fuentes, official_url, source_url, reviewed_on, --div--;Visibilidad, hidden']],
];
