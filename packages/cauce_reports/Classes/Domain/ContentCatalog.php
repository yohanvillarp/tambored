<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class ContentCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function procedures(): array
    {
        return [
            [
                'identifier' => 'licencia',
                'title' => 'Guía orientativa: Licencia de funcionamiento para comercio local',
                'keywords' => 'negocio,bodega,licencia,comercio,tienda,local',
                'disclaimer' => 'Información de muestra orientativa. Confirma requisitos y tasas vigentes en la entidad municipal.',
                'blocks_json' => json_encode([
                    ['type' => 'checklist', 'title' => 'Documentos habituales de referencia', 'items' => [
                        'Documento de identidad del titular o representante legal.',
                        'Dirección exacta y referencia de zonificación del establecimiento.',
                        'Declaración básica del giro comercial y condiciones de seguridad.',
                    ]],
                    ['type' => 'steps', 'title' => 'Recorrido sugerido', 'items' => [
                        'Verifica que el giro comercial sea compatible con la zona.',
                        'Reúne la documentación básica antes de acudir a mesa de partes.',
                        'Conserva el número de expediente para tu seguimiento.',
                    ]],
                ], JSON_THROW_ON_ERROR),
            ],
            [
                'identifier' => 'residuos',
                'title' => 'Atención de residuos sólidos y limpieza pública',
                'keywords' => 'residuos,basura,limpieza,recojo,desmonte',
                'disclaimer' => 'Esta solicitud se atiende mejor mediante un reporte con fotografía y ubicación en el mapa.',
                'blocks_json' => json_encode([
                    ['type' => 'portal_redirect', 'title' => 'Registrar alerta en Participación o Ambiente', 'body' => 'Sube una fotografía del punto de acumulación y marca la ubicación.', 'portal' => 'participa', 'label' => 'Ir a reportar incidencia'],
                ], JSON_THROW_ON_ERROR),
            ],
            [
                'identifier' => 'via-publica',
                'title' => 'Reporte de incidencias en vía pública',
                'keywords' => 'bache,pista,calle,alumbrado,poste,hueco,via,vía,inundacion',
                'disclaimer' => 'El reporte ciudadano permite adjuntar fotografía, confirmar la ubicación y seguir la atención.',
                'blocks_json' => json_encode([
                    ['type' => 'portal_redirect', 'title' => 'Abrir estudio de reportes ciudadanos', 'body' => 'El portal de Participación registra baches, alumbrado, señalización e inundaciones.', 'portal' => 'participa', 'label' => 'Abrir Participación ciudadana'],
                ], JSON_THROW_ON_ERROR),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function attractions(): array
    {
        return [
            ['identifier' => 'sandoval', 'title' => 'Lago Sandoval', 'tag' => 'naturaleza', 'slot' => 'Mañana', 'note' => 'Navegación fluvial y caminata interpretativa entre aguajales en la Reserva Nacional Tambopata.', 'latitude' => -12.6061, 'longitude' => -69.0442],
            ['identifier' => 'reserva', 'title' => 'Reserva Nacional Tambopata', 'tag' => 'naturaleza', 'slot' => 'Jornada completa', 'note' => 'Observación de fauna silvestre y bosque húmedo con operadores locales autorizados.', 'latitude' => -12.8333, 'longitude' => -69.2833],
            ['identifier' => 'malecon', 'title' => 'Malecón Grau y confluencia de ríos', 'tag' => 'cultura', 'slot' => 'Atardecer', 'note' => 'Encuentro de los ríos Tambopata y Madre de Dios desde el mirador urbano.', 'latitude' => -12.5924, 'longitude' => -69.1772],
            ['identifier' => 'mirador', 'title' => 'Mirador de la Biodiversidad', 'tag' => 'cultura', 'slot' => 'Media mañana o tarde', 'note' => 'Vista panorámica de Puerto Maldonado y del dosel amazónico.', 'latitude' => -12.6015, 'longitude' => -69.1904],
            ['identifier' => 'mercado', 'title' => 'Mercado Modelo y sabores amazónicos', 'tag' => 'gastronomia', 'slot' => 'Mediodía', 'note' => 'Frutas de estación y cocina tradicional local.', 'latitude' => -12.5964, 'longitude' => -69.1889],
        ];
    }

    public static function samplePdf(): string
    {
        return "%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    }
}
