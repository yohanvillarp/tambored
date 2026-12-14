<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// Grupo exclusivo de componentes editoriales de Cauce en el selector CType y New Content Element Wizard
ExtensionManagementUtility::addTcaSelectItemGroup(
    'tt_content',
    'CType',
    'cauce',
    'Componentes editoriales de Cauce',
    'after:default'
);

$cauceColumns = [
    'tx_tambored_kicker' => [
        'label' => 'Antetítulo / texto introductorio',
        'config' => [
            'type' => 'input',
            'size' => 50,
            'max' => 160,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_headline_accent' => [
        'label' => 'Fragmento destacado en cursiva del titular',
        'description' => 'Se añade al final del titular con estilo editorial en cursiva, sin introducir HTML manual.',
        'config' => [
            'type' => 'input',
            'size' => 40,
            'max' => 160,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_primary_label' => [
        'label' => 'Etiqueta del botón principal',
        'config' => [
            'type' => 'input',
            'size' => 30,
            'max' => 120,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_primary_link' => [
        'label' => 'Enlace del botón principal',
        'config' => [
            'type' => 'link',
            'allowedTypes' => ['page', 'url'],
        ],
    ],
    'tx_tambored_secondary_label' => [
        'label' => 'Etiqueta del botón secundario',
        'config' => [
            'type' => 'input',
            'size' => 30,
            'max' => 120,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_secondary_link' => [
        'label' => 'Enlace del botón secundario',
        'config' => [
            'type' => 'link',
            'allowedTypes' => ['page', 'url'],
        ],
    ],
    'tx_tambored_coords' => [
        'label' => 'Coordenadas territoriales',
        'description' => 'Ejemplo: 12°35\'S · 69°11\'W',
        'config' => [
            'type' => 'input',
            'size' => 28,
            'max' => 80,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_place' => [
        'label' => 'Referencia territorial',
        'description' => 'Ejemplo: Tambopata · Puerto Maldonado',
        'config' => [
            'type' => 'input',
            'size' => 36,
            'max' => 160,
            'eval' => 'trim',
        ],
    ],
    'tx_tambored_anchor' => [
        'label' => 'Ancla de sección (opcional)',
        'description' => 'Identificador corto sin espacios para enlaces internos (ej. ecosistema, territorios, principios).',
        'config' => [
            'type' => 'input',
            'size' => 24,
            'max' => 64,
            'eval' => 'trim,nospace,lower',
        ],
    ],
    'tx_tambored_surface' => [
        'label' => 'Superficie visual',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => 'Papel mineral (claro)', 'value' => 'paper'],
                ['label' => 'Piedra cálida (suave)', 'value' => 'stone'],
                ['label' => 'Selva nocturna (oscuro)', 'value' => 'night'],
            ],
            'default' => 'paper',
        ],
    ],
    'tx_tambored_items' => [
        'label' => 'Elementos de la sección',
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tx_tamboredsitepackage_item',
            'foreign_field' => 'parent_uid',
            'foreign_table_field' => 'parent_table',
            'foreign_match_fields' => [
                'parent_field' => 'tx_tambored_items',
            ],
            'foreign_sortby' => 'sorting',
            'behaviour' => [
                'allowLanguageSynchronization' => true,
            ],
            'appearance' => [
                'collapseAll' => true,
                'expandSingle' => true,
                'levelLinksPosition' => 'bottom',
                'useSortable' => true,
                'showNewRecordLink' => true,
                'showAllLocalizationLink' => true,
                'showSynchronizationLink' => true,
            ],
        ],
    ],
];

ExtensionManagementUtility::addTCAcolumns('tt_content', $cauceColumns);

$GLOBALS['TCA']['tt_content']['palettes']['cauce_headline'] = [
    'label' => 'Encabezado editorial',
    'showitem' => 'tx_tambored_kicker, --linebreak--, header;Titular principal, tx_tambored_headline_accent',
];

$GLOBALS['TCA']['tt_content']['palettes']['cauce_section_head'] = [
    'label' => 'Encabezado de sección',
    'showitem' => 'tx_tambored_kicker, tx_tambored_anchor, --linebreak--, header;Titular de la sección',
];

$GLOBALS['TCA']['tt_content']['palettes']['cauce_actions'] = [
    'label' => 'Botones de acción',
    'showitem' => 'tx_tambored_primary_label, tx_tambored_primary_link, --linebreak--, tx_tambored_secondary_label, tx_tambored_secondary_link',
];

$GLOBALS['TCA']['tt_content']['palettes']['cauce_territory_ref'] = [
    'label' => 'Referencia territorial',
    'showitem' => 'tx_tambored_coords, tx_tambored_place',
];

$cTypes = [
    'cauce_hero' => [
        'label' => 'Cauce · Hero territorial principal',
        'description' => 'Portada amplia con fotografía FAL, titular con fragmento en cursiva, botones y accesos rápidos a portales.',
        'icon' => 'content-image',
        'showitem' => '
            --div--;General,
                --palette--;;general,
                --palette--;;cauce_headline,
                bodytext;Descripción introductoria,
                --palette--;;cauce_actions,
            --div--;Fotografía de fondo,
                image;Fotografía de portada (FAL),
            --div--;Territorio y accesos rápidos,
                --palette--;;cauce_territory_ref,
                tx_tambored_items;Accesos rápidos a portales,
            --div--;Visibilidad,
                --palette--;;hidden,
                --palette--;;access
        ',
        'columnsOverrides' => [
            'bodytext' => [
                'config' => [
                    'enableRichtext' => false,
                    'rows' => 4,
                ],
            ],
            'image' => [
                'config' => [
                    'maxitems' => 1,
                    'allowed' => 'common-image-types',
                ],
            ],
        ],
    ],
    'cauce_ecosystem' => [
        'label' => 'Cauce · Ecosistema de portales',
        'description' => 'Directorio editorial interactivo con filtros de propósito y accesos a los portales del ecosistema.',
        'icon' => 'content-menu-pages',
        'showitem' => '
            --div--;General,
                --palette--;;general,
                --palette--;;cauce_section_head,
                bodytext;Descripción introductoria,
                tx_tambored_surface,
            --div--;Portales del ecosistema,
                tx_tambored_items;Portales,
            --div--;Visibilidad,
                --palette--;;hidden,
                --palette--;;access
        ',
        'columnsOverrides' => [
            'bodytext' => [
                'config' => [
                    'enableRichtext' => false,
                    'rows' => 3,
                ],
            ],
        ],
    ],
    'cauce_territories' => [
        'label' => 'Cauce · Territorios y mapa',
        'description' => 'Sección territorial con mapa interactivo de Madre de Dios y lista editable de provincias y alcances.',
        'icon' => 'content-beside-text-img-left',
        'showitem' => '
            --div--;General,
                --palette--;;general,
                --palette--;;cauce_section_head,
                bodytext;Descripción territorial,
                tx_tambored_surface,
            --div--;Provincias y territorios,
                tx_tambored_items;Territorios,
            --div--;Visibilidad,
                --palette--;;hidden,
                --palette--;;access
        ',
        'columnsOverrides' => [
            'bodytext' => [
                'config' => [
                    'enableRichtext' => false,
                    'rows' => 3,
                ],
            ],
        ],
    ],
    'cauce_principles' => [
        'label' => 'Cauce · Grilla de principios o pilares',
        'description' => 'Banda editorial con cuadrícula de tarjetas con icono, titular y descripción (clara, piedra o selva nocturna).',
        'icon' => 'content-card-group',
        'showitem' => '
            --div--;General,
                --palette--;;general,
                --palette--;;cauce_section_head,
                bodytext;Descripción introductoria,
                tx_tambored_surface,
            --div--;Tarjetas editoriales,
                tx_tambored_items;Principios o pilares,
            --div--;Visibilidad,
                --palette--;;hidden,
                --palette--;;access
        ',
        'columnsOverrides' => [
            'bodytext' => [
                'config' => [
                    'enableRichtext' => false,
                    'rows' => 3,
                ],
            ],
        ],
    ],
    'cauce_editorial_band' => [
        'label' => 'Cauce · Banda editorial con imagen y acciones',
        'description' => 'Sección versátil para páginas interiores y bloques informativos con texto, botones e imagen FAL opcional.',
        'icon' => 'content-textpic',
        'showitem' => '
            --div--;General,
                --palette--;;general,
                --palette--;;cauce_section_head,
                bodytext;Texto editorial,
                tx_tambored_surface,
                --palette--;;cauce_actions,
            --div--;Elementos e imagen opcional,
                image;Fotografía opcional (FAL),
                tx_tambored_items;Puntos destacados (opcional),
            --div--;Visibilidad,
                --palette--;;hidden,
                --palette--;;access
        ',
        'columnsOverrides' => [
            'bodytext' => [
                'config' => [
                    'enableRichtext' => false,
                    'rows' => 5,
                ],
            ],
            'image' => [
                'config' => [
                    'maxitems' => 1,
                    'allowed' => 'common-image-types',
                ],
            ],
        ],
    ],
];

foreach ($cTypes as $cType => $def) {
    ExtensionManagementUtility::addTcaSelectItem(
        'tt_content',
        'CType',
        [
            'label' => $def['label'],
            'value' => $cType,
            'icon' => $def['icon'],
            'group' => 'cauce',
            'description' => $def['description'],
        ]
    );

    $GLOBALS['TCA']['tt_content']['ctrl']['typeicon_classes'][$cType] = $def['icon'];
    $GLOBALS['TCA']['tt_content']['types'][$cType] = [
        'showitem' => $def['showitem'],
        'columnsOverrides' => $def['columnsOverrides'],
    ];
}

$GLOBALS['TCA']['tt_content']['types']['cauce_territories']['cauceSearch'] = [
    'title' => 'Mapa de territorios',
    'description' => 'Ubica los territorios y consulta sus portales y recursos.',
    'actions' => 'ver consultar explorar ubicar',
    'topics' => 'Mapa territorial, provincias, ubicaciones, portales y cobertura.',
];
