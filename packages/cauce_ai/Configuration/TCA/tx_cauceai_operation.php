<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Operaciones de IA',
        'label' => 'operation',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'searchFields' => 'operation,status,error_message',
        'iconfile' => 'EXT:core/Resources/Public/Icons/T3Icons/mimetypes/mimetypes-x-content-text.svg',
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'provider_requests' => ['config' => ['type' => 'passthrough']],
        'input_tokens' => ['config' => ['type' => 'passthrough']],
        'output_tokens' => ['config' => ['type' => 'passthrough']],
        'operation' => [
            'label' => 'Operación',
            'config' => ['type' => 'input', 'required' => true],
        ],
        'model_name' => [
            'label' => 'Modelo',
            'config' => ['type' => 'input'],
        ],
        'run_mode' => [
            'label' => 'Modo',
            'config' => ['type' => 'input'],
        ],
        'status' => [
            'label' => 'Estado',
            'config' => ['type' => 'input'],
        ],
        'schema_name' => [
            'label' => 'Esquema',
            'config' => ['type' => 'input'],
        ],
        'input_hash' => [
            'label' => 'Hash de entrada',
            'config' => ['type' => 'input'],
        ],
        'response_json' => [
            'label' => 'Respuesta validada',
            'config' => ['type' => 'text', 'rows' => 8],
        ],
        'error_message' => [
            'label' => 'Error',
            'config' => ['type' => 'text', 'rows' => 3],
        ],
        'subject_table' => [
            'label' => 'Tabla relacionada',
            'config' => ['type' => 'input'],
        ],
        'subject_uid' => [
            'label' => 'Uid relacionado',
            'config' => ['type' => 'number'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'operation, model_name, run_mode, status, schema_name, input_hash, subject_table, subject_uid, error_message, response_json',
        ],
    ],
];
