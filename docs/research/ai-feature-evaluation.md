# Evaluación de experiencias inteligentes con IA (sin chatbot)

- **Fecha de consulta:** 3 de diciembre de 2026
- **Objetivo:** Diseñar experiencias de IA transversales, útiles, verificables y administrables desde TYPO3 para los siete portales de Cauce, evitando chatbots decorativos y distinguiendo claramente entre **inferencia en servidor externo (Meta Muse)** y **capacidades nativas del navegador o lógica determinista en PHP/JS**.

---

## 1. Principio rector: IA embebida en tareas, nunca un chat genérico

Un chatbot flotante oculta la estructura del portal, incentiva preguntas fuera de alcance y aumenta el riesgo de alucinación. En Cauce, la IA opera como **asistencia contextual embebida en componentes de TYPO3**, siempre bajo el patrón:

> **Dato real (foto, PDF o registro TYPO3) → Inferencia acotada con contrato JSON → Propuesta editable visible → Confirmación humana → Persistencia verificable en TYPO3.**

---

## 2. Matriz de experiencias inteligentes: dónde corre cada capacidad

| Experiencia | Portal(es) | Inferencia externa (Meta Muse en servidor PHP) | Tecnología de navegador / servidor local | Prioridad |
|---|---|---|---|---|
| **Formulario inteligente multimodal de reporte** | `participa`, `ambiente` | **Sí (`muse-spark-1.3`):** Clasifica foto en categoría, ámbito, severidad, título y descripción sugerida + bandera `privacy_warning`. | Navegador: vista previa local (`URL.createObjectURL`), compresión/redimensionado en `<canvas>` antes de subir, geolocalización (`navigator.geolocation`) y pin arrastrable en Leaflet. | **Fase 1** |
| **Overlay visual y máscaras de segmentación** | `participa`, `ambiente` | **Sí (`sam-3.1`):** Devuelve bounding boxes y máscaras RLE/tokens del objeto detectado (bache, residuos). | Navegador: renderizado SVG/Canvas de caja o máscara (`@meta-sam/parser`) superpuesta sobre la foto, con botón «Mostrar/ocultar detección». | **Fase 2** |
| **Detección de posibles duplicados** | `participa`, `ambiente` | **Híbrida opcional:** Base determinista en SQL/PHP; opcionalmente `muse-spark-1.3` para explicar similitud semántica en casos ambiguos. | **Servidor PHP/MariaDB:** Consulta Haversine (radio 80 m, misma categoría, últimos 30 días) + muestra tarjetas de reportes cercanos para que el ciudadano confirme si es duplicado. | **Fase 1 (Determinista)** |
| **Comparación de evidencias antes/después** | `participa`, `transparencia` | **No necesaria para comparar visualmente.** (Opcional Fase 2: `muse-spark-1.3` redacta nota de verificación interna para el funcionario). | **Navegador puro:** Slider accesible (`<input type="range">` + `clip-path`) comparando `evidence_before` y `evidence_after` desde FAL. | **Fase 1 (Navegador)** |
| **Borrador asistido de comunicado institucional** | `tambopata` (backend) | **Sí (`muse-spark-1.3`):** Genera borrador de comunicado a partir del registro real del reporte + intervención resuelta (datos estructurados, sin inventar cifras). | **Backend TYPO3:** Botón en registro/módulo que prellena un borrador oculto en `EXT:news` para revisión y publicación humana. | **Fase 1** |
| **Lectura documental adaptativa de PDFs** | `transparencia` | **Sí (`muse-spark-1.3` con `file` PDF):** Extrae resumen en lenguaje ciudadano, fecha, monto y citas con número de página. Ejecutado **una vez** en backend y guardado en TYPO3. | **Navegador:** Visor de PDF nativo o enlace directo al archivo FAL junto a tarjetas de hallazgos clicables que enlazan a `#page=N`. | **Fase 2** |
| **Navegación por intención + interfaz generativa acotada** | `servicios` | **Sí (`muse-spark-1.3` + Function Calling):** Interpreta la necesidad del ciudadano («quiero abrir una bodega») y devuelve un JSON seleccionando **únicamente componentes permitidos** (`checklist_card`, `office_hours_card`, `required_docs_card`) poblados con registros reales de TYPO3. | **Frontend Fluid/TS (o React island):** Renderizador determinista que solo dibuja los tipos de componente de una lista blanca. Si la IA falla, degrada a búsqueda/filtros normales del catálogo. | **Fase 3** |
| **Reportes mediante voz** | `participa`, `servicios` | **Sí (`muse-voice-transcribe-1.0`):** Transcripción precisa en español vía `POST /v1/asr/transcribe` (HTTP multipart) desde servidor PHP. | **Navegador:** Captura de audio con `MediaRecorder` API (WebM/Opus, máx. 30 s) con indicador de grabación accesible. Evitar depender de `Web Speech API` por inconsistencia entre navegadores. | **Fase 2** |
| **Recomendaciones e itinerarios basados en CMS** | `turismo` | **Sí (`muse-spark-1.3` + `tools`):** Combina atractivos publicados en TYPO3 según tiempo disponible, clima o interés, devolviendo itinerario estructurado. | **Servidor PHP:** Filtra atractivos por etiquetas/categorías de TYPO3 como fallback sin IA. | **Fase 3** |
| **Visualización de relaciones entre contenidos** | `transparencia`, `cauce` | **No requiere IA.** | **Servidor PHP + SVG/HTML:** Línea de trazabilidad determinista: `Reporte #ID → Intervención → Indicador actualizado → Comunicado publicado`. | **Fase 1 (Determinista)** |

---

## 3. Aclaración técnica: Frontend vs. Modelos en el navegador

- **IA accesible desde el frontend (arquitectura de Cauce):** El navegador envía una solicitud HTTP autenticada con token CSRF a un endpoint de TYPO3 (`/api/cauce/...`). TYPO3 valida el archivo, aplica rate limiting, llama a `api.meta.ai/v1` con la clave secreta del servidor y devuelve solo el JSON validado al navegador.
- **Modelos ejecutados en el navegador (WebGPU / ONNX / Transformers.js):** Descargan pesos de decenas o cientos de MB al móvil del ciudadano, fallan en dispositivos modestos de gama media/baja en Puerto Maldonado y no son necesarios teniendo Meta Model API en servidor. **No usar inferencia pesada local en el navegador.**
- **Qué SÍ hacer en el navegador:** Redimensionar fotos en `<canvas>` antes de subir (reduce consumo de datos móviles y latencia), previsualizar, manejar el mapa Leaflet, renderizar overlays SVG/Canvas de cajas/máscaras y operar el comparador antes/después.

---

## 4. Diseño de componentes administrables desde TYPO3

Cada experiencia debe insertarse como **Plugin Extbase o Content Element / Content Block** configurable por un editor en cualquier página del árbol correspondiente, sin tocar código:

1. **`cauce_report_wizard` (Plugin en `participa` y `ambiente`):**
   - FlexForm / configuración editable: ámbito por defecto (`participacion` o `ambiente`), centro del mapa (`lat, lng, zoom`), activar/desactivar asistencia IA, texto de aviso de prototipo.
2. **`cauce_report_map` (Plugin en `participa`, `ambiente`, `transparencia`):**
   - Configuración editable: filtrar por ámbito, mostrar filtros de categoría/estado, incluir contador de resumen.
3. **`cauce_traceability_strip` (Elemento/Plugin en `transparencia` y `tambopata`):**
   - Muestra el hilo verificable completo de un caso (Reporte → Intervención → Evidencia antes/después → Impacto en indicador → Comunicado), calculado desde base de datos.
4. **`cauce_document_brief` (Elemento/Content Block en `transparencia`):**
   - Vincula un PDF de FAL con su resumen ciudadano y citas por página revisadas por un editor (y botón backend «Analizar PDF con Muse»).
5. **`cauce_intent_bar` (Plugin P1/P2 en `servicios` y `turismo`):**
   - Barra de intención («¿Qué trámite o lugar necesitas hoy?») que renderiza tarjetas estructuradas exclusivamente desde registros publicados de TYPO3.

---

## 5. Propuesta diferenciada por portal (evitando IA decorativa)

- **`cauce` (Plataforma):** Sin IA invasiva. Mapa territorial de Madre de Dios (Tambopata activo; Manu y Tahuamanu como expansión), explicación clara de la arquitectura y acceso directo a los portales.
- **`tambopata` (Institucional):** IA solo en **backend** (asistente de borrador de comunicados a partir de intervenciones reales + sugerencia de resumen en lenguaje claro). En el frontend, el ciudadano ve noticias, comunicados e indicadores 100% revisados y calculados.
- **`participa` (Participación — protagonista):** IA multimodal en el flujo de captura (foto → propuesta editable → confirmación → detección determinista de duplicados → mapa y seguimiento con antes/después).
- **`transparencia` (Transparencia):** Indicadores **100% deterministas en PHP** + (en P1) lectura asistida de PDFs con citas verificables por página y trazabilidad hacia intervenciones.
- **`servicios` (Servicios — P1/P2):** Catálogo estructurado en TYPO3 + navegación por intención con interfaz generativa acotada a componentes permitidos (nunca inventando requisitos legales).
- **`turismo` (Turismo — P2):** Catálogo editorial de atractivos de Tambopata + generador de itinerarios basado estrictamente en registros del CMS.
- **`ambiente` (Medio ambiente):** Reutiliza exactamente el mismo modelo de reportes que `participa` filtrado por `scope = ambiente` (residuos, inundaciones, afectación de áreas verdes), más publicaciones y mapa ambiental.

---

## 6. Fuentes consultadas (3 de diciembre de 2026)

- Meta Model API (Structured Outputs, Tool Use, SAM 3.1, PDF Understanding, Muse Voice Transcribe): https://dev.meta.ai/docs/overview
- Requisitos y flujo principal de Cauce: `docs/02-requirements.md`, `docs/03-architecture.md`
- Principios de accesibilidad web (WCAG 2.1 AA) para formularios y controles interactivos.
