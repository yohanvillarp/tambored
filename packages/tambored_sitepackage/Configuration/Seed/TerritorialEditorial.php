<?php

declare(strict_types=1);

$item = static function (string $title, string $body, string $link = '', string $label = '', string $subtitle = ''): array {
    return ['title' => $title, 'body' => $body, 'link' => $link, 'link_label' => $label, 'subtitle' => $subtitle];
};
$band = static function (string $heading, string $body, array $fields = []): array {
    return $fields + ['CType' => 'cauce_editorial_band', 'header' => $heading, 'bodytext' => $body];
};

$map = 't3://page?uid=13#mapa-publico';
$report = 't3://page?uid=210#estudio-reporte';
$services = 't3://page?uid=231';
$municipality = 'https://www.gob.pe/munitambopata';
$floodPlan = 'https://sigrid.cenepred.gob.pe/sigridv3/documento/18835';
$indeci = 'https://www.gob.pe/institucion/indeci/noticias/838989-indeci-recomienda-medidas-de-preparacion-ante-lluvias-intensas-y-peligros-asociados';
$water = 'https://www.gob.pe/institucion/ana/noticias/1162448-ana-refuerza-vigilancia-ambiental-en-madre-de-dios-con-monitoreo-de-agua-en-las-cuencas-tambopata-e-inambari';
$waste = 'https://www.gob.pe/institucion/oefa/noticias/1388873-oefa-analiza-acciones-administrativas-contra-la-municipalidad-provincial-de-tambopata-por-deficiente-gestion-de-residuos';
$reserve = 'https://www.gob.pe/institucion/sernanp/informes-publicaciones/1793047-reserva-nacional-tambopata';

return [
    10 => [
        'tambopata/gestion-ambiental/territorio' => $band('El cuidado empieza por conocer el lugar', 'En Puerto Maldonado, una rejilla cubierta de residuos o una vereda anegada puede interrumpir un recorrido habitual. Cauce permite ubicar estas incidencias y consultar su seguimiento. En el mapa encontrarás los casos publicados y, cuando corresponda, su identificación como registros simulados.', [
            'primary_label' => 'Consultar el mapa ambiental', 'primary_link' => $map,
            'image' => [
                'file' => 'puerto-maldonado-rio.jpg',
                'alternative' => 'Curva del río Madre de Dios vista desde el puerto de Puerto Maldonado',
                'description' => 'Río Madre de Dios desde el puerto de Puerto Maldonado. Håkan Svensson (Xauxa), Wikimedia Commons, CC BY-SA 3.0.',
            ],
        ]),
        'tambopata/gestion-ambiental/registro' => $band('Qué registrar y dónde consultar', 'Describe lo que se puede observar y usa una referencia de ubicación que otras personas puedan reconocer. Si es seguro hacerlo, toma una foto desde un lugar protegido.', [
            'surface' => 'stone',
            'items' => [
                $item('Residuos y limpieza urbana', 'Señala el punto de acumulación y si afecta una entrada, una vereda o un drenaje. OEFA publica información sobre sus acciones de supervisión en Puerto Maldonado.', $waste, 'Leer la publicación de OEFA'),
                $item('Espacios públicos y áreas verdes', 'Indica qué parte del parque, jardín o espacio de encuentro necesita atención. El mapa permite revisar casos publicados relacionados con espacios públicos.', $map, 'Ver incidencias en el mapa'),
                $item('Lluvias, drenaje e inundaciones', 'Distingue un drenaje obstruido de una zona anegada. Si hay peligro inmediato, sigue las indicaciones de las autoridades y evita atravesar el área.', $floodPlan, 'Consultar el plan provincial frente a inundaciones'),
            ],
            'primary_label' => 'Registrar una incidencia ambiental', 'primary_link' => $report,
            'secondary_label' => 'Conocer las líneas ambientales', 'secondary_link' => 't3://page?uid=15',
        ]),
    ],
    11 => [
        'tambopata/desarrollo-social/territorio' => $band('Orientación para las familias de Tambopata', 'Antes de viajar o hacer una cola, conviene identificar qué oficina recibe la consulta y qué puedes preparar en casa. Aquí puedes ubicar canales oficiales para orientación familiar, documentación y atención especializada.', [
            'primary_label' => 'Consultar trámites y servicios', 'primary_link' => $services,
            'image' => [
                'file' => 'puerto-maldonado-plaza.jpg',
                'alternative' => 'Glorieta de la Plaza de Armas de Puerto Maldonado',
                'description' => 'Plaza de Armas de Puerto Maldonado. Håkan Svensson (Xauxa), Wikimedia Commons, CC BY 2.5.',
            ],
        ]),
        'tambopata/desarrollo-social/atencion' => $band('Dónde acudir según la consulta', 'Confirma con la entidad el canal y los requisitos antes de enviar documentos personales.', [
            'surface' => 'stone',
            'items' => [
                $item('Niñas, niños y adolescentes', 'Consulta en Bienestar Social de la Municipalidad Provincial cómo contactar a la DEMUNA para orientación y protección de derechos.', $municipality, 'Ver canales municipales'),
                $item('Personas adultas mayores', 'El CIAM municipal orienta sobre sus servicios. Si buscas información sobre Pensión 65, confirma los requisitos directamente con el programa.', 'https://www.gob.pe/pension65', 'Consultar Pensión 65'),
                $item('Personas con discapacidad', 'Consulta a Bienestar Social por el canal de OMAPED. Para información sobre la pensión no contributiva por discapacidad severa, usa la orientación oficial del Programa Contigo.', 'https://www.gob.pe/contigo', 'Consultar el Programa Contigo'),
                $item('Hogares que buscan orientación social', 'La Unidad Local de Empadronamiento de tu municipalidad tramita la clasificación socioeconómica. Cada programa establece por separado a quién puede atender.', 'https://www.gob.pe/43476', 'Cómo ubicar la unidad local'),
            ],
        ]),
        'tambopata/desarrollo-social/acceso' => $band('Barreras de acceso y participación vecinal', 'Si una vereda, rampa o cruce dificulta el desplazamiento, describe la barrera y el trayecto afectado. Puedes consultar los cambios del reporte con su código. Para obtener actas o pedir información pública, revisa primero la guía y utiliza el canal oficial que indica.', [
            'primary_label' => 'Registrar una barrera del espacio público', 'primary_link' => $report,
            'secondary_label' => 'Ver fichas de orientación', 'secondary_link' => $services,
        ]),
    ],
    12 => [
        'tambopata/seguridad-ciudadana/emergencias' => $band('Ante una emergencia, llama directamente', 'Los reportes de Cauce sirven para documentar condiciones del entorno urbano. Una emergencia o un delito en curso necesita atención inmediata de las autoridades. Usa el canal correspondiente.', [
            'surface' => 'stone',
            'items' => [
                $item('Policía Nacional · 105', 'Para delitos en curso y emergencias policiales.', 'tel:105', 'Llamar a la Policía Nacional'),
                $item('Bomberos · 116', 'Para incendios, rescates y otras emergencias que atienden los bomberos.', 'tel:116', 'Llamar a Bomberos'),
                $item('SAMU · 106', 'Para urgencias y emergencias médicas. El canal está habilitado en Madre de Dios.', 'tel:106', 'Llamar al SAMU'),
            ],
            'secondary_label' => 'Consultar el directorio oficial de emergencias', 'secondary_link' => 'https://www.gob.pe/547-telefonos-de-emergencia',
        ]),
        'tambopata/seguridad-ciudadana/prevencion' => $band('Prevenir y documentar riesgos cotidianos', 'Una luminaria apagada, una vereda rota o un cruce con poca visibilidad son condiciones que se pueden ubicar y describir. Evita que aparezcan rostros o placas en una imagen y guarda el código para consultar el seguimiento.', [
            'items' => [
                $item('Lluvias intensas', 'Revisa los avisos de las autoridades y evita cruzar calles inundadas o corrientes de agua a pie o en vehículo.', $indeci, 'Leer recomendaciones de INDECI'),
                $item('Plan provincial de seguridad ciudadana', 'La Municipalidad Provincial de Tambopata reúne el Plan de Acción 2024–2027 y otros documentos del COPROSEC en su portal oficial.', 'https://www.gob.pe/institucion/munitambopata/informes-publicaciones/5565433-comite-provincial-de-seguridad-ciudadana-coprosec-2024', 'Consultar documentos de COPROSEC'),
            ],
            'primary_label' => 'Reportar un problema de infraestructura', 'primary_link' => $report,
            'secondary_label' => 'Consultar el seguimiento', 'secondary_link' => 't3://page?uid=212',
        ]),
    ],
    15 => [
        'ambiente/programas/lineas' => $band('Cuidado del territorio', 'Las siguientes líneas organizan la información ambiental y orientan el trabajo de Cauce. Hoy puedes registrar incidencias, consultar el mapa y acceder a publicaciones de las instituciones responsables.', [
            'items' => [
                $item('Entornos limpios', 'Puedes registrar puntos de acumulación de residuos y consultar los avisos publicados. La difusión de buenas prácticas se plantea como línea de trabajo.', $map, 'Consultar incidencias de residuos'),
                $item('Ríos y quebradas', 'Consulta el monitoreo que publica la Autoridad Nacional del Agua. El cuidado de las riberas orienta esta línea de trabajo.', $water, 'Leer el monitoreo de la ANA'),
                $item('Espacios verdes', 'Puedes señalar problemas de limpieza, acceso o mantenimiento en parques y espacios comunes. Ubica el punto y describe qué parte del espacio se ve afectada.', $report, 'Registrar una incidencia ambiental'),
                $item('Patrimonio amazónico', 'La orientación para visitas responsables reúne recomendaciones y fuentes sobre áreas protegidas. Consulta las condiciones de acceso antes de organizar el recorrido.', 't3://page?uid=241', 'Consultar atractivos y visitas'),
            ],
            'secondary_label' => 'Ver publicaciones ambientales', 'secondary_link' => 't3://page?uid=14',
        ]),
    ],
    14 => [
        'ambiente/publicaciones/fuentes' => $band('Documentos y lecturas sobre el territorio', 'Consulta el material en la página de la entidad autora. Las resoluciones y los planes enlazados ofrecen descarga desde su fuente oficial.', [
            'anchor' => 'lecturas',
            'items' => [
                $item('Plan Maestro de la Reserva Nacional Tambopata 2025–2030', 'Documento que orienta la gestión y la conservación de la reserva. La resolución y el plan están disponibles en el portal de SERNANP.', 'https://www.gob.pe/institucion/sernanp/normas-legales/7288448-084-2025-sernanp', 'Abrir resolución y descargar el plan', 'Conservación · SERNANP · 13 de octubre de 2025'),
                $item('Monitoreo de agua en las cuencas Tambopata e Inambari', 'La nota explica dónde y para qué se tomaron muestras de agua superficial y qué parámetros se observan en campo.', $water, 'Leer la publicación de la ANA', 'Recursos hídricos · Autoridad Nacional del Agua · 6 de mayo de 2025'),
                $item('Prevención y reducción del riesgo frente a inundaciones al 2027', 'El plan provincial identifica áreas expuestas y medidas para reducir la vulnerabilidad. Su ficha permite consultar y descargar el documento.', $floodPlan, 'Abrir ficha y descargar el plan', 'Prevención de riesgos · Municipalidad Provincial de Tambopata · 2023, según SIGRID'),
                $item('Supervisión de residuos sólidos en Puerto Maldonado', 'OEFA informa sobre las acciones de supervisión ante puntos de acumulación de residuos municipales en la ciudad.', $waste, 'Leer la publicación de OEFA', 'Residuos · OEFA · 8 de mayo de 2026'),
                $item('Reserva Nacional Tambopata', 'Ficha de consulta sobre la ubicación de la reserva, sus ambientes y los principales sectores de visita.', $reserve, 'Consultar la ficha de SERNANP', 'Conservación · SERNANP · 1 de enero de 2019'),
            ],
        ]),
    ],
];
