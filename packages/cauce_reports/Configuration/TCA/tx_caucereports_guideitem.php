<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Requisito o paso',
        'label' => 'label',
        'tstamp' => 'tstamp',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'versioningWS' => true,
        'hideTable' => true,
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'section' => ['config' => ['type' => 'passthrough']],
        'label' => ['label' => 'Texto del requisito o paso', 'config' => ['type' => 'text', 'rows' => 3]],
    ],
    'types' => ['0' => ['showitem' => 'label']],
];
