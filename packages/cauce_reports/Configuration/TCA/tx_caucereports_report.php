<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Reportes ciudadanos',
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
        'provenance' => [
            'label' => 'Procedencia del caso',
            'exclude' => true,
            'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [
                ['label' => 'Sin verificar', 'value' => 'unverified'],
                ['label' => 'Operativo', 'value' => 'operational'],
                ['label' => 'Referencia', 'value' => 'reference'],
            ]],
        ],
        'fe_user' => ['config' => ['type' => 'passthrough']],
        'receipt_digest' => ['config' => ['type' => 'passthrough']],
        'submission_fingerprint' => ['config' => ['type' => 'passthrough']],
        'public_code' => [
            'label' => 'Código',
            'config' => ['type' => 'input'],
        ],
        'scope' => [
            'label' => 'Ámbito',
            'config' => ['type' => 'input'],
        ],
        'territory' => [
            'label' => 'Territorio',
            'config' => ['type' => 'number'],
        ],
        'category' => [
            'label' => 'Categoría',
            'config' => ['type' => 'number'],
        ],
        'department' => [
            'label' => 'Departamento',
            'config' => ['type' => 'number'],
        ],
        'title' => [
            'label' => 'Título',
            'config' => ['type' => 'input', 'required' => true],
        ],
        'description' => [
            'label' => 'Descripción',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
        'status' => [
            'label' => 'Estado',
            'config' => ['type' => 'input'],
        ],
        'latitude' => [
            'label' => 'Latitud',
            'config' => ['type' => 'input'],
        ],
        'longitude' => [
            'label' => 'Longitud',
            'config' => ['type' => 'input'],
        ],
        'location_consent' => [
            'label' => 'Consentimiento de ubicación',
            'config' => ['type' => 'check'],
        ],
        'ai_proposal' => [
            'label' => 'Propuesta de IA',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
        'duplicate_of' => [
            'label' => 'Posible duplicado',
            'config' => ['type' => 'number'],
        ],
        'self_check' => [
            'label' => 'Comprobación automática',
            'config' => ['type' => 'check'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'provenance, public_code, title, scope, status, territory, category, department, description, latitude, longitude, location_consent, duplicate_of, ai_proposal, self_check',
        ],
    ],
];
