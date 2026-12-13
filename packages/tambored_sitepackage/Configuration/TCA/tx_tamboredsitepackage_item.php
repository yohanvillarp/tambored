<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Elemento editorial de Cauce',
        'label' => 'title',
        'label_alt' => 'subtitle',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'sortby' => 'sorting',
        'delete' => 'deleted',
        'versioningWS' => true,
        'origUid' => 't3_origuid',
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'hideTable' => true,
        'enablecolumns' => [
            'disabled' => 'hidden',
        ],
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
        'typeicon_classes' => [
            'default' => 'content-bullets',
        ],
        'searchFields' => 'title,subtitle,body,portal_key,group_key',
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label' => 'Ocultar elemento',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
            ],
        ],
        'parent_uid' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'parent_table' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'parent_field' => [
            'config' => [
                'type' => 'passthrough',
            ],
        ],
        'title' => [
            'label' => 'Título',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 180,
                'required' => true,
                'eval' => 'trim',
            ],
        ],
        'subtitle' => [
            'label' => 'Subtítulo, estado o fecha',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'max' => 180,
                'eval' => 'trim',
            ],
        ],
        'body' => [
            'label' => 'Descripción',
            'config' => [
                'type' => 'text',
                'rows' => 3,
                'cols' => 48,
                'eval' => 'trim',
            ],
        ],
        'link' => [
            'label' => 'Enlace de destino',
            'config' => [
                'type' => 'link',
                'allowedTypes' => ['page', 'url', 'telephone'],
            ],
        ],
        'link_label' => [
            'label' => 'Texto del enlace',
            'config' => [
                'type' => 'input',
                'size' => 24,
                'max' => 80,
                'eval' => 'trim',
            ],
        ],
        'icon' => [
            'label' => 'Icono editorial',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Sin icono', 'value' => ''],
                    ['label' => 'Portal · Cauce', 'value' => 'portal-cauce'],
                    ['label' => 'Portal · Tambopata', 'value' => 'portal-tambopata'],
                    ['label' => 'Portal · Participación', 'value' => 'portal-participa'],
                    ['label' => 'Portal · Transparencia', 'value' => 'portal-transparencia'],
                    ['label' => 'Portal · Servicios', 'value' => 'portal-servicios'],
                    ['label' => 'Portal · Turismo', 'value' => 'portal-turismo'],
                    ['label' => 'Portal · Ambiente', 'value' => 'portal-ambiente'],
                    ['label' => 'Inteligencia artificial', 'value' => 'ai-sparkle'],
                    ['label' => 'Balanza / Transparencia', 'value' => 'scales'],
                    ['label' => 'Escudo / Confianza', 'value' => 'shield-check'],
                    ['label' => 'Mapa / Ubicación', 'value' => 'map-pin'],
                    ['label' => 'Documento / Norma', 'value' => 'file-text'],
                    ['label' => 'Brújula / Territorio', 'value' => 'compass'],
                    ['label' => 'Comunicado / Aviso', 'value' => 'megaphone'],
                    ['label' => 'Calendario / Agenda', 'value' => 'calendar'],
                ],
                'default' => '',
            ],
        ],
        'group_key' => [
            'label' => 'Grupo de filtro',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Ninguno', 'value' => ''],
                    ['label' => 'Ciudadanía y entorno', 'value' => 'ciudadania'],
                    ['label' => 'Gestión y datos', 'value' => 'institucion'],
                    ['label' => 'Servicios y territorio', 'value' => 'guia'],
                    ['label' => 'Obras y mantenimiento', 'value' => 'obras'],
                    ['label' => 'Ambiente y limpieza', 'value' => 'ambiente'],
                    ['label' => 'Seguridad y prevención', 'value' => 'seguridad'],
                ],
                'default' => '',
            ],
        ],
        'accent_color' => [
            'label' => 'Color de acento (paleta Cauce)',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Por defecto del portal', 'value' => ''],
                    ['label' => 'Río Profundo (#0F3D4C)', 'value' => '#0F3D4C'],
                    ['label' => 'Laterita (#C84B24)', 'value' => '#C84B24'],
                    ['label' => 'Selva Oscura (#1D352D)', 'value' => '#1D352D'],
                    ['label' => 'Azul Fluvial (#1E4E68)', 'value' => '#1E4E68'],
                    ['label' => 'Oro Fluvial (#B57415)', 'value' => '#B57415'],
                    ['label' => 'Botánica Viva (#156B45)', 'value' => '#156B45'],
                ],
                'default' => '',
            ],
        ],
        'portal_key' => [
            'label' => 'Portal relacionado',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Ninguno', 'value' => ''],
                    ['label' => 'Cauce', 'value' => 'cauce'],
                    ['label' => 'Tambopata', 'value' => 'tambopata'],
                    ['label' => 'Participación', 'value' => 'participa'],
                    ['label' => 'Transparencia', 'value' => 'transparencia'],
                    ['label' => 'Servicios', 'value' => 'servicios'],
                    ['label' => 'Turismo', 'value' => 'turismo'],
                    ['label' => 'Ambiente', 'value' => 'ambiente'],
                ],
                'default' => '',
            ],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;Contenido,
                    --palette--;;main,
                    body,
                    --palette--;;linking,
                    --palette--;;visual,
                --div--;Visibilidad,
                    hidden
            ',
        ],
    ],
    'palettes' => [
        'main' => [
            'showitem' => 'title, subtitle',
        ],
        'linking' => [
            'showitem' => 'link, link_label, portal_key',
        ],
        'visual' => [
            'showitem' => 'icon, group_key, accent_color',
        ],
    ],
];
