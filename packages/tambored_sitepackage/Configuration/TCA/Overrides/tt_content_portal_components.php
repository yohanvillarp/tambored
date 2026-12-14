<?php

declare(strict_types=1);

use TamboRed\Sitepackage\Backend\PortalComponentPreview;
use TamboRed\Sitepackage\Editorial\PortalComponents;
use TYPO3\CMS\Core\Schema\Struct\SelectItem;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_tambored_show_masthead' => [
        'label' => 'Mostrar cabecera con buscador',
        'onChange' => 'reload',
        'config' => ['type' => 'check', 'renderType' => 'checkboxToggle'],
    ],
]);

foreach (PortalComponents::TYPES as $type => [$label, $icon, $description, , $fields]) {
    $overrides = [
        'bodytext' => ['config' => ['enableRichtext' => false, 'rows' => 4]],
        'image' => ['config' => ['maxitems' => 1]],
    ];
    $search = PortalComponents::SEARCH[$type] ?? [];
    if ($search !== []) {
        $fields = $fields ?: 'header;Título en el buscador,subheader;Términos de búsqueda,bodytext;Descripción en el buscador';
        $search += ['title' => $label, 'description' => $description];
    }
    if ($type === 'cauce_resource_search') {
        $overrides['header']['config']['required'] = true;
        $overrides['subheader']['config']['required'] = true;
    } elseif ($type === 'cauce_services_catalog') {
        foreach (['header', 'tx_tambored_kicker', 'bodytext'] as $field) {
            $overrides[$field]['displayCond'] = 'FIELD:tx_tambored_show_masthead:REQ:true';
        }
    }

    ExtensionManagementUtility::addRecordType(
        new SelectItem(type: 'select', label: $label, value: $type, icon: $icon, group: 'cauce', description: $description),
        '--div--;General,--palette--;;general,' . $fields . ',--div--;Visibilidad,--palette--;;hidden,--palette--;;access',
        ['previewRenderer' => PortalComponentPreview::class, 'columnsOverrides' => $overrides, 'cauceSearch' => $search],
    );
}
