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
  "submissionKey": "<32 bytes aleatorios en base64url sin relleno>"
}
```

`locationConsent` tiene que ser `true`. La imagen es obligatoria. Conserva `submissionKey` durante los reintentos del mismo envío. La clave tiene 43 caracteres y viaja en el cuerpo. Se trata como dato privado. El campo opcional `duplicateOf` solo puede vincular una coincidencia operativa pública validada por el servidor.

El servidor comprueba la foto antes de crear el reporte o guardar su evidencia. `note` es opcional. Enviar la misma nota y el mismo ámbito que en `analyze` permite reutilizar el análisis de la imagen regrabada. El servidor pide otra foto solo si un análisis en vivo validado determina que la imagen es ajena a una incidencia, con confianza de al menos 0.90. Las fotos ambiguas y los envíos sin análisis en vivo disponible siguen a moderación. `evidenceRejected` en `analyze` anticipa esa misma decisión.

Respuesta 201:

```json
{
  "publicCode": "CAU-20261203-AB12CD",
  "receiptToken": "<comprobante privado>",
  "status": "pending_moderation",
  "replayed": false
}
```

En un reintento idéntico con la misma clave, HTTP 200 devuelve el reporte y comprobante originales con `replayed: true`. Una clave reutilizada con datos distintos devuelve HTTP 409 `submission_conflict`. Envíos sin clave conservan compatibilidad y quedan sujetos a la comprobación de coincidencias.

Antes de guardar, el servidor compara las huellas de las fotos, la distancia, la categoría, el texto, la antigüedad y el estado de los reportes operativos. Una coincidencia devuelve HTTP 409 con `error: "possible_duplicate"` y `duplicateConfirmation`, sin datos del caso existente. Para confirmar que es una incidencia diferente, repite el mismo envío con ese valor. El servidor vuelve a comprobar las coincidencias.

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

Detalle de un reporte público: los mismos campos de la lista, más `history` (`from`, `to`, `actor`, `note`, `date`) e `intervention` (`summary`, `status`) o `null`. `date` es la fecha local de Perú del evento registrado (`AAAA-MM-DD` o `null`). Un código pendiente o desconocido responde 404. La consulta es operativa por defecto. `?scenario=synthetic` permite abrir un caso simulado que esté publicado. Su ficha identifica la simulación y omite los enlaces a evidencias.

## `GET /cauce/api/reports/{publicCode}/evidence/{role}`

Devuelve el JPEG regrabado si la evidencia está autorizada para publicación. `role` es `before` o `after`.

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

`resourceType` distingue `pdf`, `external` y `dataset`. `fileUrl` y las citas solo se ofrecen para un PDF verificable en FAL. Los conjuntos validados añaden `dataset` con fuente, cobertura, periodo, unidad, descarga original y agregados disponibles. Incluye el total territorial y la distribución provincial, con dimensiones adicionales cuando están documentadas. Los registros fuera del ámbito se cuentan en `outsideCoverage` y los identificadores ausentes o repetidos en `omitted`, cuando corresponda. `sourceUrl` conserva la referencia original.

`GET /cauce/api/documents/{identifier}/file` devuelve el PDF original con `Content-Type: application/pdf`. La búsqueda documental puede devolver `documentIdentifier` y `page` para llevar a la lectura y, cuando corresponda, al fragmento de un PDF.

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

Las cifras principales corresponden a la actividad operativa. `countsByScope.ambiente` coincide con `ambiente.total`. El objeto `ambiente` desglosa sus casos públicos por estado actual y categoría. Para contrastarlo con `GET /cauce/api/reports/public?scope=ambiente`, filtra las fichas por procedencia operativa.

`participationByOrigin` entrega el mismo cálculo para `operational` y `synthetic`, incluido `receivedTotal`, los estados y los cruces de ámbito y categoría. Los históricos oficiales aparecen en `historicalBySource`. Ver [el contrato de indicadores](indicators.md).

## Seguimiento interno

Estas operaciones no están en el HTTP público. Las usa el backend y la CLI:

- `cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]` añade una fila de historial.
- `cauce:reports:provenance --test-code=<código>` muestra el efecto de separar un reporte de prueba confirmado. Repite `--test-code` para especificar varios códigos y añade `--apply` para clasificarlos como referencias. Conserva el reporte y su historial.
- `cauce:reports:seed-reference` instala cuatro casos ambientales, un caso vial y tres comunicados simulados usando el catálogo de Tambopata. En una instalación nueva, ejecuta primero `cauce:reports:ensure`. Los códigos de referencia son estables y la semilla respeta ediciones, bajas y cambios de estado. Cada comunicado inicial lleva el código y las cifras calculadas al publicarlo. Las ubicaciones son referencias geográficas públicas, y los incidentes y avances se identifican como simulados en los títulos, descripciones y comunicados. [MINCETUR](https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_4-CPS-CB-ZonaDesarrolloTuristico-17092025.pdf#page=36), [Universidad Nacional Amazónica de Madre de Dios](https://repositorio.unamad.edu.pe/server/api/core/bitstreams/e6da6d62-6c11-4301-9ef8-a5e576c59cb6/content#page=41), [estadio](https://mapcarta.com/W307662509), [mercado](https://es.maps.me/maps/country-peru/city-puerto-maldonado-268802158/).
- `cauce:documents:extract <identifier> [--accept=<operationUid>]` prepara o publica una extracción revisada. El flujo completo está en [ai.md](ai.md#extracción-y-publicación-de-pdf).
- `cauce:documents:seed-reference` adjunta tres PDF de referencia para mantenimiento vial, residuos y drenajes, y ejecución presupuestal. Verifica cada cita contra la página correspondiente con Poppler, conserva el identificador del plan vial y sustituye únicamente el marcador original de la semilla. Las repeticiones respetan los documentos modificados o eliminados. `cauce:reports:ensure` también instala estos documentos al preparar el catálogo.

## Comprobante privado

`POST /cauce/api/reports` incluye `receiptToken` al devolver 201. Es un token opaco de 43 caracteres distinto de `publicCode`. La persona debe guardarlo. El alta solo reutiliza un análisis voluntario que ya esté en caché. La admisión manual conserva validación técnica y revisión humana. La aplicación conserva solo el SHA-256 y el comprobante caduca a los 180 días.

`POST /cauce/api/reports/receipt` recibe `{ "receiptToken": "…" }`. Devuelve `publicCode`, `status` y `receivedOn` con la fecha en ISO 8601. Los estados expuestos son `in_review`, `action_needed`, `published`, `in_intervention`, `resolved` y `closed_without_publication`. Un token inválido, vencido o ausente devuelve 404. Las consultas están limitadas por dirección y todas las respuestas válidas o denegadas del controlador del comprobante usan `Cache-Control: private, no-store`. Los códigos CAU siguen resolviendo únicamente casos públicos. Cuando el estado es `action_needed`, la consulta autenticada con comprobante incluye `citizenMessage` si Moderación escribió un mensaje específico. Kori muestra ese mensaje junto al formulario de respuesta. Si el estado es `action_needed`, `POST /cauce/api/reports/receipt/clarify` acepta `{ receiptToken, note }` con hasta 800 caracteres. Devuelve el caso a revisión y guarda la nota en el historial interno. Un comprobante válido sin solicitud pendiente recibe HTTP 409.

Las evidencias adjuntas nuevas tienen visibilidad interna hasta que una persona con permiso de Moderación autoriza una foto. El endpoint público requiere tanto el estado público del caso como la autorización de la evidencia. Las observaciones internas, las correcciones editoriales y las respuestas ciudadanas quedan en la ficha de backend. El mensaje para el ciudadano se guarda por separado y solo se devuelve en la consulta privada mientras la solicitud esté pendiente. El resumen público de una intervención tiene su propio campo.

Moderación puede retirar un caso público y devolverlo a revisión con un motivo interno obligatorio. El código, el comprobante, las intervenciones y los eventos anteriores se conservan. El retiro revoca las autorizaciones de fotografías y devuelve los comunicados vinculados a borrador en la misma operación. El mapa, la búsqueda y los totales públicos siguen el estado vigente. El caso sigue contando como recibido. Si vuelve a publicarse, las evidencias y los comunicados requieren sus respectivas autorizaciones. Las confirmaciones se verifican contra la revisión del expediente que se mostró al operador.

La ficha de moderación sirve cartografía local de Puerto Maldonado y Madre de Dios. Las coordenadas aparecen en la ficha autorizada. La vista no solicita teselas ni envía la posición fuera de Cauce. El extracto urbano utiliza vías y cursos de agua de [OpenStreetMap](https://www.openstreetmap.org/copyright), bajo ODbL, con cobertura entre −69.21 y −69.145 de longitud y −12.625 y −12.565 de latitud. El extracto regional recorta la capa de ríos a escala 1:10 millones de [Natural Earth](https://github.com/nvkelso/natural-earth-vector/blob/ca96624a56bd078437bca8184e78163e5039ad19/geojson/ne_10m_rivers_lake_centerlines.geojson), de dominio público. Los datos cartográficos se distribuyen con el código y se consultan desde la ficha autenticada.

### Mis reportes

En Participación, `cauce.citizen.storagePid` y `cauce.citizen.groupUid` identifican una carpeta de usuarios del sitio y un grupo frontend activo de esa misma carpeta. Ambos ajustes parten de cero. El administrador crea los registros **Website Usergroup** y **Website User** en **Contenido → Registros** y asigna el grupo directamente a cada usuario. El módulo **Sitios → Configuración → Ajustes** permite configurar los UID para Participación. Los demás portales conservan sus flujos públicos.

Los endpoints bajo `/cauce/api/citizen/` usan la sesión frontend de TYPO3. Las escrituras reciben JSON desde el origen de Participación. Solo la cuenta titular puede listar o aclarar un reporte vinculado. El alta autenticada guarda la titularidad en `fe_user`. Un reporte anónimo puede vincularse una sola vez con su comprobante privado vigente. Si Moderación solicitó una aclaración, la respuesta de la cuenta devuelve el caso a revisión y registra el evento. El comprobante sigue permitiendo la consulta privada a quien lo conserve.



## Catálogos editoriales

Los registros y relaciones de catálogo se leen en LIVE. Los trámites conservan `blocks` y pueden añadir entidad, fuente, revisión y restricciones. Los atractivos pueden devolver fotos publicadas con texto alternativo y crédito, y campos estructurados de visita. `durationMinutes` vale `0` cuando no hay duración documentada. El contrato de documentos admite `fileUrl: null` para fichas que enlazan al original mediante `sourceUrl`. Los anexos de un documento público usan `GET /cauce/api/documents/{identifier}/annex/{referenceUid}`. Un hallazgo editorial solo se muestra si su cita aparece en la página indicada del PDF publicado.

## Consulta pública compartida

`POST /cauce/api/assist` recibe `{ scope, query, assisted, visitMinutes?, landOnly? }`. Acepta `cauce`, `tambopata`, `transparencia`, `turismo`, `ambiente`, `participa` y `servicios`. `query` permite hasta 240 caracteres. `assisted: true` solicita la selección opcional y `visitMinutes` acota la duración documentada de una visita turística cuando es mayor que cero. `landOnly: true` admite solo atractivos con acceso terrestre documentado. Devuelve `{ mode, selectionSource, assistedUnavailable, results }` con `mode` igual a `manual`, `test` o `live`. Cada resultado entrega un identificador, título, extracto y URL producidos por el servidor. Los resultados de PDF incluyen `page` y `simulated`. La selección generada carece de autoridad para crear texto, rutas ni enlaces de respuesta.

`selectionSource` distingue búsqueda directa (`direct`), selección validada de Meta (`meta`), reutilización de una selección validada (`meta-cache`) y selección local de prueba (`test`). La cabecera usa el ámbito global `cauce` desde todos los portales. Incluye fichas individuales de atractivos, trámites, documentos y publicaciones, además de resultados con `category: "Herramienta"` para componentes visibles publicados en Layout. El enlace lleva al componente y las copias de una misma herramienta compiten por un único resultado. Una acción con destino claro se resuelve directamente y puede mostrar también orientación relacionada. La interfaz indica «Selección asistida por IA» cuando se muestran resultados validados de Meta.

Con `scope: "cauce"`, envía `portalOnly: true` para buscar exclusivamente en el sitio que TYPO3 resuelve a partir de la solicitud. El valor predeterminado abarca todos los portales. El índice incluye comunicados e incidencias visibles y los identifica mediante `simulated: true` cuando corresponde. Buscar el código o el título exacto de un caso permite obtener el comunicado y la ubicación en el mapa como destinos distintos. `GET /cauce/api/communiques/{publicCode}` recupera un comunicado publicado aunque esté fuera de los últimos veinte resultados del listado. La variante `GET /cauce/api/communiques/{publicCode}/{uid}` valida el comunicado publicado exacto que originó una visita al mapa.

El catálogo usa `scope: "servicios"` para recuperar únicamente sus fichas publicadas mediante el mismo ranking. Los trámites devuelven `procedureIdentifier` y un enlace al componente de catálogo con `?tramite=<identificador>`. El catálogo conserva los enlaces anteriores del tipo `#tramite-<identificador>`. `featuredId` identifica una coincidencia directa de alta confianza cuando existe. La apertura comercial se apoya en la ficha publicada de operación del establecimiento. Una consulta explícita de constitución o alta tributaria requiere material publicado que cubra ese tema.

La recuperación usa BM25F sobre títulos, encabezados, términos editoriales y contenido. La frecuencia se calcula por destino dentro del ámbito consultado. La cobertura ponderada de conceptos, su proximidad y la diferencia frente al segundo candidato separan las coincidencias claras de las consultas que requieren interpretar la intención. Las secciones de una misma página y los fragmentos del mismo PDF compiten por un resultado. El fragmento ganador conserva su enlace y, para PDF, su número de página. Las restricciones de cada portal se aplican antes del ranking.

En la comparación en DDEV con `82b0d46`, 20 de 26 consultas independientes tenían destinos pertinentes publicados, cuatro carecían de respuesta y dos comprobaban respuestas especiales. El primer resultado pertinente pasó de 15 a 17 de 20 y la presencia entre los tres primeros de 18 a 17 de 20. Las consultas sin respaldo que devolvieron una lista vacía pasaron de dos a cuatro y los destinos repetidos de 14 a cero. El modo de prueba registró 20 decisiones de delegación antes y 19 después, sin contactar a Meta. Una pregunta precisa sobre el monitoreo de Inambari pasó a búsqueda directa, mientras que «licencia» pasó a asistencia por su ambigüedad.
