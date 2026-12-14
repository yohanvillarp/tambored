# Contrato de inteligencia artificial

Paquete: `cauce_ai`. Ningún portal llama a `api.meta.ai` por su cuenta.

## Modo

| Variable | Valor |
|---|---|
| `CAUCE_AI_MODE` | `disabled` por defecto. `live` llama al proveedor si `CAUCE_META_API_KEY` está configurada |
| `CAUCE_AI_DAILY_LIMIT` | Entero. Por defecto 200 operaciones no servidas desde caché |

`simulated` queda restringido a desarrollo. En Production se deshabilita. Cuando falta la clave o falla la operación en modo live, la API devuelve `fallback: true` y la interfaz conserva el flujo manual.

La clave vive en `.env`, en la raíz del repositorio. Ese archivo está cubierto por `.gitignore` (`.env` y `.env.*`, con la excepción `!.env.example`). El ejemplo versionado es `.env.example` y no lleva secreto. PHP lee `.env` al construir el modo y no pisa una variable que el proceso ya tenga. La clave permanece en el servidor. Con `CAUCE_AI_MODE=live` y la clave presente, `image.classify`, `document.extract` y `communique.draft` usan `https://api.meta.ai/v1/chat/completions`. `image.segment` usa `https://api.meta.ai/v1/responses`. La voz usa `/v1/asr/transcribe` y las herramientas usan `/v1/chat/completions`.

## Contratos del proveedor y verificación

Base documentada: `https://api.meta.ai/v1`. Autenticación documentada: `Authorization: Bearer`. El libro de cocina oficial describe chat completions, salida estructurada, herramientas, visión, razonamiento y search grounding. La visión general del proveedor documenta además SAM 3.1, transcripción y generación de imágenes.

Una foto real, el 3 de diciembre de 2026, recibió HTTP 200 y `content` vacío: con `max_tokens` en 700 el razonamiento interno agotó el presupuesto (`finish_reason: length`). Una prueba sintética, con el mismo esquema y una imagen mínima, devolvió el JSON en `choices[0].message.content`. El tope de clasificación quedó en 4000 y el tiempo de espera en 30 segundos.

| Operación | Capacidad documentada | Esquema de salida | Estado |
|---|---|---|---|
| `image.classify` | Visión y JSON Schema en chat completions | `cauce_incident_classification` | En vivo con modo `live` y clave. Conserva la vía manual en caso de fallo. |
| `document.extract` | PDF inline en Chat Completions | `cauce_document_extraction` | En vivo desde CLI con revisión antes de publicar |
| `audio.transcribe` | `muse-voice-transcribe-1.0` | `cauce_transcript` | En vivo para WAV PCM convertido en el servidor |
| `image.segment` | `sam-3.1` | `cauce_segmentation` | Implementada en vivo con modo `live` y clave. Con respuestas validadas en DDEV |
| `tools.call` | Function calling | `cauce_tool_result` | Ejecuta solo herramientas registradas |
| `communique.draft` | Texto a partir de una ficha cerrada | `cauce_communique` | En vivo solo con modo `live` y clave. El borrador se atribuye a Cauce. El código y las cifras los añade el servidor |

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
    "evidence_issue"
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
    "evidence_issue": {"type": "string", "enum": ["none", "illustration", "unrelated", "unclear"]}
  }
}
```

El texto de la ciudadanía viaja en el mensaje de usuario. Cuando hay evidencia pertinente, el modelo propone un título corto y una descripción de una frase. Con una imagen descartada, esos campos deben quedar vacíos y se devuelve un código `evidence_issue`. Participación traduce ese código a un mensaje breve. Una respuesta que incumple el esquema produce `fallback: true`.

## Segmentación de imágenes

`POST /cauce/api/reports/segment` recibe `{imageBase64, prompt}`. Participación usa un concepto visual según la categoría seleccionada, como `pothole` para «Bache». El comentario breve queda en el flujo del reporte. Las categorías generales requieren seleccionar una categoría con un objeto visible antes de segmentar desde la interfaz. El servidor regraba la imagen como JPEG y lee los eventos SSE hasta `response.completed`, incluido el texto final cuando está presente. Una respuesta completada sin coincidencias devuelve `boxes: []`. Una respuesta incompleta o una caja inválida produce `fallback: true`. [Solicitud de SAM](https://dev.meta.ai/docs/sam/segmenting) · [Formato de salida](https://dev.meta.ai/docs/sam/reading-segmentation)

El esquema `cauce_segmentation` exige `{prompt, boxes: [{x, y, width, height}], physical_measurement: false}`. Las coordenadas se normalizan al intervalo `[0, 1]` respecto a la imagen. Las máscaras del proveedor se descartan. La caché usa la operación, el hash de la imagen regrabada y el prompt. Una salida en vivo validada, incluida su reutilización desde caché, lleva `mode: live` y `accountVerified: true`. Participación solicita SAM cuando la persona abre la capa de segmentación o pide repetirla. La clasificación por sí sola no inicia esa segunda solicitud.

## Transcripción de voz

`POST /cauce/api/audio/transcribe` admite audio de MediaRecorder en WebM, Ogg y MP4/M4A, además de WAV. Valida el tipo declarado y el detectado, limita la entrada decodificada a 2 MB y la duración a 30 segundos. FFmpeg produce WAV PCM de 16 bits, mono y 24 kHz. El cliente envía partes multipart `request` (JSON) y `audio` (WAV) a Meta. La respuesta `cauce_transcript` tiene `transcript` y `language`. En vivo se usa `und` porque el resultado HTTP documentado no devuelve un idioma detectado. Se indica español al proveedor como preferencia. [Muse Voice Transcribe](https://dev.meta.ai/docs/speech-to-text#transcribe-a-file)

## Extracción y publicación de PDF

`ddev exec php vendor/bin/typo3 cauce:documents:extract <identifier>` es una operación CLI autorizada que lee el PDF de FAL, verifica su texto por página con Poppler y envía el PDF inline mediante un bloque `file` a `muse-spark-1.3`. Acepta hasta 12 MB y 50 páginas con texto extraíble. Las páginas se numeran según su posición física desde 1. Cada cita debe aparecer en su página tras normalizar espacios. Los PDF solo escaneados quedan fuera de este flujo. [PDF inline en Meta](https://dev.meta.ai/docs/file-handling)

La CLI entrega un `operationUid` y una propuesta para revisión. El comando con `--accept=<operationUid>` usa exclusivamente el resultado guardado para el PDF actual, vuelve a comprobar las citas y publica mediante DataHandler. El resumen de extracción se compone de citas verificadas. El título y el resumen editorial conservan su fuente en TYPO3. El indicador `simulated` describe los datos del documento y conserva su valor al publicar una extracción. La extracción deja de mostrarse si cambia el PDF en FAL. La semilla de documentos de referencia verifica citas localmente con Poppler y no usa el proveedor.

## Herramientas y guías de trámites

`POST /cauce/api/procedures/guide` envía al modelo la consulta y hasta 100 fichas visibles reducidas a identificador, título y palabras clave. El cliente usa `tool_choice: auto` y acepta una sola llamada a `select_procedure` con un identificador del conjunto ofrecido. El registro de herramientas solo ejecuta la consulta de lectura. El servidor arma la guía con los bloques de la ficha vigente, incluidas sus tasas o requisitos editoriales si los hay. El modelo no redacta esos datos ni selecciona URLs. La operación interna `list_categories` conserva su consulta de categorías. [Tool calling](https://dev.meta.ai/docs/tool-calling)

Los contratos HTTP están en [reports.md](reports.md). En DDEV hay resultados en vivo para transcripción, extracción y orientación de trámites. [Configuración y alcance de las comprobaciones](../09-deployment.md)

## Límites y trazabilidad

Las operaciones que llegan al servicio de IA se guardan en `tx_cauceai_operation` con la operación, el modelo, el modo, el estado, el hash de la entrada, el JSON validado o el error, y el registro relacionado cuando existe. El mismo hash de imagen, en una operación ya validada, se reutiliza sin contar otra vez contra el límite.

El límite diario, un error de validación o un fallo del transporte devuelven el modo degradado: `fallback: true` y `proposal: null`. El alta manual del reporte sigue disponible.

El cliente en vivo usa un tiempo de espera de 30 segundos por solicitud. Solo reintenta una vez ante HTTP 429 o 503.

## Seguridad

La clave permanece en el servidor. Las imágenes se regraban antes de guardarse. La interfaz identifica el modo simulado a partir de `mode` y `accountVerified`.

## Asistencia editorial con OpenAI

La asistencia está separada de las operaciones públicas de Meta. El control nativo de FormEngine llama por POST a la ruta AJAX de backend `ajax_cauce_editorial_propose`. La sesión de TYPO3, el token CSRF por registro y campo y los permisos de workspace limitan su uso. Las operaciones editoriales envían solo el texto confirmado y devuelven `{ mode, proposal, observations }`. Aplicar una propuesta en el diálogo afecta al campo del formulario. La publicación conserva el flujo editorial.

`CAUCE_EDITORIAL_AI_MODE` admite `disabled`, `test` y `live`. El modo de prueba opera sin red y se identifica en la interfaz. En vivo requiere `CAUCE_OPENAI_API_KEY` y `CAUCE_OPENAI_MODEL`. El cliente utiliza `POST https://api.openai.com/v1/responses`, esquema estricto `cauce_editorial_proposal`, `store=false` y espera de 30 segundos. Los rechazos, resultados incompletos y errores mantienen disponible el campo manual. `CAUCE_OPENAI_DAILY_REQUESTS` configura el límite global diario de solicitudes, con límites adicionales por usuario y operación. La bitácora editorial registra consumo y resultado sin guardar texto editorial. [Operación y preparación local](../14-culminacion-funcional.md)

## Selección de recursos publicados con Meta

`resources.select` usa Muse Spark y devuelve identificadores de candidatos aportados por el servidor. Opera sobre un conjunto acotado de fichas o extractos de documentos. El servidor valida los identificadores y entrega el resultado desde los datos publicados. El cliente conserva búsqueda directa cuando la asistencia está desactivada o falla. `CAUCE_PUBLIC_ASSIST_MODE` controla esta función sin cambiar la configuración de clasificación, voz, SAM, trámites ni borradores de comunicados. [API de consulta](reports.md#consulta-pública-compartida)

Una coincidencia clara de título se resuelve directamente. Las demás consultas asistidas pasan a Muse Spark con hasta 28 candidatos publicados, reservando espacio para distintos tipos de registro. La selección se rechaza íntegramente si incluye un identificador ajeno al conjunto. Una selección válida vacía indica que los candidatos carecen de respaldo suficiente para la consulta. El selector solicita razonamiento mínimo con un tope de 4.000 tokens de salida, incluido el razonamiento. La versión del selector y la lista de candidatos forman parte de la clave de caché con HMAC. La bitácora `cauce_search` registra decisión, motivo, identificadores públicos y puntuaciones. `php vendor/bin/typo3 cauce:search:status` muestra configuración efectiva, cuota y operaciones recientes sin contactar al proveedor.
