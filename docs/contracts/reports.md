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

Devuelve el JPEG regrabado si la evidencia está autorizada para publicación. `role` es `before` o `after`.

## `GET /cauce/api/reports/{publicCode}/consultation`

Detalle del mapa de Participación. Incluye el resumen público, la procedencia, las transiciones hacia estados públicos con fecha y nota publicable, las intervenciones, la evidencia autorizada y los enlaces a los comunicados publicados para el mismo caso. Los casos sintéticos publicados mantienen su marca y sus ubicaciones aproximadas. Los casos pendientes, históricos o retirados devuelven 404. El endpoint opera por código público y entrega únicamente la información de consulta pública.

Los comunicados incluyen `caseUrl` con el enlace a la ficha en el mapa. `GET /cauce/api/communiques/{publicCode}/{uid}` selecciona un comunicado publicado específico del caso. La ruta sin UID sigue devolviendo el comunicado publicado más reciente.

## `GET /cauce/api/reports/comparison`

Lista los reportes públicos con evidencia autorizada. Incluye la referencia documental de Pariaman cuando está cerrada y se autorizaron ambas fotos. Esa ficha añade `credit` con autoría, fuente, licencia y modificaciones, y queda fuera del mapa público y de los indicadores de Tambopata. `cauce:reports:seed-comparison` instala esa ficha y sus dos evidencias.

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

Lista documentos con `identifier`, `title`, `summary`, `simulated`, `fileUrl` y `findings` (`claim`, `page`, `quote`). `page` indica la página física del PDF, contando desde 1. Las citas verificadas se vinculan al archivo en FAL mediante su UID y huella. `simulated` identifica los datos de referencia del documento aunque las citas se hayan comprobado en el PDF.

`GET /cauce/api/documents/{identifier}/file` devuelve el PDF original con `Content-Type: application/pdf`.

## `GET /cauce/api/procedures` y `GET /cauce/api/attractions`

Trámites y atractivos administrados en TYPO3. La orientación de Servicios y el itinerario de Turismo leen estas listas. Los requisitos se editan en TYPO3. La ficha de Servicios puede incluir `officialUrl`. La ficha de Turismo añade `visitDetails`, `reviewedOn` (`AAAA-MM-DD`) y `officialUrl`. `coords` es un par de latitud y longitud o `null` cuando la ficha carece de un punto verificado. Las entradas de `photos` conservan `url`, `alt`, `credit` y `creditUrl`. Cuando FAL dispone de variantes WebP, la URL se entrega optimizada junto con los campos opcionales `srcset`, `width` y `height`. El catálogo usa esas variantes según el ancho de la ficha.

## `POST /cauce/api/procedures/guide`

Solicitud `{"query":"¿Cómo solicito una licencia?"}`. Consulta de 1 a 400 caracteres.

La respuesta 200 usa el sobre de IA con esta forma para `proposal`:

```json
{
  "identifier": "licencia",
  "summary": "Título vigente de la ficha",
  "officialUrl": "https://www.gob.pe/",
  "blocks": [
    {"type": "checklist", "title": "Documentos", "items": ["Texto de la ficha"]},
    {"type": "steps", "title": "Pasos", "items": ["Texto de la ficha"]},
    {"type": "portal_redirect", "title": "Canal", "body": "Texto de la ficha", "portal": "participa", "label": "Abrir Participación"}
  ],
  "disclaimer": "Aviso orientativo de la ficha"
}
```

El campo `officialUrl` se toma de la ficha y es una URL HTTPS o una cadena vacía. Los valores de `portal` son identificadores de los siete sitios. La interfaz los resuelve mediante sus enlaces nativos. Un texto inválido devuelve 400 `invalid_query`. Una consulta sin ficha devuelve 200 con `fallback: true`, `proposal: null` y `reason: no_matching_procedure`.

Las rutas HTTP de transcripción y orientación devuelven `Cache-Control: private, no-store`. Los fallos de proveedor o cuota conservan el sobre de IA con `fallback: true`.

## `GET /cauce/api/indicators`

`countsByScope.ambiente` coincide con `ambiente.total`. El objeto `ambiente` añade los conteos `published`, `in_intervention`, `resolved` y `byCategory`, con claves del catálogo de categorías (`sin_categoria` si falta la referencia). Cada desglose suma el mismo total de reportes ambientales públicos y se puede contrastar con `GET /cauce/api/reports/public?scope=ambiente`. Ver [indicators.md](indicators.md).

## Seguimiento interno

Estas operaciones no están en el HTTP público. Las usa el backend y la CLI:

- `cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]` añade una fila de historial.
- `cauce:reports:seed-reference` instala cuatro casos ambientales, un caso vial y tres comunicados simulados usando el catálogo de Tambopata. En una instalación nueva, ejecuta primero `cauce:reports:ensure`. Los códigos de referencia son estables y la semilla respeta ediciones, bajas y cambios de estado. Cada comunicado inicial lleva el código y las cifras calculadas al publicarlo. Las ubicaciones son referencias geográficas públicas, y los incidentes y avances se identifican como simulados en los títulos, descripciones y comunicados. [MINCETUR](https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_4-CPS-CB-ZonaDesarrolloTuristico-17092025.pdf#page=36), [Universidad Nacional Amazónica de Madre de Dios](https://repositorio.unamad.edu.pe/server/api/core/bitstreams/e6da6d62-6c11-4301-9ef8-a5e576c59cb6/content#page=41), [estadio](https://mapcarta.com/W307662509), [mercado](https://es.maps.me/maps/country-peru/city-puerto-maldonado-268802158/).
- `cauce:documents:extract <identifier> [--accept=<operationUid>]` prepara o publica una extracción revisada. El flujo completo está en [ai.md](ai.md#extracción-y-publicación-de-pdf).
- `cauce:documents:seed-reference` adjunta tres PDF de referencia para mantenimiento vial, residuos y drenajes, y ejecución presupuestal. Verifica cada cita contra la página correspondiente con Poppler, conserva el identificador del plan vial y sustituye únicamente el marcador original de la semilla. Las repeticiones respetan los documentos modificados o eliminados. `cauce:reports:ensure` también instala estos documentos al preparar el catálogo.

## Comprobante privado

`POST /cauce/api/reports` incluye `receiptToken` al devolver 201. Es un token opaco de 43 caracteres distinto de `publicCode`. La persona debe guardarlo. El alta solo reutiliza un análisis voluntario que ya esté en caché. La admisión manual conserva validación técnica y revisión humana. La aplicación conserva solo el SHA-256 y el comprobante caduca a los 180 días.

`POST /cauce/api/reports/receipt` recibe `{ "receiptToken": "…" }`. Devuelve `publicCode`, `status` y `receivedOn` con la fecha en ISO 8601. Los estados expuestos son `in_review`, `action_needed`, `published`, `in_intervention`, `resolved` y `closed_without_publication`. Un token inválido, vencido o ausente devuelve 404. Las consultas están limitadas por dirección y todas las respuestas válidas o denegadas del controlador del comprobante usan `Cache-Control: private, no-store`. Los códigos CAU siguen resolviendo únicamente casos públicos. Si el estado es `action_needed`, `POST /cauce/api/reports/receipt/clarify` acepta `{ receiptToken, note }` con hasta 800 caracteres. Devuelve el caso a revisión y guarda la nota en el historial interno. Un comprobante válido sin solicitud pendiente recibe HTTP 409.

Las evidencias adjuntas nuevas tienen visibilidad interna hasta que una persona con permiso de Moderación autoriza una foto. El endpoint público requiere tanto el estado público del caso como la autorización de la evidencia. Las observaciones de moderación quedan en la ficha de backend y el resumen público de una intervención se ingresa como un campo separado.

## Catálogos editoriales

Los registros y relaciones de catálogo se leen en LIVE. Los trámites conservan `blocks` y pueden añadir entidad, fuente, revisión y restricciones. Los atractivos pueden devolver fotos publicadas con texto alternativo y crédito, y campos estructurados de visita. `durationMinutes` vale `0` cuando no hay duración documentada. El contrato de documentos admite `fileUrl: null` para fichas que enlazan al original mediante `sourceUrl`. Los anexos de un documento público usan `GET /cauce/api/documents/{identifier}/annex/{referenceUid}`. Un hallazgo editorial solo se muestra si su cita aparece en la página indicada del PDF publicado.

## Consulta pública compartida

`POST /cauce/api/assist` recibe `{ scope, query, assisted, visitMinutes?, landOnly? }`. Acepta `cauce`, `tambopata`, `transparencia`, `turismo`, `ambiente`, `participa` y `servicios`. `query` permite hasta 240 caracteres. `assisted: true` solicita la selección opcional y `visitMinutes` acota la duración documentada de una visita turística cuando es mayor que cero. `landOnly: true` admite solo atractivos con acceso terrestre documentado. Devuelve `{ mode, selectionSource, assistedUnavailable, results }` con `mode` igual a `manual`, `test` o `live`. Cada resultado entrega un identificador, título, extracto y URL producidos por el servidor. Los resultados de PDF incluyen `page` y `simulated`. La selección generada carece de autoridad para crear texto, rutas ni enlaces de respuesta.

`selectionSource` distingue búsqueda directa (`direct`), selección validada de Meta (`meta`), reutilización de una selección validada (`meta-cache`) y selección local de prueba (`test`). La cabecera usa el ámbito global `cauce` desde todos los portales. Incluye fichas individuales de atractivos, trámites, documentos y publicaciones, además de resultados con `category: "Herramienta"` para componentes visibles publicados en Layout. El enlace lleva al componente y las copias de una misma herramienta compiten por un único resultado. Una acción con destino claro se resuelve directamente y puede mostrar también orientación relacionada. La interfaz indica «Selección asistida por IA» cuando se muestran resultados validados de Meta.

Con `scope: "cauce"`, envía `portalOnly: true` para buscar exclusivamente en el sitio que TYPO3 resuelve a partir de la solicitud. El valor predeterminado abarca todos los portales. El índice incluye comunicados e incidencias visibles y los identifica mediante `simulated: true` cuando corresponde. Buscar el código o el título exacto de un caso permite obtener el comunicado y la ubicación en el mapa como destinos distintos. `GET /cauce/api/communiques/{publicCode}` recupera un comunicado publicado aunque esté fuera de los últimos veinte resultados del listado.

La recuperación usa BM25F sobre títulos, encabezados, términos editoriales y contenido. La frecuencia se calcula por destino dentro del ámbito consultado. La cobertura ponderada de conceptos, su proximidad y la diferencia frente al segundo candidato separan las coincidencias claras de las consultas que requieren interpretar la intención. Las secciones de una misma página y los fragmentos del mismo PDF compiten por un resultado. El fragmento ganador conserva su enlace y, para PDF, su número de página. Las restricciones de cada portal se aplican antes del ranking.

En la comparación en DDEV con `82b0d46`, 20 de 26 consultas independientes tenían destinos pertinentes publicados, cuatro carecían de respuesta y dos comprobaban respuestas especiales. El primer resultado pertinente pasó de 15 a 17 de 20 y la presencia entre los tres primeros de 18 a 17 de 20. Las consultas sin respaldo que devolvieron una lista vacía pasaron de dos a cuatro y los destinos repetidos de 14 a cero. El modo de prueba registró 20 decisiones de delegación antes y 19 después, sin contactar a Meta. Una pregunta precisa sobre el monitoreo de Inambari pasó a búsqueda directa, mientras que «licencia» pasó a asistencia por su ambigüedad.
