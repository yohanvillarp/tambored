# Contrato de inteligencia artificial

Paquete: `cauce_ai`. Ningún portal llama a `api.meta.ai` por su cuenta.

## Modo

| Variable | Valor |
|---|---|
| `CAUCE_AI_MODE` | `simulated` por defecto. `live` solo con autorización y con `CAUCE_META_API_KEY` en el entorno del servidor |
| `CAUCE_AI_DAILY_LIMIT` | Entero. Por defecto 200 operaciones no servidas desde caché |

`simulated` no abre red. La respuesta lleva `mode: simulated` y `accountVerified: false`. Una prueba simulada no cuenta como verificación de la cuenta.

## Proveedor documentado, no verificado aquí

Base documentada: `https://api.meta.ai/v1`. Autenticación documentada: `Authorization: Bearer`. El libro de cocina oficial describe chat completions, salida estructurada, herramientas, visión, razonamiento y search grounding. La visión general del proveedor documenta además SAM 3.1, transcripción y generación de imágenes.

Esta instalación no ha ejecutado ninguna de esas llamadas.

| Operación | Capacidad documentada | Esquema de salida | Estado |
|---|---|---|---|
| `image.classify` | Visión y JSON Schema en chat completions | `cauce_incident_classification` | Implementada en modo simulado |
| `document.extract` | Comprensión de archivos | `cauce_document_extraction` | Simulada y validada |
| `audio.transcribe` | `muse-voice-transcribe-1.0` | `cauce_transcript` | Simulada y validada |
| `image.segment` | `sam-3.1` | `cauce_segmentation` | Simulada. Las cajas no son medidas físicas |
| `image.generate` | `muse-image-1.0` | `cauce_generated_image` | Simulada. No produce un archivo real |
| `tools.call` | Function calling | `cauce_tool_result` | Ejecuta solo herramientas registradas |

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

El cliente en vivo, si alguna vez se autoriza, usa un tiempo de espera de 15 segundos y un solo reintento ante HTTP 429 o 503. No reintenta un 4xx. No se ha ejecutado.

## Seguridad

La clave no se lee desde Git ni se envía al navegador. Las imágenes se regraban antes de guardarse. El modo simulado escribe en las notas la marca `SIMULATED`.
