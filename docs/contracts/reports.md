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

Lista reportes `published`, `in_intervention` y `resolved`.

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

Lista comunicados en estado `published` cuyo reporte sigue siendo público. Un borrador no aparece. El cuerpo ya incluye el código del reporte y la frase de indicadores calculada en el servidor.

```json
{
  "communiques": [
    {
      "publicCode": "CAU-20261203-AB12CD",
      "title": "Comunicado CAU-20261203-AB12CD",
      "body": "Texto revisado por un editor.",
      "reportStatus": "resolved"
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

La respuesta usa el sobre de [ai.md](ai.md). En modo simulado, `proposal.transcript` lleva la marca `SIMULATED`. El audio no sale del servidor.

## `POST /cauce/api/reports/segment`

```json
{"imageBase64": "<bytes>", "prompt": "incidencia"}
```

`proposal.boxes` son fracciones del ancho y del alto. `proposal.physical_measurement` es `false`. No son medidas físicas.

## `GET /cauce/api/documents`

Lista documentos con `title`, `summary`, `simulated`, `fileUrl` y `findings` (`claim`, `page`, `quote`). `GET /cauce/api/documents/{identifier}/file` descarga el PDF original.

## `GET /cauce/api/procedures` y `GET /cauce/api/attractions`

Trámites y atractivos administrados en TYPO3. La orientación de Servicios y el itinerario de Turismo leen estas listas. Los requisitos siguen siendo texto editado, no texto inventado por un modelo.

## `GET /cauce/api/indicators`

Ver [indicators.md](indicators.md).

## Seguimiento interno

Estas operaciones no están en el HTTP público. Las usa el backend y la CLI:

- `cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]`

Cada una añade una fila de historial.
