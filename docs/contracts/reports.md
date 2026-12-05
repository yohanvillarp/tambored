# Contrato HTTP de reportes

Prefijo: `/cauce/api`. Las respuestas son JSON. No hay plantilla visual.

El middleware responde antes del resolver de páginas. El resto de rutas sigue el sitio TYPO3.

Un `POST` con cabecera `Origin` de otro host recibe 403 `origin`. Sin esa cabecera, la petición se acepta para las pruebas de servidor. El formulario del navegador enviará el origen del portal.

## `POST /cauce/api/reports/analyze`

Analiza una imagen y devuelve una propuesta. No crea un reporte.

```json
{
  "scope": "participacion",
  "note": "Texto del ciudadano, tratado como dato",
  "imageBase64": "<bytes en base64>"
}
```

`scope` es `participacion` o `ambiente`. `note` es opcional.

Respuesta 200:

```json
{
  "mode": "simulated",
  "accountVerified": false,
  "fallback": false,
  "operationUid": 1,
  "evidenceRejected": false,
  "proposal": {}
}
```

`proposal` cumple el esquema `cauce_incident_classification` descrito en [ai.md](ai.md). `mode=simulated` significa que no hubo llamada a Meta. Si el límite diario se agota, `fallback` es `true` y `proposal` es `null`: el formulario debe ofrecer la clasificación manual.

Errores 400: `invalid_json`, `invalid_scope`, `invalid_image`.

## `POST /cauce/api/reports`

Crea un reporte en `pending_moderation`.

```json
{
  "scope": "participacion",
  "territory": "tambopata",
  "category": "bache",
  "department": "obras",
  "title": "Hundimiento en la calzada",
  "description": "Descripción confirmada por la persona",
  "latitude": -12.593,
  "longitude": -69.189,
  "locationConsent": true,
  "imageBase64": "<bytes en base64>",
  "note": "",
  "duplicateOf": ""
}
```

`locationConsent` tiene que ser `true`. `duplicateOf` es un `publicCode` opcional. La imagen es obligatoria en este contrato.

El servidor comprueba la foto antes de crear el reporte o guardar su evidencia. `note` es opcional. Enviar la misma nota y el mismo ámbito que en `analyze` permite reutilizar el análisis de la imagen regrabada. El servidor pide otra foto solo si un análisis en vivo validado determina que la imagen es ajena a una incidencia, con confianza de al menos 0.90. Las fotos ambiguas y los envíos sin análisis en vivo disponible siguen a moderación. `evidenceRejected` en `analyze` anticipa esa misma decisión.

Respuesta 201:

```json
{
  "publicCode": "CAU-20261203-AB12CD",
  "status": "pending_moderation",
  "possibleDuplicates": [
    {"publicCode": "CAU-...", "distanceMeters": 42}
  ]
}
```

Los posibles duplicados son reportes del mismo ámbito y categoría, no rechazados, a 80 m o menos. No se fusionan solos.

Errores 400: `invalid_json`, `invalid_report_text`, `invalid_scope`, `inactive_territory`, `unknown_category`, `category_scope`, `unknown_department`, `location_required`, `outside_area`, `invalid_image`, `unrelated_evidence`. `invalid_report_text` pide título y descripción con texto. `unrelated_evidence` pide una fotografía donde se vea la incidencia.

## `GET /cauce/api/reports/public`

Lista reportes `published`, `in_intervention` y `resolved`. El parámetro opcional `scope` acepta `ambiente` o `participacion`. Sin parámetro se listan ambos ámbitos. Un valor inválido devuelve 400 `invalid_scope`.

```json
{
  "reports": [
    {
      "publicCode": "CAU-20261203-AB12CD",
      "title": "Hundimiento en la calzada",
      "description": "Descripción confirmada",
      "scope": "participacion",
      "category": "bache",
      "status": "published",
      "latitude": -12.593,
      "longitude": -69.189
    }
  ]
}
```

No incluye la propuesta de IA ni la nota interna. Cada reporte público incluye `evidence`, con `role` (`before` o `after`) y `url`. Esa URL solo responde cuando el reporte ya es público.

## `GET /cauce/api/communiques`

Lista hasta 20 comunicados publicados cuyo reporte sigue siendo público. El orden es por fecha de última edición descendente, con el UID como desempate descendente. `updatedAt` es la fecha de última edición en ISO 8601 UTC. `summary` se deriva del primer párrafo del cuerpo y se abrevia si resulta largo. Los borradores quedan fuera de la lista.

```json
{
  "communiques": [
    {
      "publicCode": "CAU-20261203-AB12CD",
      "title": "Comunicado CAU-20261203-AB12CD",
      "summary": "Texto revisado por un editor.",
      "body": "Texto revisado por un editor.",
      "reportStatus": "resolved",
      "updatedAt": "2026-12-05T15:00:00+00:00"
    }
  ]
}
```

## `GET /cauce/api/reports/{publicCode}`

Detalle de un reporte público: los mismos campos de la lista, más `history` (`from`, `to`, `actor`, `note`) e `intervention` (`summary`, `status`) o `null`. Un código pendiente o desconocido responde 404.

## `GET /cauce/api/reports/{publicCode}/evidence/{role}`

Devuelve el JPEG regrabado. `role` es `before` o `after`.

## `POST /cauce/api/audio/transcribe`

```json
{"audioBase64": "<bytes>", "mime": "audio/webm"}
```

Acepta MIME `audio/webm`, `audio/ogg`, `audio/mp4`, `audio/x-m4a`, `audio/wav` y `audio/x-wav`, incluidos parámetros de códec de MediaRecorder. En vivo se envía WAV regrabado a Meta. Un archivo inválido devuelve 400 `invalid_audio`.

La respuesta 200 usa el sobre de [ai.md](ai.md). Un éxito en vivo tiene `proposal: {"transcript":"Hay un bache en la vía","language":"und"}`. En modo simulado el texto lleva la marca `SIMULATED`. En degradación `fallback` es `true` y `proposal` es `null`.

## `POST /cauce/api/reports/segment`

```json
{"imageBase64": "<bytes>", "prompt": "incidencia"}
```

`proposal.boxes` son fracciones del ancho y del alto. `proposal.physical_measurement` es `false`. No son medidas físicas.

## `GET /cauce/api/documents`

Lista documentos con `title`, `summary`, `simulated`, `fileUrl` y `findings` (`claim`, `page`, `quote`). `GET /cauce/api/documents/{identifier}/file` descarga el PDF original.

## `GET /cauce/api/procedures` y `GET /cauce/api/attractions`

Trámites y atractivos administrados en TYPO3. La orientación de Servicios y el itinerario de Turismo leen estas listas. Los requisitos siguen siendo texto editado, no texto inventado por un modelo.

## `POST /cauce/api/procedures/guide`

Solicitud `{"query":"¿Cómo solicito una licencia?"}`. Consulta de 1 a 400 caracteres.

La respuesta 200 usa el sobre de IA con esta forma para `proposal`:

```json
{
  "identifier": "licencia",
  "summary": "Título vigente de la ficha",
  "blocks": [
    {"type": "checklist", "title": "Documentos", "items": ["Texto de la ficha"]},
    {"type": "steps", "title": "Pasos", "items": ["Texto de la ficha"]},
    {"type": "portal_redirect", "title": "Canal", "body": "Texto de la ficha", "portal": "participa", "label": "Abrir Participación"}
  ],
  "disclaimer": "Aviso orientativo de la ficha"
}
```

Los valores de `portal` son identificadores de los siete sitios. La interfaz los resuelve mediante sus enlaces nativos. Un texto inválido devuelve 400 `invalid_query`. Una consulta sin ficha devuelve 200 con `fallback: true`, `proposal: null` y `reason: no_matching_procedure`.

Las rutas HTTP de transcripción y orientación devuelven `Cache-Control: private, no-store`. Los fallos de proveedor o cuota conservan el sobre de IA con `fallback: true`.

## `GET /cauce/api/indicators`

`countsByScope.ambiente` coincide con `ambiente.total`. El objeto `ambiente` añade los conteos `published`, `in_intervention`, `resolved` y `byCategory`, con claves del catálogo de categorías (`sin_categoria` si falta la referencia). Cada desglose suma el mismo total de reportes ambientales públicos y se puede contrastar con `GET /cauce/api/reports/public?scope=ambiente`. Ver [indicators.md](indicators.md).

## Seguimiento interno

Estas operaciones no están en el HTTP público. Las usa el backend y la CLI:

- `cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]` añade una fila de historial.
- `cauce:reports:seed-reference` instala cuatro casos ambientales, un caso vial y tres comunicados simulados usando el catálogo de Tambopata. En una instalación nueva, ejecuta primero `cauce:reports:ensure`. Los códigos de referencia son estables y la semilla respeta ediciones, bajas y cambios de estado. Cada comunicado inicial lleva el código y las cifras calculadas al publicarlo. Las ubicaciones son referencias geográficas públicas, y los incidentes y avances se identifican como simulados en los títulos, descripciones y comunicados. [MINCETUR](https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_4-CPS-CB-ZonaDesarrolloTuristico-17092025.pdf#page=36), [Universidad Nacional Amazónica de Madre de Dios](https://repositorio.unamad.edu.pe/server/api/core/bitstreams/e6da6d62-6c11-4301-9ef8-a5e576c59cb6/content#page=41), [estadio](https://mapcarta.com/W307662509), [mercado](https://es.maps.me/maps/country-peru/city-puerto-maldonado-268802158/).
- `cauce:documents:extract <identifier> [--accept=<operationUid>]` prepara o publica una extracción revisada. El flujo completo está en [ai.md](ai.md#extracción-y-publicación-de-pdf).
