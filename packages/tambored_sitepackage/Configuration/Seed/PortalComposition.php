<?php

declare(strict_types=1);

use TamboRed\Sitepackage\Editorial\PortalComponents;

$component = static fn (string $type, array $options = []): array => $options + [
    'CType' => $type,
    'header' => PortalComponents::TYPES[$type][4] === '' ? PortalComponents::TYPES[$type][0] : '',
];
$search = static fn (string $title, string $question): array => $component('cauce_resource_search', [
    'header' => $title,
    'subheader' => $question,
]);

return [
    200 => [
        'cauce/composition/resource-search' => $search('Encuentra el recurso que necesitas', '¿Qué buscas en Cauce?') + ['append' => true],
    ],
    9 => [
        'tambopata/composition/heading' => $component('cauce_tambopata_heading'),
        'tambopata/composition/communiques' => $component('cauce_tambopata_communiques'),
        'tambopata/composition/publications' => $component('cauce_tambopata_publications'),
        'tambopata/composition/directory' => $component('cauce_tambopata_directory'),
        'tambopata/composition/agenda' => $component('cauce_tambopata_agenda'),
        'tambopata/composition/resource-search' => $search('Encuentra información local', '¿Qué necesitas consultar en Tambopata?'),
    ],
    210 => [
        'participa/composition/heading' => $component('cauce_participa_heading'),
        'participa/composition/pulse' => $component('cauce_participa_pulse'),
        'participa/composition/report-form' => $component('cauce_report_form'),
        'participa/composition/tracking' => $component('cauce_private_tracking'),
        'participa/composition/map' => $component('cauce_public_map'),
        'participa/composition/story' => $component('cauce_participation_story'),
        'participa/composition/comparison' => $component('cauce_evidence_comparison'),
    ],
    212 => [
        'participa/map/composition/map' => $component('cauce_public_map'),
    ],
    220 => [
        'transparencia/composition/heading' => $component('cauce_transparency_heading'),
        'transparencia/composition/overview' => $component('cauce_transparency_summary'),
    ],
    221 => [
        'transparencia/indicators/composition/indicators' => $component('cauce_public_indicators'),
        'transparencia/indicators/composition/traceability' => $component('cauce_case_traceability'),
    ],
    222 => [
        'transparencia/documents/composition/search' => $search('Buscar dentro de los documentos', '¿Qué información quieres localizar?'),
        'transparencia/documents/composition/room' => $component('cauce_document_room'),
    ],
    230 => [
        'servicios/composition/catalog' => $component('cauce_services_catalog', ['masthead' => 1]),
    ],
    231 => [
        'servicios/catalog/composition/catalog' => $component('cauce_services_catalog'),
    ],
    240 => [
        'turismo/composition/invitation' => $component('cauce_tourism_invitation', [
            'append' => true,
            'header' => 'Explora los atractivos de Tambopata',
            'bodytext' => 'Consulta opciones de visita, fuentes y condiciones de acceso. Elige paradas según tus intereses y confirma el recorrido con un operador autorizado.',
            'primary_label' => 'Consultar atractivos y planificar',
            'primary_link' => 't3://page?uid=241',
        ]),
    ],
    241 => [
        'turismo/attractions/composition/search' => $search('Encuentra opciones de visita', '¿Qué te interesa hacer en Tambopata?'),
        'turismo/attractions/composition/catalog' => $component('cauce_tourism_catalog'),
        'turismo/attractions/composition/planner' => $component('cauce_tourism_planner'),
    ],
    13 => [
        'ambiente/composition/heading' => $component('cauce_environment_heading', ['photo_from' => 'cauce/home/ecosistema']),
        'ambiente/composition/resource-search' => $search('Orientación ambiental', '¿Qué incidencia o recurso ambiental buscas?'),
        'ambiente/composition/map' => $component('cauce_environment_map'),
    ],
];
