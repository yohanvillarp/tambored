<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class TerritorialCatalog
{
    public static function procedures(): array
    {
        $mpt = 'https://www.gob.pe/institucion/munitambopata/tramites-y-servicios';
        $portal = 'https://portal.munitambopata.gob.pe';
        $tupa = 'https://www.gob.pe/institucion/munitambopata/informes-publicaciones/6509410';
        $entries = [
            'licencia' => ['Licencia de funcionamiento', 'negocio,bodega,licencia,comercio,tienda,local',
                'Para personas o empresas que abrirán un establecimiento en Tambopata. La Municipalidad Provincial autoriza el funcionamiento según el giro y el nivel de riesgo.',
                ['Consulta qué modalidad corresponde al local antes de preparar la solicitud.', 'Revisa los datos que pide la declaración jurada y los documentos adicionales si actúas por representación o el giro exige autorización sectorial.'],
                ['Abre el catálogo municipal de licencias y elige la modalidad.', 'Consulta el TUPA y presenta la documentación en el canal municipal indicado. Conserva el cargo.'], "$portal/servicios/licencia-de-funcionamiento"],
            'informacion-publica' => ['Solicitar acceso a la información pública', 'información,informacion,transparencia,copia,documento',
                'Cualquier persona natural o jurídica puede solicitar información a la entidad pública que la tiene. Para documentos de la municipalidad, dirige la solicitud a la Municipalidad Provincial de Tambopata.',
                ['Prepara tu identificación y el medio en que deseas recibir la información.', 'Describe el documento o periodo con suficiente precisión y añade datos que faciliten su búsqueda.'],
                ['En el portal municipal abre Acceso a la información pública y revisa el formulario o el canal oficial.', 'Presenta la solicitud y conserva la constancia.'], $mpt],
            'mesa-de-partes' => ['Presentar documentos por mesa de partes', 'mesa,partes,solicitud,expediente,documentos,presentar',
                'Personas, empresas y representantes pueden remitir escritos y anexos a la Municipalidad Provincial de Tambopata mediante su mesa de partes.',
                ['Ten listos el escrito dirigido a la entidad y los anexos que exija tu procedimiento.', 'Comprueba que los archivos sean legibles y revisa las indicaciones del canal municipal.'],
                ['Abre Mesa de partes en el portal de la municipalidad y selecciona el canal que vas a usar.', 'Guarda el cargo o número de expediente para el seguimiento.'], $mpt],
            'licencia-edificacion' => ['Licencia de edificación', 'edificacion,edificación,construcción,vivienda,ampliación,obra',
                'Orientación para titulares de un predio o sus representantes. La Municipalidad Provincial de Tambopata recibe solicitudes para obras según la modalidad que corresponda.',
                ['Identifica el tipo de obra y consulta si corresponde el Formulario Único de Edificación.', 'Comprueba qué acreditación y documentación técnica requiere tu modalidad en el TUPA.'],
                ['Revisa el catálogo municipal por tipo de obra.', 'Presenta la documentación en el canal indicado por la municipalidad y conserva el cargo.'], "$portal/servicios/licencia-de-edificacion"],
            'actas-registro-civil' => ['Obtener una copia certificada de un acta', 'reniec,acta,partida,nacimiento,matrimonio,defunción,documentación',
                'RENIEC expide copias certificadas de actas incorporadas a su base. Si el acta no aparece, consulta a la municipalidad donde se inscribió el hecho. El canal en línea de RENIEC es para mayores de 18 años.',
                ['Identifica el tipo de acta y los datos registrales que pide RENIEC.', 'Si optas por el canal en línea, utiliza el DNI de la persona que hará el trámite y revisa las instrucciones de pago.'],
                ['Verifica si el acta está disponible en RENIEC.', 'Sigue la modalidad indicada o consulta a la municipalidad que registró el hecho.'], 'https://apps.reniec.gob.pe/actascertificadas'],
            'tributos-municipales' => ['Orientación sobre tributos municipales', 'tributos,predial,arbitrios,rentas,autovalúo,autovaluo,declaración',
                'Las personas propietarias y sus representantes pueden consultar a Rentas de la Municipalidad Provincial de Tambopata sobre predial, arbitrios y declaraciones.',
                ['Identifica el predio y el periodo que quieres consultar.', 'Si necesitas rectificar una declaración, verifica el formulario y los sustentos de ese trámite en el TUPA.'],
                ['Busca el procedimiento en el catálogo del municipio o consulta a Rentas.', 'Usa únicamente los canales municipales para presentar documentos o efectuar pagos.'], $tupa],
            'orientacion-social' => ['Consultar la clasificación socioeconómica y programas sociales', 'sisfoh,ule,clasificación,hogar,contigo,pensión,juntos,programa social',
                'Los integrantes del hogar pueden consultar su clasificación socioeconómica. MIDIS mantiene el Sisfoh y la Unidad Local de Empadronamiento de la municipalidad recibe las solicitudes de clasificación.',
                ['Si necesitas solicitar la clasificación, verifica los documentos de identidad de quienes integran el hogar y el recibo de servicios si corresponde, según la ficha de MIDIS.', 'Para postular a un programa específico consulta sus condiciones de manera separada.'],
                ['Revisa la ficha de MIDIS y ubica la Unidad Local de Empadronamiento de tu jurisdicción.', 'Solicita allí orientación y verifica la vigencia de tu clasificación por el canal oficial.'], 'https://www.gob.pe/445-sistema-de-focalizacion-de-hogares-sisfoh-empadronamiento-en-el-sisfoh'],
        ];
        $rows = [];
        foreach ($entries as $id => [$title, $keywords, $summary, $checklist, $steps, $url]) {
            $rows[] = [
                'identifier' => $id,
                'title' => $title,
                'keywords' => $keywords,
                'disclaimer' => $summary,
                'official_url' => $url,
                'blocks_json' => json_encode([
                    ['type' => 'checklist', 'title' => 'Qué preparar', 'items' => $checklist],
                    ['type' => 'steps', 'title' => 'Cómo empezar', 'items' => $steps],
                ], JSON_THROW_ON_ERROR),
            ];
        }
        $orientation = array_column(ContentCatalog::procedures(), null, 'identifier');
        $rows[] = array_replace($orientation['residuos'], [
            'disclaimer' => 'Puedes documentar una acumulación de residuos en Cauce para consultar su evolución. La Municipalidad Provincial de Tambopata es el canal para consultar la atención de limpieza pública. Ubica el punto y describe cómo afecta el paso o el drenaje.',
            'official_url' => 'https://www.gob.pe/munitambopata',
        ]);
        $rows[] = array_replace($orientation['via-publica'], [
            'disclaimer' => 'Cualquier vecino puede registrar un daño visible en calzada, vereda o alumbrado. Si quieres presentar un escrito formal sobre infraestructura municipal, consulta la mesa de partes y prepara la ubicación y los documentos de sustento que correspondan.',
            'official_url' => $mpt,
        ]);
        return $rows;
    }

    public static function procedureMetadata(array $row): array
    {
        $entity = match ($row['identifier']) {
            'actas-registro-civil' => 'RENIEC o la municipalidad de inscripción',
            'orientacion-social' => 'MIDIS y Unidad Local de Empadronamiento de la municipalidad',
            default => 'Municipalidad Provincial de Tambopata',
        };
        $source = match ($row['identifier']) {
            'licencia', 'licencia-edificacion', 'tributos-municipales' => 'https://www.gob.pe/institucion/munitambopata/informes-publicaciones/6509410',
            default => $row['official_url'],
        };
        return ['responsible_entity' => $entity, 'source_url' => $source, 'reviewed_on' => '2026-12-12'];
    }

    public static function attractionAccess(string $identifier): string
    {
        return match ($identifier) {
            'malecon', 'mirador', 'mercado' => 'land',
            'sandoval', 'cocococha', 'sachavacayoc', 'condenado', 'chuncho' => 'boat',
            default => 'unverified',
        };
    }

    public static function attractionMetadata(array $row): array
    {
        $activities = match ($row['identifier']) {
            'sandoval' => 'Caminata por el sendero de ingreso y observación de fauna durante el paseo en bote.',
            'reserva' => 'Consulta qué recorridos y actividades están habilitados en el sector que planeas visitar.',
            'malecon' => 'Paseo a pie y observación del río desde los espacios habilitados.',
            'mirador' => 'Observación del paisaje urbano desde el mirador, cuando esté abierto.',
            'mercado' => 'Conoce los productos amazónicos en los puestos abiertos.',
            'cocococha', 'sachavacayoc', 'condenado' => 'Caminata por senderos habilitados y observación del entorno de la cocha.',
            'chuncho' => 'Observación de aves desde el punto que indique el guía.',
        };
        $text = $row['visit_details'];
        $split = strpos($text, '. ');
        $access = $split === false ? $text : substr($text, 0, $split + 1);
        $details = $split === false ? '' : substr($text, $split + 2);
        $start = strpos($details, 'Coordina con un operador autorizado por SERNANP.');
        $restrictions = $start === false ? '' : substr($details, $start);
        return [
            'activities' => $activities, 'access_details' => $access, 'visit_restrictions' => $restrictions,
        ];
    }

    public static function attractions(): array
    {
        $inventory = 'https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_4-CPS-CB-ZonaDesarrolloTuristico-17092025.pdf#page=36';
        $reserve = 'https://www.gob.pe/institucion/sernanp/informes-publicaciones/1793047-reserva-nacional-tambopata';
        $protected = 'Coordina con un operador autorizado por SERNANP. Confirma las condiciones de acceso y el equipo necesario según el clima y el nivel del río.';
        $water = 'Pregunta por los embarques, el estado de las trochas y las ayudas disponibles si tienes movilidad reducida. Sigue las indicaciones del guía y usa chaleco durante la navegación.';
        $entries = [
            'sandoval' => ['Lago Sandoval', 'naturaleza', 'Mañana', 'Cocha del sector Sandoval, rodeada de aguajales. La caminata y el paseo en bote permiten observar aves y otra fauna desde la distancia indicada por el guía.',
                "Desde Puerto Maldonado se llega por río y se continúa por el sendero de ingreso. $protected $water", $reserve, -12.60671262, -69.038407],
            'reserva' => ['Reserva Nacional Tambopata', 'naturaleza', '', 'Área natural protegida con bosque amazónico, lagos y collpas. Los accesos y actividades dependen del sector que elijas.',
                "La visita parte de Puerto Maldonado. El sector Sandoval combina navegación y caminata; Medio y Alto Tambopata requieren más tiempo de traslado. $protected $water", $reserve, null, null],
            'malecon' => ['Malecón Grau y confluencia de ríos', 'cultura', 'Atardecer', 'Paseo urbano con vistas a la confluencia de los ríos Madre de Dios y Tambopata y al puente Billinghurst.',
                'Está cerca de la Plaza de Armas de Puerto Maldonado. Puedes caminar por el malecón y tomar fotografías desde los paseos habilitados. Consulta el acceso sin escalones si lo necesitas y permanece en el paseo si la ribera está crecida.', 'https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_Criterio_Priorizacion_Sectorial_CierreBrechas_190824.pdf#page=43', -12.59338862, -69.174724],
            'mirador' => ['Obelisco de la Biodiversidad', 'cultura', '', 'Torre urbana en el entorno de las avenidas Madre de Dios y Fitzcarrald, con vista sobre Puerto Maldonado.',
                'Desde el centro de Puerto Maldonado, ubica el cruce de Madre de Dios y Fitzcarrald. Confirma si la torre está abierta y si hay un recorrido accesible antes de ir. Si llueve, considera visitar el entorno cuando mejoren las condiciones.', $inventory, -12.59399697, -69.18915],
            'mercado' => ['Mercado Modelo', 'gastronomia', '', 'Mercado de Puerto Maldonado donde se puede conocer la oferta local de alimentos y productos amazónicos.',
                'Busca el mercado en la avenida Fitzcarrald. Confirma las condiciones de acceso y la apertura de los puestos antes de organizar una visita. Respeta el paso de compradores y pide permiso antes de fotografiar a comerciantes.', 'https://repositorio.unamad.edu.pe/bitstream/handle/20.500.14070/912/004-2-2-018.pdf?sequence=1#page=137', null, null],
            'cocococha' => ['Lago Cocococha', 'naturaleza', 'Sector Medio Tambopata', 'Cocha del sector Medio Tambopata. La observación de fauna se realiza desde los recorridos habilitados.',
                "SERNANP describe el acceso al sector desde Puerto Maldonado como unas tres horas por río seguidas de una caminata. Ese tiempo corresponde al traslado fluvial, no a toda la visita. $protected $water", $reserve, -12.816622, -69.263115],
            'sachavacayoc' => ['Lago Sachavacayoc', 'naturaleza', 'Sector Medio Tambopata', 'Lago de meandro del sector Medio Tambopata. El recorrido permite observar el bosque y las aves asociadas a la cocha.',
                "Desde Puerto Maldonado se accede por río al sector Medio Tambopata y se continúa a pie por trochas. Solicita al operador el tiempo total de la actividad. $protected $water", $reserve, -12.896392, -69.358902],
            'condenado' => ['Lagos Condenado I y II', 'naturaleza', 'Sector Medio Tambopata', 'Sistema de lagos donde SERNANP registra fauna como aves, caimanes y lobos de río. La observación depende de las condiciones del día.',
                "Se llega al sector desde Puerto Maldonado por río y se continúa por trochas. Pregunta qué lago está incluido en el recorrido y si el sendero está habilitado. $protected $water", $reserve, null, null],
            'chuncho' => ['Collpa Chuncho', 'naturaleza', 'Sector Alto Tambopata', 'Barranco natural del río Tambopata donde se reúnen guacamayos y otras aves para consumir arcilla.',
                "SERNANP estima cinco horas y media por vía fluvial hasta el sector Alto Tambopata desde Puerto Maldonado. Acuerda el punto de embarque y los tiempos con el operador. Observa desde el lugar indicado y evita ruidos que alteren a las aves. $protected $water", $reserve, -12.9756762, -69.505017],
        ];
        $rows = [];
        foreach ($entries as $id => [$title, $tag, $slot, $note, $details, $url, $lat, $lng]) {
            $rows[] = [
                'identifier' => $id, 'title' => $title, 'tag' => $tag, 'slot' => $slot, 'note' => $note,
                'visit_details' => $details, 'official_url' => $url, 'reviewed_on' => '2026-12-12',
                'latitude' => $lat ?? 0, 'longitude' => $lng ?? 0,
            ];
        }
        return $rows;
    }
}
