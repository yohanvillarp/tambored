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
  "duplicateOf": ""
}
```

`locationConsent` tiene que ser `true`. `duplicateOf` es un `publicCode` opcional. La imagen es obligatoria en este contrato.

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

Errores 400: `invalid_json`, `invalid_scope`, `inactive_territory`, `unknown_category`, `category_scope`, `unknown_department`, `location_required`, `outside_area`, `invalid_image`.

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

No incluye la propuesta de IA, la nota interna ni la URL del archivo. El archivo permanece en el almacenamiento no público hasta una entrega posterior de ficheros autorizados.

## `GET /cauce/api/indicators`

Ver [indicators.md](indicators.md).

## Seguimiento interno

Estas operaciones no están en el HTTP público. Las usa el backend y la CLI:

- `cauce:reports:transition <publicCode> publish|reject|intervene|resolve [nota]`

Cada una añade una fila de historial.
