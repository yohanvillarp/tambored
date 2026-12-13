<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Sección de trámite',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'versioningWS' => true,
        'hideTable' => true,
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'procedure' => ['config' => ['type' => 'passthrough']],
        'kind' => ['label' => 'Contenido', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [['label' => 'Requisitos', 'value' => 'checklist'], ['label' => 'Pasos', 'value' => 'steps'], ['label' => 'Enlace a otro portal', 'value' => 'portal_redirect']]]],
        'title' => ['label' => 'Título de la sección', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'items' => ['label' => 'Elementos (arrastra para ordenar)', 'config' => ['type' => 'inline', 'foreign_table' => 'tx_caucereports_guideitem', 'foreign_field' => 'section', 'foreign_sortby' => 'sorting', 'appearance' => ['collapseAll' => true, 'useSortable' => true, 'expandSingle' => true]]],
        'body' => ['label' => 'Orientación', 'config' => ['type' => 'text', 'rows' => 3]],
        'portal' => ['label' => 'Portal de destino', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [['label' => 'Selecciona portal', 'value' => ''], ['label' => 'Participación', 'value' => 'participa'], ['label' => 'Ambiente', 'value' => 'ambiente'], ['label' => 'Tambopata', 'value' => 'tambopata'], ['label' => 'Servicios', 'value' => 'servicios'], ['label' => 'Transparencia', 'value' => 'transparencia'], ['label' => 'Turismo', 'value' => 'turismo'], ['label' => 'Cauce', 'value' => 'cauce']]]],
        'link_label' => ['label' => 'Texto del enlace', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
    ],
    'types' => ['0' => ['showitem' => 'kind, title, items, body, portal, link_label']],
];
