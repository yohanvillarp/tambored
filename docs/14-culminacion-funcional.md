# Culminación funcional de Cauce

Corte local del 12 de diciembre de 2026. El [inventario de las 22 páginas](13-inventario-funcional.md) conserva el estado anterior a esta implementación. La configuración vigente de los proveedores y el despliegue están en la [guía de operación](09-deployment.md).

## 1. Edición y publicación en TYPO3

Los catálogos se separaron en tres carpetas hijas de **Registros Cauce (250)**. En DDEV, **301** es Documentos de Transparencia, **302** es Catálogo de Servicios y **303** es Catálogo de Turismo. Cada workspace monta su carpeta y el grupo correspondiente edita sus tablas. Se corrigió la ACL de Líneas de actuación (300). Las páginas Documentos, Catálogo y Atractivos muestran en Diseño un acceso contextual a sus registros. Los grupos históricos quedan fuera de esta provisión.

Se trasladaron los 21 registros originales sin cambiar sus UID. Las nueve fichas de trámites migraron a 16 secciones y 28 requisitos o pasos ordenables. Los tres PDF se copiaron al montaje FAL privado de Transparencia conservando los bytes y se vincularon con referencias nativas. Hay 11 hallazgos editables con página, cita y validación editorial. Antes de servirlos se comprueba el texto del PDF. Documentos dispone de anexos, entidad autora, fecha, categoría, procedencia y tipo. Turismo admite fotos FAL con texto alternativo y crédito, ubicación, acceso, actividades, duración documentada y restricciones. Servicios admite fuente, entidad, canal, revisión y observaciones.

Los tres catálogos y sus relaciones editoriales son versionables. Las API públicas leen LIVE. La prueba transaccional con los grupos de las cuentas existentes confirmó edición, envío a revisión, paso a Listo para publicar y publicación en los tres catálogos sin dejar versiones de prueba. Para simular Revisión y Publicación se usaron sus afiliaciones en memoria. Sus cuentas reales siguen deshabilitadas.

### Preparar las cuentas

1. Entra a [TYPO3 local](https://cauce.ddev.site/typo3/) con `nikelyh`.
2. Abre **Administración → Usuarios → Usuarios del backend** y edita `revisor_cauce` y `publicador_cauce`. Conserva los grupos asignados y el perfil sin administración general.
3. Establece una contraseña individual fuerte por cuenta desde el formulario de TYPO3. Como alternativa, usa el flujo de restablecimiento si cada usuario tiene correo y el entorno puede entregarlo. Habilita cada cuenta después de asegurar sus credenciales. El idioma español puede seleccionarse en preferencias. [Gestión de usuarios en TYPO3 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/UserManagement/BackendUsers/Index.html)
4. `editor_tambored` puede abrir Servicios y Turismo. `editor_ambiental` puede abrir Transparencia. Selecciona arriba el workspace adecuado y entra a **Contenido → Registros**, o abre el acceso contextual desde Diseño.
5. Edita una ficha y guarda en el workspace. Para sustituir una foto o un PDF, carga un archivo nuevo y cambia la referencia. En Transparencia usa el montaje **Cauce · PDF editoriales privados**. Desde **Espacios de trabajo**, compara, envía a Revisión y luego a Listo para publicar. Publicación verifica el cambio y publica el registro. Las referencias de medios acompañan el registro versionado. [Guía de Workspaces de TYPO3 14.3](https://docs.typo3.org/c/typo3/cms-workspaces/14.3/en-us/UsersGuide/Index.html)

## 2. OpenAI para el personal editorial

Los controles **Asistencia editorial** aparecen en campos de texto compatibles de registros guardados. El diálogo permite elegir una operación, partir del original o de notas, generar una propuesta bajo confirmación, revisarla y aplicarla solo al campo afectado. El contenido conserva los pasos normales de guardado, revisión y publicación. Esta entrega usa campos de texto plano. El editor enriquecido y la generación de alternativas a partir de fotos siguen pendientes.

La clave se mantiene en el servidor. La ruta de backend exige sesión, token de ruta, CSRF vinculado a registro y campo, y permisos sobre el workspace. `store=false` evita guardar la respuesta como estado persistente de la aplicación en Responses API. Los registros de abuso del proveedor pueden conservar datos según la configuración de la cuenta. La aplicación guarda modelo, operación, resultado y consumo, sin el texto enviado ni la respuesta. Por defecto hay 25 intentos diarios del proyecto, con 12 por usuario y 5 por usuario y operación, con día UTC. Cada petición usa un máximo de 3000 caracteres y 900 tokens de salida. La operación requiere que el editor confirme que el texto es apto para compartir. El filtro básico detiene formatos comunes de datos personales y no sustituye esa revisión. [Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs) · [Controles de datos de OpenAI](https://developers.openai.com/api/docs/guides/your-data)

Para probar el recorrido sin costes, incorpora en el `.env` local privado:

```dotenv
CAUCE_EDITORIAL_AI_MODE=test
CAUCE_OPENAI_DAILY_REQUESTS=25
```

Reabre un registro guardado de Servicios o Turismo en su workspace, localiza el control junto al campo «Título», «Aviso» o «Nota», y solicita una propuesta de prueba. El diálogo identifica la salida local. Para activar el proveedor, después de autorizar una prueba facturable:

```dotenv
CAUCE_EDITORIAL_AI_MODE=live
CAUCE_OPENAI_API_KEY=
CAUCE_OPENAI_MODEL=gpt-5.4-mini
CAUCE_OPENAI_DAILY_REQUESTS=25
```

Completa el valor de `CAUCE_OPENAI_API_KEY` de forma privada con una clave del proyecto OpenAI. `gpt-5.4-mini` es una opción documentada para Responses y Structured Outputs. Puedes configurar otro modelo disponible en la cuenta con ambos soportes. Para una primera verificación, solicita una corrección y un resumen con un fragmento público breve, confirma la revisión antes de aplicar y comprueba consumo en el proyecto OpenAI. [Ficha oficial del modelo](https://developers.openai.com/api/docs/models/gpt-5.4-mini)

## 3. Comprobante y moderación

Al enviar un reporte nuevo, Participación entrega un código CAU y un comprobante privado de 256 bits. Solo se guarda el hash. El comprobante dura 180 días y se presenta a la API por POST. Devuelve fecha de recepción, código y estado ciudadano. El seguimiento puede indicar que hace falta información. Cuando Moderación solicita información, el comprobante permite enviar una aclaración de texto al mismo expediente y devolverlo a revisión. Los reportes existentes conservan su consulta pública cuando están publicados.

Reportes Cauce cuenta con filtro por ámbito, estado y código, ficha con coordenadas, historial e intervención, y carga JPEG saneada de evidencias antes/después. Las fotos nuevas permanecen internas hasta que Moderación autoriza su visibilidad. La descarga dentro del backend se limita al rol moderador. Se separó la observación interna del texto público de intervención. Los comunicados mantienen sus permisos específicos. La guía de Participación muestra sus cuatro pasos en orden y explica ambos identificadores.

Se verificó el comprobante con un caso transaccional: estado En revisión con el comprobante y HTTP 404 para ese caso mediante el código CAU público. También se probó un comprobante inválido en Chromium. La prueba de aclaración verificó el regreso a revisión y que una segunda aclaración se rechaza hasta que vuelva a solicitarse. No se envió un reporte real ni se hicieron inferencias facturables.

## 4. Organización pública y fuentes

- **Cauce y Tambopata.** Se retiró la mención editorial residual a las postales y las áreas de Nosotros enlazan a recursos específicos de los portales. Tambopata separa próximas actividades del archivo y ofrece enlaces por fragmento a publicaciones, actividades y comunicados. Son enlaces de la misma portada.
- **Participación y Ambiente.** Seguimiento privado en Participación, mapa independiente y entrada desde Ambiente con el ámbito preservado. Las sugerencias ambientales pueden enlazar a una categoría de reporte del catálogo.
- **Transparencia.** La portada ofrece un resumen y acceso a Indicadores y Documentos. Indicadores tiene filtro por ámbito, definiciones y trazabilidad. Los datos disponibles todavía no sustentan una serie temporal representativa. Se incorporaron dos fichas con enlaces originales, autoría y tipo de documento. Los tres PDF locales conservan su marca de referencia. [Plan Maestro de la Reserva Tambopata](https://www.gob.pe/institucion/sernanp/normas-legales/7288448-084-2025-sernanp) · [Plan provincial frente a inundaciones](https://sigrid.cenepred.gob.pe/sigridv3/documento/18835)
- **Servicios y Turismo.** Servicios permite filtrar sus nueve fichas y consultar la entidad responsable, la fuente y la revisión aunque la asistencia esté indisponible. Turismo separa descubrimiento y exploración, y ofrece filtros por interés, duración documentada y acceso terrestre. La selección ubica lugares y mantiene la confirmación de traslados en el canal oficial. Se incorporaron cuatro imágenes documentales con FAL, crédito y licencia. Faltan fotografías con licencia comprobada para cinco fichas y duraciones respaldadas para el filtro estricto de tiempo. [Lago Sandoval, Alex Guerrero, CC BY-SA 2.0](https://commons.wikimedia.org/wiki/File:Lagosandoval.jpg) · [Puerto Maldonado, Håkan Svensson, CC BY-SA 3.0](https://commons.wikimedia.org/wiki/File:PuertoMaldonado_Rio_Madre_de_Dios.jpg) · [Vista desde el Obelisco, Rheinausox, CC BY-SA 4.0](https://commons.wikimedia.org/wiki/File:Panorama_Puerto_Maldonado.jpg) · [Reserva Tambopata, Brian Ralphs, CC BY 2.0](https://commons.wikimedia.org/wiki/File:Parrots_at_a_clay_lick_-Tambopata_National_Reserve,_Peru-8b.jpg)

## 5. Asistencia pública

Cauce, Tambopata, Transparencia, Turismo y Ambiente comparten un servicio de recuperación. El servidor ofrece páginas y fichas publicadas, categorías y publicaciones oficiales de Ambiente o extractos de PDF por página. El modo asistido permite a Meta ordenar o seleccionar identificadores ofrecidos. Los textos, enlaces y citas siempre los entrega el servidor desde el registro correspondiente. Las dos fichas oficiales por enlace solo se consultan en su origen. La búsqueda de frases y páginas trabaja con los PDF publicados y disponibles en FAL.

Participación mantiene clasificación, voz y SAM opcional. El envío manual solo consulta la caché de análisis voluntario y no abre una llamada al proveedor. Un SAM sin cajas no decide la pertinencia ni impide continuar manualmente. Servicios mantiene selección asistida de una ficha y orientación con sus bloques autorizados. Su filtro manual sigue operativo por separado.

Para el servicio nuevo, `CAUCE_PUBLIC_ASSIST_MODE=manual` mantiene la recuperación directa, `test` muestra una selección local identificada y `live` permite seleccionar con Meta si el modo general y la clave de Meta están habilitados. El visitante decide usar asistencia. Ninguna de las integraciones nuevas fue verificada contra el proveedor real.

## 6 y 7. Interfaces y verificación

Se reutilizaron formularios nativos, tipografía, Motion y cartografía. Chromium 159 funcionó con `libasound2t64` extraída en un directorio de prueba de usuario y la CA pública de DDEV incorporada temporalmente al almacén NSS. No se instalaron paquetes del sistema ni se omitió la validación TLS. Las comprobaciones a 390 píxeles cubrieron las cinco búsquedas compartidas, los destinos entre portales, el comprobante inválido, el filtro de Servicios, el filtro de Indicadores, una imagen FAL y las portadas diferenciadas. El cambio final del planificador se comprobó con el filtro de acceso terrestre y la exclusión de visitas sin duración documentada.

PHPUnit ejecutó 30 pruebas con 223 aserciones. El chequeo TypeScript, la compilación y el índice de referencias se ejecutaron en DDEV. La prueba CLI del modo editorial confirmó la bitácora sin texto y el rechazo de un correo de ejemplo sin red. El inicio de sesión con los perfiles reales y la prueba en vivo de proveedores quedan pendientes de credenciales elegidas por el usuario y autorización de consumo.

### Inicialización en otra copia autorizada

Respalda primero la base y los medios. Sobre una instalación con los roles editoriales vigentes, ejecuta en este orden:

```bash
ddev exec php vendor/bin/typo3 cache:flush
ddev exec php vendor/bin/typo3 extension:setup --extension=cauce_ai --extension=cauce_reports
ddev exec php vendor/bin/typo3 cauce:catalogs:editorial --apply
ddev exec php vendor/bin/typo3 cauce:documents:official-sources
ddev exec php vendor/bin/typo3 cauce:attractions:photos
ddev exec php vendor/bin/typo3 tambored:editorial:refine
ddev exec php vendor/bin/typo3 referenceindex:update
ddev exec php vendor/bin/typo3 cache:flush
```

Para instalar desde cero, inicializa previamente el árbol, los roles, el almacenamiento privado y los datos de base según la guía existente. La tarea de preparación editorial puede ejecutarse nuevamente tras añadir guías por semilla. Conserva los registros y referencias administrados por editores.

Para Chromium sin instalación global, usa un directorio temporal, descarga `libasound2t64` con `apt-get download` y extráela con `dpkg-deb -x`. Al lanzar Chromium, añade al proceso la ruta `runtime/usr/lib/x86_64-linux-gnu` mediante `LD_LIBRARY_PATH`. El certificado público de la CA que ya sirve DDEV puede importarse temporalmente con `certutil` al almacén NSS de Chromium y retirarse al terminar. [Almacén de certificados de Chromium en Linux](https://chromium.googlesource.com/chromium/src.git/+/master/docs/linux/cert_management.md)
