<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Documentos',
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
        'structured_document' => ['config' => ['type' => 'passthrough']],
        'hidden' => ['label' => 'Ocultar del catálogo público', 'config' => ['type' => 'check']],
        'pdf' => ['label' => 'Documento PDF', 'config' => ['type' => 'file', 'allowed' => 'pdf', 'maxitems' => 1]],
        'annexes' => ['label' => 'Anexos PDF', 'config' => ['type' => 'file', 'allowed' => 'pdf', 'maxitems' => 12]],
        'issuer' => ['label' => 'Entidad autora', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'issued_on' => ['label' => 'Fecha del documento', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'nullable' => true]],
        'topic' => ['label' => 'Categoría', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'source_url' => ['label' => 'Procedencia (URL HTTPS)', 'config' => ['type' => 'input', 'max' => 512, 'eval' => 'trim']],
        'document_kind' => ['label' => 'Tipo de documento', 'config' => ['type' => 'input', 'max' => 255, 'eval' => 'trim']],
        'findings' => ['label' => 'Hallazgos con cita y página', 'config' => ['type' => 'inline', 'foreign_table' => 'tx_caucereports_finding', 'foreign_field' => 'document', 'foreign_sortby' => 'sorting', 'appearance' => ['collapseAll' => true, 'useSortable' => true, 'expandSingle' => true]]],
        'identifier' => [
            'label' => 'Identificador',
            'config' => ['type' => 'slug', 'generatorOptions' => ['fields' => ['title'], 'fieldSeparator' => '-'], 'fallbackCharacter' => '-', 'eval' => 'unique'],
        ],
        'title' => [
            'label' => 'Título',
            'config' => ['type' => 'input', 'required' => true],
        ],
        'summary' => [
            'label' => 'Resumen',
            'config' => ['type' => 'text', 'rows' => 4],
        ],
        'extraction_json' => ['config' => ['type' => 'passthrough']],
        'file_reference' => ['config' => ['type' => 'passthrough']],
        'simulated' => [
            'label' => 'Simulado',
            'config' => ['type' => 'check'],
        ],
    ],
    'types' => ['0' => ['showitem' => 'title, identifier, summary, pdf, annexes, simulated, --div--;Procedencia, issuer, issued_on, topic, document_kind, source_url, --div--;Hallazgos, findings, --div--;Visibilidad, hidden']],
];
