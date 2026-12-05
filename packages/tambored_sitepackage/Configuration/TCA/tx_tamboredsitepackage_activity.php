<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Publicaciones y agenda de Tambopata',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'translationSource' => 'l10n_source',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'searchFields' => 'title,author,summary,bodytext',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'kind' => [
            'label' => 'Tipo',
            'config' => [
                'type' => 'select',
                'renderType' => 'selectSingle',
                'items' => [
                    ['label' => 'Publicación', 'value' => 'publication'],
                    ['label' => 'Actividad de agenda', 'value' => 'event'],
                ],
                'default' => 'publication',
            ],
        ],
        'title' => [
            'label' => 'Título',
            'config' => ['type' => 'input', 'required' => true, 'max' => 255, 'eval' => 'trim'],
        ],
        'activity_date' => [
            'label' => 'Fecha de publicación o inicio de la actividad',
            'config' => ['type' => 'datetime', 'required' => true],
        ],
        'category' => [
            'label' => 'Categoría editorial',
            'config' => [
                'type' => 'category',
                'relationship' => 'oneToOne',
                'minitems' => 1,
                'foreign_table_where' => ' AND {#sys_category}.{#pid} = ###CURRENT_PID### AND {#sys_category}.{#sys_language_uid} IN (-1, 0)',
            ],
        ],
        'author' => [
            'label' => 'Firma pública',
            'config' => ['type' => 'input', 'required' => true, 'max' => 160, 'eval' => 'trim'],
        ],
        'summary' => [
            'label' => 'Resumen',
            'config' => ['type' => 'text', 'rows' => 3],
        ],
        'bodytext' => [
            'label' => 'Detalle',
            'config' => ['type' => 'text', 'required' => true, 'enableRichtext' => true],
        ],
        'image' => [
            'label' => 'Imagen',
            'config' => ['type' => 'file', 'allowed' => 'common-image-types', 'maxitems' => 1],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'kind,title,activity_date,category,author,summary,bodytext,image,'
                . '--div--;Visibilidad,hidden,starttime,endtime,'
                . '--div--;Idioma,sys_language_uid,l10n_parent',
        ],
    ],
];
