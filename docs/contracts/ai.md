# Contrato de inteligencia artificial

Paquete: `cauce_ai`. Ningún portal llama a `api.meta.ai` por su cuenta.

## Modo

| Variable | Valor |
|---|---|
| `CAUCE_AI_MODE` | `simulated` por defecto. `live` llama al proveedor solo si `CAUCE_META_API_KEY` tiene valor |
| `CAUCE_AI_DAILY_LIMIT` | Entero. Por defecto 200 operaciones no servidas desde caché |

`simulated` no abre red. La respuesta lleva `mode: simulated` y `accountVerified: false`. Una prueba simulada no cuenta como verificación de la cuenta.

La clave vive en `.env`, en la raíz del repositorio. Ese archivo está cubierto por `.gitignore` (`.env` y `.env.*`, con la excepción `!.env.example`). El ejemplo versionado es `.env.example` y no lleva secreto. PHP lee `.env` al construir el modo y no pisa una variable que el proceso ya tenga. La clave no se escribe en la bitácora, no viaja al navegador y no va en `.ddev/config.yaml`. Con `CAUCE_AI_MODE=live` y la clave presente, `image.classify`, `document.extract` y `communique.draft` usan `https://api.meta.ai/v1/chat/completions`. La voz, SAM, la generación de imágenes y las herramientas siguen simuladas.

## Proveedor documentado, no verificado aquí

Base documentada: `https://api.meta.ai/v1`. Autenticación documentada: `Authorization: Bearer`. El libro de cocina oficial describe chat completions, salida estructurada, herramientas, visión, razonamiento y search grounding. La visión general del proveedor documenta además SAM 3.1, transcripción y generación de imágenes.

Una foto real, el 3 de diciembre de 2026, recibió HTTP 200 y `content` vacío: con `max_tokens` en 700 el razonamiento interno agotó el presupuesto (`finish_reason: length`). Una prueba sintética, con el mismo esquema y una imagen mínima, devolvió el JSON en `choices[0].message.content`. El tope de clasificación quedó en 4000 y el tiempo de espera en 30 segundos.

| Operación | Capacidad documentada | Esquema de salida | Estado |
|---|---|---|---|
| `image.classify` | Visión y JSON Schema en chat completions | `cauce_incident_classification` | En vivo solo con modo `live` y clave. Si no, simulada |
| `document.extract` | Comprensión de archivos | `cauce_document_extraction` | Simulada y validada |
| `audio.transcribe` | `muse-voice-transcribe-1.0` | `cauce_transcript` | Simulada y validada |
| `image.segment` | `sam-3.1` | `cauce_segmentation` | Simulada. Las cajas no son medidas físicas |
| `image.generate` | `muse-image-1.0` | `cauce_generated_image` | Simulada. No produce un archivo real |
| `tools.call` | Function calling | `cauce_tool_result` | Ejecuta solo herramientas registradas |
| `communique.draft` | Texto a partir de una ficha cerrada | `cauce_communique` | En vivo solo con modo `live` y clave. El código y las cifras los añade el servidor |

El modelo documentado para clasificación, documentos y herramientas es `muse-spark-1.3` en modo estándar. Contributor mode queda excluido: la investigación de Antigravity indica que puede usar las entradas para entrenar. No se activa.

Search grounding está documentado y no tiene operación en este corte porque las cifras del producto salen de la base.

## Salida estructurada de clasificación

El esquema exigido, alineado con el catálogo de categorías, es:

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "is_valid_urban_incident",
    "category",
    "scope",
    "suggested_department",
    "suggested_title",
    "suggested_description",
    "severity_proposal",
    "confidence",
    "privacy_warning",
    "visual_evidence_notes"
  ],
  "properties": {
    "is_valid_urban_incident": {"type": "boolean"},
    "category": {"type": "string", "enum": ["bache", "residuos", "inundacion", "alumbrado", "senalizacion", "espacio_publico", "otro"]},
    "scope": {"type": "string", "enum": ["participacion", "ambiente"]},
    "suggested_department": {"type": "string", "enum": ["obras", "limpieza", "medio_ambiente", "servicios_publicos", "revision_manual"]},
    "suggested_title": {"type": "string"},
    "suggested_description": {"type": "string"},
    "severity_proposal": {"type": "string", "enum": ["baja", "media", "alta"]},
    "confidence": {"type": "number"},
    "privacy_warning": {"type": "boolean"},
    "visual_evidence_notes": {"type": "array", "items": {"type": "string"}}
  }
}
```

El texto de la ciudadanía viaja en el mensaje de usuario, nunca en el de sistema. Una respuesta que no cumple el esquema se rechaza y la operación queda en estado `rejected`. El reporte no se confirma con ella.

## Herramientas

Una herramienta es de solo lectura y tiene nombre cerrado. La primera es `list_categories`, registrada por `cauce_reports`. Devuelve los identificadores del catálogo. Una herramienta desconocida no se ejecuta.

## Límites y trazabilidad

Cada intento se guarda en `tx_cauceai_operation` con la operación, el modelo, el modo, el estado, el hash de la entrada, el JSON validado o el error, y el registro relacionado cuando existe. El mismo hash de imagen, en una operación ya validada, se reutiliza sin contar otra vez contra el límite.

El límite diario, un error de validación o un fallo del transporte devuelven el modo degradado: `fallback: true` y `proposal: null`. El alta manual del reporte sigue disponible.

El cliente en vivo usa un tiempo de espera de 30 segundos y un solo reintento ante HTTP 429 o 503. No reintenta un 4xx.

## Seguridad

La clave no se lee desde Git ni se envía al navegador. Las imágenes se regraban antes de guardarse. El modo simulado escribe en las notas la marca `SIMULATED`.
