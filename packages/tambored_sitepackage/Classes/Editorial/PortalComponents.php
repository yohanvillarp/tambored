<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Editorial;

final class PortalComponents
{
    // [Nombre, icono de TYPO3, fuente, portales, campos adicionales, tabla de origen]
    public const TYPES = [
        'cauce_resource_search' => ['Búsqueda y orientación', 'actions-filter', 'Consulta de recursos publicados del portal. La asistencia de IA es opcional.', ['cauce', 'tambopata', 'transparencia', 'turismo', 'ambiente'], 'header;Título de la búsqueda,subheader;Pregunta o etiqueta del campo'],
        'cauce_participa_heading' => ['Cabecera de Participación', 'content-header', 'Usa los textos del sitio cuando los campos de la cabecera están vacíos.', ['participa'], 'header;Título,tx_tambored_kicker,bodytext;Introducción'],
        'cauce_participa_pulse' => ['Resumen de reportes', 'actions-chart-bar', 'Conteos calculados de reportes públicos.', ['participa']],
        'cauce_report_form' => ['Formulario de reportes ciudadanos', 'content-form', 'Categorías y ámbitos del registro de reportes. La asistencia sobre evidencias es opcional.', ['participa'], '', 'tx_caucereports_report'],
        'cauce_private_tracking' => ['Seguimiento ciudadano', 'actions-filter', 'Consulta privada mediante comprobante y consulta pública por código CAU.', ['participa']],
        'cauce_public_map' => ['Mapa de reportes públicos', 'actions-map', 'Reportes y avances públicos del módulo Reportes Cauce.', ['participa'], '', 'tx_caucereports_report'],
        'cauce_participation_story' => ['Recorrido de un reporte', 'content-menu-pages', 'Explica las etapas del reporte ciudadano.', ['participa']],
        'cauce_evidence_comparison' => ['Comparación antes y después', 'content-image', 'Evidencias autorizadas de intervenciones públicas.', ['participa'], '', 'tx_caucereports_report'],
        'cauce_transparency_heading' => ['Cabecera de Transparencia', 'content-header', 'Usa los textos del sitio cuando los campos de la cabecera están vacíos.', ['transparencia'], 'header;Título,bodytext;Introducción'],
        'cauce_transparency_summary' => ['Resumen de Transparencia', 'actions-chart-bar', 'Cifras operativas, fuentes oficiales y selección documental.', ['transparencia'], 'header;Título del resumen,subheader;Introducción'],
        'cauce_public_indicators' => ['Indicadores y filtros', 'actions-chart-bar', 'Cifras operativas y simuladas, con referencias históricas independientes.', ['transparencia'], 'header;Título de los indicadores,subheader;Introducción'],
        'cauce_case_traceability' => ['Consulta y trazabilidad de casos', 'content-menu-pages', 'Casos públicos e historial editorial. El seguimiento completo se abre en Participación.', ['transparencia'], 'header;Título del explorador,bodytext;Introducción pública,subheader;Términos de búsqueda', 'tx_caucereports_report'],
        'cauce_document_room' => ['Sala documental y comparador', 'content-text', 'Documentos, referencias y conjuntos abiertos publicados en Registros.', ['transparencia'], 'header;Título de la biblioteca,bodytext;Introducción pública,subheader;Términos de búsqueda', 'tx_caucereports_document'],
        'cauce_services_catalog' => ['Catálogo y orientación de trámites', 'content-menu-pages', 'Fichas, requisitos y canales oficiales del catálogo de trámites en Registros.', ['servicios'], 'tx_tambored_show_masthead;Mostrar cabecera con buscador,header;Título de la cabecera,tx_tambored_kicker,bodytext;Introducción', 'tx_caucereports_procedure'],
        'cauce_tourism_invitation' => ['Acceso a los atractivos de Tambopata', 'content-header', 'Texto editorial y enlace administrables en este elemento.', ['turismo'], 'header;Título,bodytext;Introducción,tx_tambored_primary_label,tx_tambored_primary_link'],
        'cauce_tourism_catalog' => ['Catálogo de atractivos turísticos', 'content-image', 'Fichas, fotografías FAL y condiciones de visita del catálogo de Turismo.', ['turismo'], '', 'tx_caucereports_attraction'],
        'cauce_tourism_planner' => ['Planificador de visitas y mapa', 'actions-map', 'Opciones del catálogo turístico con acceso, duración y restricciones documentados.', ['turismo'], '', 'tx_caucereports_attraction'],
        'cauce_tambopata_heading' => ['Cabecera de Tambopata y cifras', 'content-header', 'Usa los textos del sitio cuando los campos están vacíos. Las cifras provienen de los reportes.', ['tambopata'], 'header;Título,bodytext;Introducción'],
        'cauce_tambopata_communiques' => ['Comunicados de Tambopata', 'content-text', 'Comunicados autorizados vinculados a casos operativos.', ['tambopata'], '', 'tx_caucereports_report'],
        'cauce_tambopata_publications' => ['Publicaciones de Tambopata', 'content-text', 'Publicaciones, categorías y fotografías registradas en Tambopata.', ['tambopata'], '', 'tx_tamboredsitepackage_activity'],
        'cauce_tambopata_directory' => ['Directorio de áreas de Tambopata', 'content-menu-pages', 'Páginas visibles del árbol de Tambopata.', ['tambopata']],
        'cauce_tambopata_agenda' => ['Agenda y casos recientes', 'content-menu-pages', 'Actividades en Registros y casos públicos. La agenda distingue próximas actividades y archivo.', ['tambopata'], '', 'tx_tamboredsitepackage_activity'],
        'cauce_environment_heading' => ['Cabecera de Ambiente', 'content-image', 'Fotografía de este elemento. Usa los textos del sitio cuando los campos están vacíos.', ['ambiente'], 'header;Título,bodytext;Introducción,image;Fotografía de portada'],
        'cauce_environment_map' => ['Mapa e indicadores ambientales', 'actions-map', 'Reportes públicos del ámbito ambiental, indicadores y accesos a las páginas del portal.', ['ambiente'], '', 'tx_caucereports_report'],
    ];

    // Capacidades que el índice puede descubrir a partir de un elemento publicado.
    public const SEARCH = [
        'cauce_report_form' => [
            'capability' => 'report.create',
            'actions' => 'reportar registrar comunicar enviar avisar',
            'topics' => 'Incidencias urbanas y ambientales, basura y residuos, calles, veredas, baches, drenajes, inundaciones, alumbrado, fotos y ubicación.',
            'description' => 'Registra una incidencia con su ubicación, una descripción y fotografías si las tienes.',
        ],
        'cauce_private_tracking' => [
            'actions' => 'seguir rastrear consultar verificar',
            'topics' => 'Estado de un reporte, seguimiento de incidencias, comprobante privado y código CAU.',
        ],
        'cauce_public_map' => [
            'actions' => 'ver consultar explorar ubicar',
            'topics' => 'Mapa de incidencias urbanas, reportes ciudadanos, localización e intervenciones.',
        ],
        'cauce_environment_map' => [
            'actions' => 'ver consultar explorar ubicar',
            'topics' => 'Mapa ambiental, residuos, inundaciones, espacios públicos y reportes georreferenciados.',
        ],
        'cauce_tourism_planner' => [
            'actions' => 'planear planificar organizar armar preparar',
            'topics' => 'Plan de visita, itinerario, recorrido turístico, atractivos, preferencias, duración y acceso.',
        ],
        'cauce_document_room' => [
            'actions' => 'buscar leer comparar descargar',
            'topics' => 'Documentos, publicaciones en PDF, citas, páginas, fuentes y comparación documental.',
        ],
        'cauce_evidence_comparison' => [
            'actions' => 'comparar ver',
            'topics' => 'Fotografías antes y después, evidencias e intervenciones.',
        ],
    ];

    public static function forPortal(string $portal): array
    {
        return array_keys(array_filter(self::TYPES, static fn (array $type): bool => in_array($portal, $type[3], true)));
    }
}
