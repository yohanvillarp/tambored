<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Hallazgo documentado',
        'label' => 'claim',
        'tstamp' => 'tstamp',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'versioningWS' => true,
        'hideTable' => true,
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'document' => ['config' => ['type' => 'passthrough']],
        'claim' => ['label' => 'Hallazgo', 'config' => ['type' => 'text', 'rows' => 3]],
        'quote' => ['label' => 'Cita textual', 'config' => ['type' => 'text', 'rows' => 3]],
        'page_number' => ['label' => 'Página física del PDF', 'config' => ['type' => 'number', 'format' => 'integer', 'range' => ['lower' => 1]]],
        'verified' => ['label' => 'Cita comprobada por el responsable editorial', 'config' => ['type' => 'check']],
    ],
    'types' => ['0' => ['showitem' => 'claim, quote, page_number, verified']],
];
