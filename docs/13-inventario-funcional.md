# Inventario funcional y editorial de Cauce

**Corte local del 12 de diciembre de 2026 · DDEV · TYPO3 14.3.12**

Se identificaron **22 páginas públicas, siete portadas y quince interiores**. Todas respondieron por HTTPS y entregaron contenido o una interfaz identificable. El árbol también contiene la carpeta interna «Registros Cauce» (250) y el árbol histórico Camino (1), que quedan fuera de los siete sitios. Las publicaciones y actividades de Tambopata se consultan en la portada como registros, sin páginas individuales.

La revisión contrastó el árbol y los registros LIVE con el HTML servido, las respuestas GET y el código de las interacciones. Se verificaron descargas y resultados de API; los controles que requieren iniciar sesión, ejecutar JavaScript en navegador, enviar datos o llamar a Meta se describen según su implementación y la evidencia disponible. El Chromium local no arrancó por una biblioteca ausente y el análisis del backend se limitó a la pantalla de ingreso, los permisos persistidos y el código. No se probaron credenciales ni se ejecutaron acciones de escritura. Las cifras de este informe son un corte de la base local. El proyecto conserva su identidad de empresa ficticia e independiente; los registros de referencia requieren identificación junto al dato.

## Evidencia funcional compartida

Las rutas de la tabla usan el prefijo `/cauce/api`. Los datos los sirve `cauce_reports`; `cauce_ai` se ejecuta solo donde se indica expresamente.

| Consulta comprobada | Resultado en DDEV |
|---|---|
| `GET /reports/public` y `?scope=ambiente` | 7 casos públicos, 3 urbanos y 4 ambientales. En Ambiente hay 2 publicados, 1 en intervención y 1 resuelto. Los cuatro ambientales son referencias y no tienen fotos en este corte. |
| `GET /reports/{código}` y `/reports/{código}/evidence/{rol}` | Los 7 casos devolvieron historial. En 5 hay una intervención vinculada, dos de ellas ambientales. Se descargaron 2 evidencias JPEG de casos urbanos, ambas de tipo «antes». La consulta solo devuelve estados públicos. |
| `GET /communiques` | 3 comunicados publicados de referencia, con código, título, resumen, cuerpo, estado del caso y fecha de actualización. |
| `GET /indicators` | 7 públicos en total y 11 pendientes de moderación. Los 2 publicados, 1 en intervención y 4 resueltos suman 7. `countsByScope.ambiente` y `ambiente.total` coinciden en 4. Las métricas salen de los registros. |
| `GET /documents` y `/documents/{identificador}/file` | 3 documentos de referencia (plan vial, residuos y drenajes, ejecución presupuestal). Los tres archivos devolvieron HTTP 200, `application/pdf` y una cabecera PDF válida. Incluyen 11 hallazgos; su cita se encontró en la página indicada en los 11 casos. |
| `GET /procedures` | 9 fichas vigentes, siete de trámites u orientación institucional y dos sobre residuos y vía pública. El contrato entrega pasos o requisitos y canal oficial según la ficha. |
| `GET /attractions` | 9 fichas con detalle y fuente oficial. Seis tienen coordenadas para marcadores. |

En las fichas siguientes, el conteo de bloques corresponde a `tt_content` LIVE. Un valor de cero puede corresponder a una página funcional alimentada por registros de dominio. Los enlaces internos del contenido principal incluidos en la comprobación resolvieron. La vigencia de todos los destinos externos queda fuera de esta verificación local. Las referencias institucionales y licencias de las imágenes se conservan en el [inventario técnico y de fuentes](11-editorial-inventory.md). Los payloads y convenciones están en el [contrato de reportes](contracts/reports.md).

## 1. Cauce

### Portada · UID 200 · [Abrir](https://cauce.ddev.site/) · Funcional, pero mejorable

- **Propósito y público.** Explica a visitantes, organizaciones y vecinos quién es Cauce y permite acceder a los seis portales especializados.
- **Publicado.** Hero documental, presentación de la empresa, capítulos de actualidad local, líneas de actuación, territorio e identidad, directorio de portales y principios sobre datos e IA.
- **Acciones e integración.** Navegación por capítulos y enlaces a portales y páginas corporativas. El HTML incluye controles de navegación por desplazamiento. La portada carece de una consulta de recursos por API o experiencia de IA para el visitante.
- **Edición y mejora.** Cuatro bloques CMS con medios y elementos relacionados, más composición de portada en Fluid. Los capítulos y el directorio coinciden en algunos destinos. Dar a cada acceso una tarea concreta y usar el directorio como referencia única para una futura búsqueda por intención.

### Nosotros · UID 201 · [Abrir](https://cauce.ddev.site/la-plataforma) · Funcional, pero mejorable

- **Propósito y público.** Presenta misión, visión, valores y áreas de trabajo a personas y organizaciones interesadas en la empresa.
- **Publicado y utilizable.** Tres bloques con fotografía, principios y cuatro áreas operativas. Hay lectura y navegación institucional mediante enlaces; carece de API e IA propias.
- **Edición y mejora.** Textos, elementos y medios editables en TYPO3. Parte de las formulaciones repite ideas de la portada. Conviene enlazar cada área a un recurso que muestre su trabajo, sin presentar actividades ni resultados sin respaldo.

### Territorios · UID 202 · [Abrir](https://cauce.ddev.site/territorios) · Funcional, pero mejorable

- **Propósito y público.** Aclara la cobertura a residentes y aliados que quieren saber dónde pueden utilizar los servicios.
- **Publicado y utilizable.** Mapa y fichas de Tambopata, Manu y Tahuamanu, con Tambopata como cobertura inicial y una sección de expansión gradual. El enlace a Tambopata es la acción operativa. El mapa se conecta a la cartografía del frontend, sin API propia de cobertura ni IA.
- **Edición y mejora.** Dos bloques CMS, fichas y medios relacionados. Conservar la página mientras explique el alcance territorial; indicar por provincia qué consultas se pueden realizar hoy y mantener la expansión como información prospectiva.

### Aviso legal · UID 203 · [Abrir](https://cauce.ddev.site/aviso-legal) · Completa y funcional

- **Propósito y público.** Informa a cualquier visitante sobre la naturaleza ficticia de Cauce, su independencia y el alcance informativo de sus portales.
- **Publicado y utilizable.** Dos bloques explican la identidad corporativa y los registros de referencia. La URL anterior `/alcance-academico` redirige con HTTP 301. La página es informativa y no usa API ni IA.
- **Edición y mejora.** Texto y enlaces en TYPO3. Conservar la aclaración en un lugar reconocible y aplicar la etiqueta de referencia en los propios listados y fichas.

### Líneas de actuación · UID 300 · [Abrir](https://cauce.ddev.site/lineas-de-actuacion) · Funcional, pero mejorable

- **Propósito y público.** Relaciona seis ámbitos de trabajo con los recursos disponibles para vecinos y posibles colaboradores.
- **Publicado y utilizable.** Bloques sobre los seis ejes y ayuda tecnológica, con enlaces de consulta a partes del ecosistema. Describe capacidades de IA, sin ejecutar ninguna.
- **Edición y mejora.** Dos bloques CMS. El texto visible «Orientación de trámites y postales territoriales» ofrece una capacidad retirada. Corregir ese registro y distinguir servicios disponibles de trabajo futuro. Revisar los permisos de la página 300, cuya ACL difiere del resto del árbol de Cauce.

## 2. Tambopata

### Portada · UID 9 · [Abrir](https://tambopata.cauce.ddev.site/) · Funcional, pero mejorable

- **Propósito y público.** Punto de consulta de actualidad, agenda y seguimiento territorial para vecinos de Tambopata.
- **Publicado.** Comunicados, publicaciones editoriales, áreas de trabajo, últimos casos, agenda y una banda editorial. Hay tres publicaciones y tres actividades, una con fecha anterior al corte. Dos publicaciones tienen imagen registrada. La agenda ordena por fecha de inicio sin separar automáticamente pasado y futuro.
- **Acciones e integración.** Leer detalles en la misma página, filtrar comunicados y publicaciones, consultar casos y pasar a Participación, Transparencia o páginas territoriales. Consume `/communiques`, `/reports/public` y datos de indicadores; la redacción asistida de comunicados pertenece al backend.
- **Edición y mejora.** Un bloque CMS, encabezado desde Site Settings, publicaciones y agenda mediante registros versionables con categoría, firma, fecha, resumen, detalle y FAL. Los comunicados y casos tienen registro funcional propio. Separar próximas actividades del archivo y enlazar al detalle del caso cuando se comunica un avance. Añadir enlace directo a una publicación solo si se necesita compartirla o citarla de forma estable.

### Gestión ambiental · UID 10 · [Abrir](https://tambopata.cauce.ddev.site/gestion-ambiental) · Funcional, pero mejorable

- **Propósito y público.** Ayuda a vecinos a reconocer y registrar problemas de residuos, espacios públicos y drenaje.
- **Publicado y utilizable.** Dos bloques con fotografía del río, orientación por tipo de incidencia y enlaces para registrar un caso, consultar el mapa o leer el plan provincial. Remite a Ambiente y Participación. No tiene mapa, API ni IA propia.
- **Edición y mejora.** Se editan texto, foto, enlaces y fichas en TYPO3; las fuentes OEFA y SIGRID son externas. Dar un acceso directo al filtro pertinente en Ambiente si puede mantenerse con el contrato existente. Conservar un solo listado ambiental en su portal de destino.

### Desarrollo social · UID 11 · [Abrir](https://tambopata.cauce.ddev.site/desarrollo-social) · Funcional, pero mejorable

- **Propósito y público.** Orienta a familias, cuidadores, personas mayores y personas con discapacidad hacia entidades responsables.
- **Publicado y utilizable.** Tres bloques, fotografía de la plaza, entradas por público, accesibilidad y participación vecinal. Enlaza a Servicios, Participación y fuentes oficiales como la Municipalidad, MIDIS y sus programas. Sin formulario de solicitud, API o IA propia.
- **Edición y mejora.** Grupos, textos, enlaces y FAL administrables desde TYPO3. Cuando la fuente oficial lo permita, especificar el canal adecuado por caso mediante enlaces directos. Evitar reproducir los requisitos que mantiene el catálogo de Servicios.

### Seguridad ciudadana · UID 12 · [Abrir](https://tambopata.cauce.ddev.site/seguridad-ciudadana) · Completa y funcional

- **Propósito y público.** Permite distinguir una emergencia de un problema del entorno urbano y saber a quién acudir.
- **Publicado y utilizable.** Dos bloques con accesos telefónicos a Policía, Bomberos y SAMU, prevención en lluvias, plan provincial y orientación sobre reportes. Enlaza a Participación y a instituciones oficiales. No hay atención propia, API ni IA en la página.
- **Edición y mejora.** Textos, enlaces y teléfonos se administran en TYPO3. El bloque vacío histórico UID 52 consta como eliminado. Revisar la vigencia de los canales durante el mantenimiento editorial y enlazar el documento provincial concreto cuando se disponga de una URL estable.

## 3. Participación

### Portada · UID 210 · [Abrir](https://participa.cauce.ddev.site/) · Funcionalidad incompleta

- **Propósito y público.** Vecinos que quieren reportar una incidencia con evidencia o consultar su evolución.
- **Publicado.** Resumen de casos, estudio en tres pasos, guía de evidencia, consulta CAU, mapa y lista, historia visual del proceso y comparador antes/después.
- **Acciones e integración.** El estudio permite seleccionar categoría, subir una fotografía, revisar propuesta, grabar voz, ubicar el punto y enviar. La interfaz enlaza a `POST /reports/analyze`, `/reports/segment`, `/audio/transcribe` y `/reports`. La ubicación usa Leaflet, teselas de OpenStreetMap y búsqueda Nominatim. Mapa, cifras, seguimiento y evidencias usan las API GET compartidas con Ambiente y Transparencia. El envío y el geocodificador no se accionaron en este corte.
- **Edición y mejora.** Un bloque CMS y cabecera de sitio. Texto del asistente y controles en el frontend; casos, estados y evidencia en el dominio. El seguimiento solo muestra un caso tras hacerse público, de modo que el registro recién recibido y el código incorrecto no se pueden distinguir mediante la consulta. Las dos fotos públicas verificadas tampoco acreditan una comparación funcional con un par completo antes/después. Priorizar seguimiento privado con autorización y mejores estados de la capa de IA.

### Cómo participar · UID 211 · [Abrir](https://participa.cauce.ddev.site/como-participar) · Funcional, pero mejorable

- **Propósito y público.** Ayuda a quien reporta por primera vez a preparar una fotografía útil y conservar el código.
- **Publicado y utilizable.** Un bloque con cuatro instrucciones, fotografía real, revisión humana, ubicación y código. Enlaza al estudio y es útil como documento de consulta; no consume API ni ejecuta IA.
- **Edición y mejora.** Instrucciones y enlaces en TYPO3. El orden visual/HTML confirmado es 4 a 1. Reordenar 1 a 4 y explicar desde cuándo el código permite una consulta pública.

### Mapa de reportes · UID 212 · [Abrir](https://participa.cauce.ddev.site/mapa) · Funcional, pero mejorable

- **Propósito y público.** Permite explorar incidencias públicas a vecinos, colectivos y organizaciones.
- **Publicado y utilizable.** Mapa y listado separados del formulario, con filtros por ámbito, categoría, estado y búsqueda. HTML y datos confirmados. Utiliza `/reports/public`, detalle y evidencias, y cartografía externa. No usa IA.
- **Edición y mejora.** Sin bloques LIVE; el título y el árbol están en CMS, los casos se administran en su flujo de dominio y los controles vienen del código. Mantener esta ruta enfocada en consulta y enlace directo, con la lista como alternativa al mapa.

## 4. Transparencia

### Portada · UID 220 · [Abrir](https://transparencia.cauce.ddev.site/) · Funcional, pero mejorable

- **Propósito y público.** Da a vecinos, organizaciones y periodistas acceso a cifras, trazabilidad y documentos de referencia.
- **Publicado y utilizable.** Distribuciones por estado y ámbito, consulta por código, trazabilidad, sala de lectura y mapa público. Consume `/indicators`, `/reports/*` y `/documents`. No invoca modelos desde la portada.
- **Edición y mejora.** Banda editorial y cabecera administrables; indicadores calculados, casos moderados y PDF administrados por separado. La frase editorial «casos reales» induce a interpretar el conjunto como actividad territorial acreditada aunque incluye casos de referencia. Conservar la entrada general y enviar a las dos herramientas específicas sin repetirlas completas.

### Indicadores · UID 221 · [Abrir](https://transparencia.cauce.ddev.site/indicadores) · Redundante

- **Propósito y público.** Su destino natural es que una persona consulte métricas, su alcance y cómo se cuentan.
- **Publicado y utilizable.** Repite cifras, rastreador, trazabilidad, sala documental y mapa de la portada con los mismos endpoints. Los totales comprobados son coherentes. Sin IA.
- **Edición y mejora.** Sin bloques LIVE; el cálculo proviene de los registros públicos y la estructura del parcial compartido. Mantener la ruta como ficha de indicadores con definiciones, alcance temporal y lectura por ámbito. Dar a Documentos y al mapa enlaces útiles, sin duplicar sus interfaces.

### Documentos · UID 222 · [Abrir](https://transparencia.cauce.ddev.site/documentos) · Funcional, pero mejorable

- **Propósito y público.** Consultar, comparar y descargar documentos territoriales y comprobar qué página sustenta una afirmación.
- **Publicado y utilizable.** Sala con buscador, lectura individual, comparación lado a lado, hallazgos y descarga. Se observaron los controles y se verificó la API y los tres PDF. La comparación se implementa en TypeScript con datos guardados y no envía preguntas a un modelo.
- **Edición y mejora.** Sin bloques LIVE. Documentos, adjuntos y hallazgos dependen de registros de dominio y FAL. La extracción asistida tiene flujo CLI accesible a personal autorizado. Los tres PDF de referencia siguen marcados como simulados. Incorporar documentos oficiales reutilizables y publicar fecha, entidad y procedencia junto al archivo, con el aviso correspondiente en cada ficha.

## 5. Servicios

### Portada · UID 230 · [Abrir](https://servicios.cauce.ddev.site/) · Funcional, pero mejorable

- **Propósito y público.** Orienta a personas que necesitan iniciar un trámite o identificar a la entidad competente.
- **Publicado y utilizable.** Buscador de orientación y guías por tema. La consulta llama a `POST /procedures/guide`; el catálogo manual, verificado en GET, usa `/procedures`. La guía devuelve pasos, lista y canal oficial de una ficha disponible. Ante falta de resultado queda el catálogo. La solicitud de orientación cuenta con evidencia histórica en vivo.
- **Edición y mejora.** Un bloque CMS y configuración de portada. Requisitos, pasos y canales dependen del catálogo de dominio. Cuidar la fecha de vigencia y diferenciar los trámites formales de los reportes de vía pública y residuos; confirmar en cada ficha qué datos requieren verificación en el canal oficial.

### Catálogo · UID 231 · [Abrir](https://servicios.cauce.ddev.site/catalogo) · Funcional, pero mejorable

- **Propósito y público.** Permite explorar las fichas sin redactar una consulta y encontrar el canal oficial.
- **Publicado y utilizable.** Fichas por tema, desplegables y enlaces. Las nueve cubren licencias de funcionamiento y edificación, acceso a información, mesa de partes, actas, tributos, orientación social, residuos y vía pública. Usa `/procedures`, sin asistente propio en la página.
- **Edición y mejora.** Sin bloques LIVE, datos y contenidos en registros de procedimientos. Aporta acceso manual directo. Incorporar filtros estructurados por entidad y tipo solo si mejoran la búsqueda. El principal problema editorial está en el acceso al registro y la edición de sus bloques como JSON.

## 6. Turismo

### Portada · UID 240 · [Abrir](https://turismo.cauce.ddev.site/) · Redundante

- **Propósito y público.** Da entrada al portal a visitantes que preparan una visita a Tambopata.
- **Publicado y utilizable.** Hero con fotografía, catálogo completo y planificador, los dos últimos iguales a Atractivos. Usa `/attractions` y cartografía OpenStreetMap. El planificador aplica reglas de orden y cantidad; el portal carece de IA pública activa.
- **Edición y mejora.** Hero y foto editables, catálogo en dominio y reglas de planificación en TypeScript. Conservar el hero y una entrada breve a la exploración; concentrar el catálogo y el planificador en Atractivos o enlazar ambos destinos como apartados de una sola experiencia.

### Atractivos · UID 241 · [Abrir](https://turismo.cauce.ddev.site/atractivos) · Funcional, pero mejorable

- **Propósito y público.** Permite conocer lugares, comparar el tipo de visita y preparar una selección inicial.
- **Publicado y utilizable.** Nueve fichas: Sandoval, Reserva Nacional Tambopata, Malecón Grau y confluencia de ríos, Obelisco, Mercado Modelo, Cocococha, Sachavacayoc, Condenado y Chuncho. La interfaz filtra, amplía información y muestra puntos cuando hay coordenadas. Duración e interés cambian la sugerencia de paradas. Se comprobó que las nueve fichas tienen fuente y detalles.
- **Edición y mejora.** Sin bloques LIVE; título, categoría, texto, ubicación, revisión y fuente viven en el registro turístico. La ficha no permite administrar una foto propia desde el modelo actual. La línea de puntos del mapa no valida tiempos de traslado, accesibilidad, reservas o compatibilidad entre visitas. Etiquetar el resultado como selección orientativa y estructurar primero lo necesario para validar recorridos.

## 7. Ambiente

### Portada · UID 13 · [Abrir](https://ambiente.cauce.ddev.site/) · Funcional, pero mejorable

- **Propósito y público.** Vecinos y colectivos pueden consultar alertas ambientales y pasar al reporte o a recursos de conservación.
- **Publicado y utilizable.** Cabecera, cuatro métricas ambientales, mapa filtrable, lista y banda editorial. Consume indicadores y reportes públicos compartidos y enlaza al estudio de Participación. Hay cuatro casos de referencia y trazabilidad en dos intervenciones ambientales. La portada no realiza inferencia por sí misma.
- **Edición y mejora.** Un bloque CMS, navegación y configuración del sitio, más registros de reportes. Identificar la muestra junto a cifras y mapa. Mantener el estudio compartido y facilitar que el acceso desde Ambiente conserve el ámbito ambiental.

### Publicaciones · UID 14 · [Abrir](https://ambiente.cauce.ddev.site/publicaciones) · Funcional, pero mejorable

- **Propósito y público.** Ayuda a vecinos, docentes y organizaciones a encontrar material ambiental de procedencia identificable.
- **Publicado y utilizable.** Cinco entradas con entidad, fecha o referencia disponible, categoría y enlace original. Incluye Plan Maestro de la Reserva, monitoreo de cuencas, plan de inundaciones, supervisión de residuos y ficha de la Reserva. El acceso a descargas depende de cada entidad. La lista no tiene buscador, API documental propia ni IA.
- **Edición y mejora.** Una banda con fichas IRRE del CMS. La curaduría y los enlaces pueden cambiarse sin código. Conservarla como biblioteca de referencia. Si crece o necesita consultas con citas, reutilizar el registro documental de Transparencia con metadatos y vistas por tema.

### Programas ambientales · UID 15 · [Abrir](https://ambiente.cauce.ddev.site/programas-ambientales) · Funcional, pero mejorable

- **Propósito y público.** Orienta a vecinos y organizaciones hacia opciones concretas de cuidado del territorio y lecturas relacionadas.
- **Publicado y utilizable.** Cuidado del territorio, entornos limpios, ríos y quebradas, espacios verdes y patrimonio amazónico. Hay enlaces a reportes, lecturas y Turismo según la línea. Se distinguen acciones disponibles y propuestas. No ofrece inscripción, evidencia de programas ejecutados, API o IA propia.
- **Edición y mejora.** Un bloque CMS con líneas y enlaces editables. Mantenerlo como guía de actuaciones y señalar responsable, canal y actividad cuando exista un programa con calendario verificable. Una aplicación nueva carece de justificación con los datos actuales.

## IA · Implementación y uso comprobable

El cliente servidor de `cauce_ai` integra Meta Model API en modo estándar, con contratos de salida, registros por operación, reutilización por hash cuando corresponde, límite diario, espera de 30 segundos y un reintento en 429 o 503. Las llamadas en vivo requieren modo habilitado y configuración válida. El registro histórico permite comprobar respuestas validadas sin abrir archivos de entorno ni hacer una consulta nueva. La validez actual de la cuenta quedó sin comprobar. La clasificación de una incidencia, la elección de un trámite y una cita textual son operaciones diferentes y requieren controles distintos. [Contrato de IA](contracts/ai.md)

| Dónde y necesidad | Modelo, servicio y entrada | Resultado, origen y control humano | Evidencia y degradación |
|---|---|---|---|
| Participación · Portada. Ayudar a detectar una incidencia y su pertinencia | Meta `muse-spark-1.3`, `image.classify`, `POST /reports/analyze`. Foto y contexto del formulario. | Propuesta estructurada de pertinencia, categoría y datos descriptivos a partir de la imagen, con reglas de privacidad. La persona revisa y ajusta. La moderación decide la publicación. | **Real histórico**. 17 validaciones en vivo, 2 degradaciones y 4 validaciones simuladas. El flujo ofrece alta manual si falla la asistencia, sujeto a los controles de admisión. |
| Participación · Portada. Señalar el área visible en la foto | Meta `sam-3.1`, `image.segment`, `POST /reports/segment`. Imagen y concepto visual de la categoría o frase corta editada por la persona, por ejemplo `pothole`. | Devuelve cajas normalizadas y sin medida física. La persona decide si usa la vista. El comentario libre del reporte pertenece a otra etapa. | **Real histórico, utilidad irregular**. 10 validaciones en vivo, 8 sin cajas y 2 con cajas. Hay 9 validaciones simuladas. Una respuesta vacía es válida y puede venir de caché. Un error permite continuar el reporte. [Segmentación en Meta](https://dev.meta.ai/docs/sam/segmenting) |
| Participación · Portada. Dictar en vez de teclear | Meta `muse-voice-transcribe-1.0`, `audio.transcribe`, `POST /audio/transcribe`. Audio de MediaRecorder con MIME, convertido en el servidor. | Transcript editable y campo de idioma. El usuario revisa el texto incorporado. El origen es la grabación. | **Implementación disponible, uso en vivo por verificar**. Una respuesta simulada validada, sin transcripción en vivo registrada en esta base. El texto manual permanece disponible. [Contrato de voz de Meta](https://dev.meta.ai/docs/speech-to-text) |
| Transparencia · Documentos. Extraer hallazgos con respaldo textual | Meta `muse-spark-1.3`, `document.extract`, CLI `cauce:documents:extract`. PDF de FAL con texto extraíble. | Propuesta con citas y páginas comprobadas mediante Poppler. Se acepta explícitamente por operación tras revisión humana. La pérdida de coincidencia o el reemplazo del archivo invalidan el resultado aplicable. | **Implementación CLI, sin ejecución registrada**. Los 11 hallazgos visibles son de PDFs de referencia y se verificaron por página. El buscador y comparador leen hallazgos existentes. Carece de consulta conversacional. [PDF en Meta](https://dev.meta.ai/docs/file-handling) |
| Servicios · Portada. Encontrar la ficha aplicable a una consulta | Meta `muse-spark-1.3`, `tools.call`, `POST /procedures/guide`. Consulta y fichas visibles resumidas para la herramienta `select_procedure`. | El modelo selecciona una ficha ofrecida; el servidor arma la respuesta con bloques, enlaces y avisos de esa ficha. El editor valida los datos de base y el visitante confirma en el canal oficial. | **Real histórico**. Una respuesta en vivo y otra simulada validadas. Si el modelo falla o no selecciona una ficha apta, queda la navegación manual. [Herramientas en Meta](https://dev.meta.ai/docs/tool-calling) |
| Tambopata · Comunicados, mediante Reportes Cauce. Preparar un borrador a partir de un caso | Meta `muse-spark-1.3`, `communique.draft`, acción autenticada del módulo. Ficha de caso elegible, intervención y datos calculados. | Borrador revisable antes de guardar/publicar. El portal lee el comunicado guardado mediante GET. | **Implementación disponible, sin operación de este tipo en la bitácora local**. Los comunicados publicados existen por inicialización de referencia. Hay redacción de respaldo cuando el proveedor falla. |
| Ambiente · Portada. Enviar evidencia ambiental desde el flujo compartido | El enlace dirige a Participación y reutiliza la misma clasificación, segmentación y voz al usar el estudio. | La revisión ciudadana y la moderación son compartidas. El mapa ambiental consume casos publicados. | **Integración indirecta**. No hay una llamada propia desde Ambiente. El ámbito y la utilidad del resultado para casos ambientales merecen verificación específica. |
| Cauce y Turismo · Experiencias actuales | Cauce ofrece navegación y capítulos, Turismo ofrece un planificador por reglas. | Los resultados provienen de la estructura editorial o del catálogo, respectivamente. | **Sin IA para visitantes**. La bitácora conserva dos éxitos antiguos de `image.generate`; no representan una funcionalidad activa. La mención de postales en Líneas de actuación es contenido residual. |

### Qué IA aporta valor y qué falta

| Portal | Decisión y ventaja frente al flujo convencional | Datos, trabajo y riesgos |
|---|---|---|
| Cauce | **Evaluar navegación por intención**, con una sola caja de búsqueda que envíe a recursos existentes. Ayudaría cuando el visitante no conoce el nombre de un portal. Medir primero el rendimiento de una búsqueda editorial con sinónimos y usar IA para elegir entre resultados verificados cuando haya ambigüedad. | Índice de páginas publicadas, catálogos y enlaces reales. Respeto a ocultación, retirada y permisos. Evitar destinos inventados y consultas personales innecesarias. |
| Tambopata | **Conservar el borrador de comunicados para personal autorizado**. Una consulta local puede reutilizar la búsqueda de Cauce y restringirla a información territorial. La ventaja estaría en reunir enlaces pertinentes de agenda, servicios y publicaciones. | Fechas vigentes, fuentes y estados de publicación. Los avisos de emergencia y canales oficiales requieren enlaces directos. Riesgo de mezclar propuestas, actividades de referencia y hechos. |
| Participación | **Conservar clasificación y voz** donde ahorren pasos. Completar comprobación en vivo de voz con autorización. Mantener SAM opcional, con resultados por categoría y forma manual de precisar una zona si es útil. | Fotos de evaluación autorizadas, revisión de falsos rechazos, explicación de tratamiento de foto y voz, y control de gastos. Una detección vacía carece de valor probatorio sobre la existencia de la incidencia. |
| Transparencia | **Conservar extracción revisada y comparación actual**. Probar posteriormente búsqueda y explicación de pasajes con citas, solo con corpus autorizado y suficiente. Facilitaría entender documentos largos o comparar pasajes equivalentes. | PDF con procedencia, versión, página y texto extraíble. Separar datos simulados, permitir consultar el original y omitir respuestas cuando falte respaldo. La coincidencia literal requiere además revisar el contexto de la cita. |
| Servicios | **Conservar selección acotada de fichas y catálogo manual**. Una IA que deriva a la ficha correcta puede resolver formulaciones cotidianas y plurales; la ventaja cae si los requisitos no están actualizados. | Fichas vigentes, fuente, responsable y estructura editable. Resolver ambigüedad con una pregunta breve. Nunca generar requisitos, tasas, plazos ni enlaces a partir de conocimiento libre del modelo. |
| Turismo | **Mejorar primero las reglas y los datos**. IA podría explicar opciones o convertir intereses en filtros cuando exista información capaz de descartar rutas incompatibles. | Duración verificada, acceso, temporada, restricciones y operador o fuente. Los traslados y límites de seguridad deben salir de datos o comprobarse con la entidad. No se justifica generación de postales. |
| Ambiente | **Reutilizar el estudio de Participación** y la futura consulta documental. Puede facilitar elegir el tipo de incidencia y encontrar orientaciones con fuente. La consulta editorial básica y los filtros sirven hoy para buena parte del objetivo. | Taxonomía ambiental, fotografías autorizadas y publicaciones con procedencia. Limitar las inferencias a una ayuda para reportar. Evitar diagnósticos de contaminación, declaraciones de emergencia y generalizaciones a partir de una foto. |

## Backend · Acceso, permisos y experiencia editorial

**Ingreso local** [https://cauce.ddev.site/typo3/](https://cauce.ddev.site/typo3/). La respuesta fue HTTP 200 y mostró el login de TYPO3 de `tambored`. Desde este backend se accede a todos los sitios que permite la cuenta. No se validaron accesos con contraseña.

| Usuario | Función y alcance observados |
|---|---|
| `nikelyh` | Administración general. Cuenta habilitada. |
| `_cli_` | Cuenta técnica administrativa que utilizan comandos y operaciones internas. No corresponde al trabajo editorial ni a la demostración. |
| `editor_tambored` | Habilitado. Edición de Tambopata, Cauce, Servicios y Turismo. El módulo Registros está concedido por el grupo de Tambopata. |
| `editor_ambiental` | Habilitado. Edición de Ambiente, Participación y Transparencia. Tiene el permiso transversal de moderación en Reportes Cauce. |
| `revisor_cauce` | Deshabilitado. Revisión en los siete portales; los grupos heredan los permisos de contenido de Edición. |
| `publicador_cauce` | Deshabilitado. Grupos propietarios de los siete workspaces y permiso específico para redactar, guardar y publicar comunicados. |

### Grupos, árboles, medios y publicaciones

- Hay un grupo **Edición**, uno **Revisión** y uno **Publicación** por portal. Edición incluye Diseño de página, Medios, Espacios de trabajo, los cinco CTypes `cauce_*` y los registros relacionados. Los permisos de página son normalmente «ver y editar contenido». Las cuentas no administrativas carecen de permiso editorial general sobre el registro `pages`; editar un bloque o moverlo en su área es distinto de crear páginas, cambiar el título de navegación o modificar el menú. El UID 300 queda fuera de la ACL habitual y merece corrección.
- Los siete workspaces corresponden a Tambopata (1), Ambiente (2), Cauce (3), Participación (4), Transparencia (5), Servicios (6) y Turismo (7). Se verificaron sus raíces, miembros, propietarios y etapa de revisión. Los grupos de Revisión son responsables de esa etapa. Edición trabaja en el workspace asignado sin permiso LIVE. Publicación actúa como propietaria del workspace y puede enviar a LIVE cuando la versión está lista. La protección de Cauce limita a miembros ordinarios a etapas adyacentes y conserva facultades de propietarios y administradores. El flujo operativo recomendado es **Edición → Revisión → Listo para publicar → Publicación en LIVE**. Los cambios, comentarios y diferencias se consultan en el módulo de Espacios de trabajo. [Guía de Workspaces 14.3](https://docs.typo3.org/c/typo3/cms-workspaces/14.3/en-us/UsersGuide/Index.html)
- Cada portal dispone de montaje de medios bajo `1:/cauce/portales/`. Cauce y Turismo tienen además el montaje de imágenes iniciales en solo lectura. El grupo de edición configura lectura y alta de archivo. Para cambiar una fotografía, el recorrido normal es cambiar la referencia del bloque a otro archivo. El permiso efectivo de sobreescritura o borrado debe revisar también los permisos de los grupos heredados de Revisión y Publicación, que conservan valores más amplios en su registro.
- Existen grupos históricos `Editors - TamboRed` y `Editors - Ambiental` con tablas de dominio y montaje de Registros Cauce (250). Las cuentas editoriales vigentes no pertenecen a esos grupos. Los nueve trámites, nueve atractivos y tres documentos están en 250, fuera de sus montajes efectivos. Otorgar los grupos históricos sin revisar reproduciría permisos amplios sobre reportes y catálogos compartidos. Los dos grupos funcionales activos son **Cauce · Moderación de reportes** y **Cauce · Publicación de comunicados**.
- El módulo **Reportes Cauce** verifica el permiso por acción y la validez del formulario. Permite publicar, rechazar, iniciar intervención y resolver con nota. La cola de moderación es transversal, con un límite de 40 y sin filtro por portal en el controlador. La plantilla muestra código, título, ámbito y estado, y los botones disponibles. No se observó un visor de imágenes de evidencia ni una ficha con expediente completo dentro de ese módulo. La administración directa de registros por un administrador es un camino distinto. Los comunicados se guardan/publican en este módulo con su permiso propio, separado del versionado de contenido de página.

### Qué puede gestionar cada editor

| Portal | Disponible según módulos, registros y permisos | Pendiente para una operación editorial completa |
|---|---|---|
| Cauce | Editar bloques de identidad, misión, visión, principios, enlaces de portales y fotografías, con borradores. Puede ordenar contenidos donde la ACL de página lo permite. | Páginas y navegación quedan para administración del árbol. Resolver UID 300. Los capítulos insertados desde las plantillas no se reordenan todos desde el listado de bloques. |
| Tambopata | Bloques territoriales, multimedia y módulo Registros en la raíz 9 para crear publicaciones y agenda, con categoría existente, firma, fecha, detalle e imagen. Publicador gestiona comunicados desde Reportes Cauce cuando se habilite su cuenta. | Las categorías de actividad son consultables en el grupo de edición, sin permiso de modificación de `sys_category`. Falta comprobar con sesión una edición completa y mejorar selección de agenda vigente. |
| Participación | Edición de guía y banda editorial. El perfil con Moderación consulta la cola y gestiona estados, inicio y cierre de intervención con nota. | Consulta interna de evidencias y seguimiento completo en la ficha del caso; filtros de cola por scope, estado y código. El usuario editorial general carece de acceso a estos registros. |
| Transparencia | Edición de la banda editorial y acceso a medios de su portal. Administración puede gestionar los registros de PDF y sus metadatos en 250; la extracción tiene flujo CLI. | El editor asignado no tiene acceso práctico al registro de documentos de 250. El formulario administra el PDF como una selección de archivo y expone extracción JSON. Hacen falta anexos, metadatos y hallazgos manejables con permisos específicos y validación. |
| Servicios | Edición de contenido editorial y medios del portal. Administración puede modificar los datos del catálogo en Registros. | Sin acceso delegado al catálogo compartido. Los bloques de requisitos/pasos están en JSON y las palabras clave en texto. Faltan formularios estructurados y permisos acotados para crear fichas y mantener fuentes. |
| Turismo | Edición del hero y foto, y medios del portal. Administración puede modificar atractivos, ubicación, detalles de visita, fuente y revisión del registro. | El editor no accede al catálogo de 250. El atractivo carece de campo FAL propio. Las condiciones de visita se editan juntas en un campo de texto. |
| Ambiente | Edición de líneas de trabajo, fichas de publicaciones y enlaces oficiales en bloques CMS, además de medios. El perfil de Moderación puede gestionar incidencias ambientales en la misma cola. | Las publicaciones externas están curadas como fichas, sin registro documental compartido administrable por este perfil. Carece de filtro ambiental específico en la cola transversal. |

### Experiencia de administración

- **Contenido de página.** Los cinco CTypes tienen vistas previas con nombre de bloque, encabezado, extracto, medios cuando están relacionados, enlaces y conteo IRRE. Ante una página alimentada por API, Diseño de página puede verse vacío aunque el sitio público funcione. Conviene indicar allí la fuente y el recorrido de edición. Las cuentas de Edición están configuradas en español. Administración, Revisión y Publicación figuran con inglés; puede ajustarse por usuario.
- **Registros y multimedia.** «Publicaciones y agenda de Tambopata» tiene etiquetas en español, agrupación de visibilidad e idioma, categoría y selector FAL. «Documentos», «Trámites» y «Atractivos» tienen formularios de dominio, pero el uso de JSON o áreas de texto largas oculta la estructura editorial. El módulo Medios y el selector FAL son el recorrido natural para imágenes y PDF. Las miniaturas de los bloques están configuradas; falta comprobar su visualización con las cuentas reales.
- **Historial y borradores.** TYPO3 ofrece historial, comparación y acciones por versión para los CTypes y las actividades con soporte de workspace. Los TCA de documentos, trámites y atractivos no declaran `versioningWS`; no se les debe atribuir el mismo flujo de revisión. En Reportes Cauce la trazabilidad corresponde a eventos del caso y al estado del comunicado. Los cambios deben verse en el contexto de su flujo.
- **Prioridad de interfaz.** Mejorar formularios, permisos y localización dentro de TYPO3. Usar Registros para catálogos bien delimitados y ampliar Reportes Cauce donde se necesite una cola o una ficha de intervención. El acceso y la estructura de módulos favorecen seguir usando el backend nativo. [Módulos de TYPO3 14.3](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/Concepts/Backend/Index.html)

### Cómo comprobarlo personalmente

1. Abre [el acceso local de TYPO3](https://cauce.ddev.site/typo3/). Entra con una cuenta editorial habilitada de la tabla si tienes su contraseña.
2. Si necesitas acceso, un administrador puede entrar en **Administración → Usuarios → Usuarios del backend** (`Administration → Users → Backend Users`). Edita una cuenta asignada o crea una individual con los grupos del portal, español y sin permiso de administrador. Establece una contraseña nueva acordada por un canal seguro o usa el restablecimiento por correo si la cuenta tiene correo y el entorno puede entregarlo. Habilita Revisión o Publicación después de configurar la cuenta. Si no tienes ningún acceso administrativo, solicita el restablecimiento al responsable del entorno. [Gestión de usuarios de TYPO3 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/UserManagement/BackendUsers/Index.html)
3. Selecciona el **espacio de trabajo** del portal en el selector de la barra superior. En **Contenido → Diseño** (`Content → Layout`), expande la raíz del portal y selecciona la página.
4. Abre el lápiz del bloque correspondiente. Para una primera prueba en Cauce, usa un bloque de **Nosotros**. Cambia un párrafo o un elemento relacionado. Guarda desde el workspace para generar la versión.
5. Para la agenda, entra en **Contenido → Registros**, elige la raíz Tambopata y abre **Publicaciones y agenda de Tambopata**. Usa el tipo correspondiente y completa categoría, fecha, firma y detalle. Para la cola funcional, abre **Contenido → Reportes Cauce** con el perfil de Moderación. Para Documentos, Trámites y Atractivos, el recorrido con administración es **Registros → Registros Cauce (250)**.
6. Para sustituir una fotografía, sube el archivo a una carpeta autorizada del portal desde **Medios**. En el campo de imagen del bloque retira la referencia anterior y elige la nueva desde FAL. Completa el texto alternativo en la referencia si corresponde y guarda.
7. Verifica que la versión aparece en **Espacios de trabajo**. Usa **Ver página** desde Diseño o **Previsualizar elemento** desde el workspace y compara con LIVE antes de enviar.
8. Selecciona el elemento y usa la acción de enviar a **Revisión**. Añade un comentario que indique qué debe verificarse.
9. Con la cuenta de Revisión habilitada, abre el mismo workspace, compara el borrador y la versión publicada y devuelve con observaciones o envía a **Listo para publicar**.
10. Con Publicación habilitada, selecciona solo el cambio aprobado y usa **Publicar**. Abre la página pública para verificar el resultado. Para comunicados usa la acción específica del módulo Reportes Cauce.

### Perfiles para la demostración

| Perfil a preparar | Operación demostrable |
|---|---|
| Edición de Cauce / Tambopata | Reemplazar una foto, editar una banda y previsualizar el cambio. Crear una actividad territorial desde Registros. |
| Edición de Ambiente / Moderación | Mostrar que el árbol de páginas es distinto y consultar un caso de referencia. Usar un caso controlado para demostrar la transición y su nota. |
| Revisión | Comparar borrador con LIVE y devolver con observaciones o dar conformidad. Requiere habilitar una cuenta individual. |
| Publicación | Publicar el cambio revisado y comprobar la diferencia en la web. Mostrar un comunicado de referencia ya guardado o redactado manualmente para que la demostración pueda hacerse sin costes. |
| Administración | Mostrar grupos, montajes y configuración CMS y recuperar el acceso si surge un problema. Mantenerla separada de la demostración editorial. |

## Prioridades para culminar el producto

| Prioridad | Mejoras |
|---|---|
| **Necesarias para culminar el producto** | Corregir la mención a postales y las etiquetas que confunden datos de referencia con actividad acreditada. Completar el acceso editorial delegado a documentos, trámites y atractivos y la ACL de Líneas de actuación. Habilitar cuentas individuales de Revisión y Publicación antes de la exposición. Dar un recorrido claro al reporte recién recibido, con estado autorizado o expectativa explícita en el comprobante. |
| **Mejoras de alto valor** | Añadir una ficha de moderación con evidencia, historial y filtros. Desarrollar formularios estructurados para catálogos y documentos, con fecha/procedencia y un flujo de aprobación apropiado. Diferenciar funciones de portada e interiores en Transparencia y Turismo. Mejorar el traspaso de Ambiente al estudio y comprobar el beneficio de voz y SAM con ejemplos autorizados. |
| **Complementarias** | Índice común para navegación por intención, consultas documentales sustentadas por citas, profundización del planificador con datos comprobados, archivo de agenda y enlaces estables cuando se necesiten compartir publicaciones. Revisión lingüística y miniaturas con perfiles autenticados durante la preparación de la demostración. |
| **Innecesarias o redundantes** | Siete chatbots, generación de postales, panel administrativo paralelo, duplicar mapas o documentos entre portales y ampliar páginas solo para añadir secciones. |
