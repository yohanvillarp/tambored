# Inventario editorial

El aviso legal conserva el UID 203. Su ruta pública es `/aviso-legal` y `/alcance-academico` redirige a ella con HTTP 301. La navegación y el pie lo identifican como «Aviso legal».

Actualización del 4 de diciembre de 2026 tras la migración editorial a cinco CTypes nativos de TYPO3 v14 (`cauce_hero`, `cauce_ecosystem`, `cauce_territories`, `cauce_principles`, `cauce_editorial_band`), la tabla hija IRRE `tx_tamboredsitepackage_item`, recursos FAL en `fileadmin/cauce/editorial/` y la eliminación de fuentes de contenido duplicadas en el frontend.

El [inventario funcional y editorial](13-inventario-funcional.md) reúne el estado vigente de las 22 páginas, sus bloques en LIVE, sus fuentes, el uso de IA y el acceso por perfil. Este documento conserva el origen de los bloques, la inicialización editorial y las referencias territoriales.

## Origen de cada bloque (fuente única)

| Portal y página | Sección | Plantilla / módulo | Fuente de datos actual |
|---|---|---|---|
| Todos | Barra, megamenú y pie | `Header.fluid.html`, `Footer.fluid.html`, `Language/locallang.xlf` | Menú desde árbol de páginas; enlaces entre portales con `<f:link.page pageUid="...">` (cero hosts `*.ddev.site`) y etiquetas funcionales en XLIFF (`locallang.xlf`). |
| Todos | Antetítulo, titular y bajada de portadas secundarias | `Home.fluid.html`, `TambopataHome.fluid.html` | Site Settings `cauce.portal*`. |
| Cauce `/` y `/la-plataforma`, `/lineas-de-actuacion`, `/territorios`, `/aviso-legal` (Aviso legal) | Hero, identidad institucional, ecosistema, territorios, principios, líneas de actuación y organización | `ContentElements/Cauce*.fluid.html` | Bloques de `tt_content` + `tx_tamboredsitepackage_item` + FAL (`fileadmin/cauce/editorial/madre-de-dios-hero.jpg`). Navegación dirigida por el árbol de TYPO3 (`mainMenu`). |
| Tambopata `/` | Comunicados publicados | `TambopataHome.fluid.html`, `tambopata.ts` | Fuente única `GET /cauce/api/communiques` (`tx_caucereports_communique`) con filtro por estado y estados de carga/vacío/error. Notas de muestra eliminadas. |
| Tambopata `/` | Últimos casos y áreas de gestión | `TambopataHome.fluid.html`, `tambopata.ts` | `GET /cauce/api/reports/public` y `mainMenu` desde TYPO3. |
| Tambopata `/` | Agenda y publicaciones institucionales | `TambopataHome.fluid.html` | El Site Set entrega los registros de TYPO3 y el parcial presenta las listas según el [contrato editorial](contracts/tambopata-editorial.md). |
| Participación `/` y `/mapa` | Estudio, Kori, duplicados, seguimiento `CAU-...`, mapa y comparador | `ParticipaStudio.fluid.html`, `ReportTracker.fluid.html`, `participa.ts`, `tracker.ts`, `mascot.ts`, `alerts.ts` | `cauce_ai` y `cauce_reports` (`/cauce/api/reports/*`, `/cauce/api/audio/transcribe`). `STORY_STAGES` eliminado de `ui.ts`. |
| Transparencia `/`, `/indicadores`, `/documentos` | Indicadores, seguimiento `CAU-...`, trazabilidad con evidencias antes/después y sala documental | `TransparenciaPanel.fluid.html`, `ReportTracker.fluid.html`, `TransparenciaDocs.fluid.html`, `transparencia.ts`, `tracker.ts` | Fuente única `GET /cauce/api/indicators`, `GET /cauce/api/reports/*` y `GET /cauce/api/documents` (`SAMPLE_DOCS` y tarjetas fijas eliminados). |
| Servicios `/` y `/catalogo` | Orientación guiada y catálogo de trámites | `ServiciosHome.fluid.html`, `servicios.ts` | Fuente única `GET /cauce/api/procedures` (`tx_caucereports_procedure`). `serviceGuides` y tarjetas fijas eliminados. |
| Turismo `/` y `/atractivos` | Hero fotográfico, atractivos y planificador | `Home.fluid.html`, `TurismoHome.fluid.html`, `turismo.ts` | Hero desde `tt_content` (`cauce_hero`) + FAL (`tambopata-canopy.jpg`); atractivos e itinerario únicamente desde `GET /cauce/api/attractions` (`ATTRACTIONS` y tarjetas fijas eliminados). |
| Ambiente `/`, `/publicaciones`, `/programas-ambientales` | Mapa ambiental y contenido editorial | `Home.fluid.html`, `AmbienteMap.fluid.html` | Reportes ambientales desde `/cauce/api/reports/public` + `tt_content`. |

## Qué sigue fuera de `tt_content` (registros funcionales)

- Reportes, evidencias, historial, intervenciones y comunicados (`cauce_reports`).
- Catálogos estructurados de trámites (`tx_caucereports_procedure`), atractivos (`tx_caucereports_attraction`) y documentos (`tx_caucereports_document`).
- Categorías, departamentos, territorios e indicadores calculados por `IndicatorSummary`.
- Publicaciones institucionales y agenda territorial (`tx_tamboredsitepackage_activity`, con fecha, categoría, imagen, firma y detalle).

## Duplicados resueltos en este corte

- Eliminado `CauceHome.fluid.html` (bloques de portada de Cauce en `tt_content` y FAL).
- Eliminados `serviceGuides`, `ATTRACTIONS`, `SAMPLE_DOCS`, `STORY_STAGES` y todas las tarjetas estáticas duplicadas en `ServiciosHome`, `TurismoHome` y `TransparenciaDocs`.
- Eliminadas las notas y jornadas fijas de muestra en `TambopataHome.fluid.html`.
- Eliminados los enlaces hardcodeados `*.ddev.site` en `Header`, `Footer`, `Home` y `TambopataHome`.

## Semilla y permisos editoriales

Antes de inicializar una instalación, aplica las adiciones de esquema en **Maintenance → Analyze Database Structure**. Ejecuta `tambored:sites:ensure` y después `tambored:editorial:seed`. La semilla registra cada clave en `tx_tamboredsitepackage_seed` solo cuando la unidad de escritura termina. DataHandler remapea los identificadores temporales sin guiones bajos y guarda las relaciones y sus contadores. Un fallo revierte ese bloque. Un archivo que ya se copió a FAL se reutiliza al reintentar.

En una instalación con contenido anterior, `--adopt=ruta.json` registra decisiones revisadas, por ejemplo `{"cauce/home/hero":74,"cauce/home/principios":null}`. El UID debe ser el registro original de LIVE. `null` registra una omisión deliberada, incluso si el registro anterior ya no existe. Conserva la tabla de seguimiento en los respaldos. La semilla respeta los cambios, la visibilidad y las eliminaciones posteriores a la adopción. Los bloques antiguos con relaciones faltantes se revisan en la ficha del contenido antes de adoptarlos.

`tambored:editorial:roles <portal>` muestra el alcance. Con `--apply` crea los grupos de Edición, Revisión y Publicación, los montajes y el workspace del portal. Revisión accede a su etapa y Publicación es propietaria del workspace. El permiso de contenido (mostrar y editar contenido, máscara 17) se asigna al grupo Edición en el árbol acordado. Revisión y Publicación lo heredan. La activación requiere elegir las membresías de cada portal y comprobar el acceso con una cuenta no administrativa. El administrador general se conserva por separado. Los grupos de portales carecen de acceso al módulo de moderación compartido y al almacenamiento privado de evidencias.

En DDEV se respaldó la base antes de aplicar el esquema, adoptar los 17 bloques originales y activar las membresías editoriales. Tambopata y Ambiente conservaron sus workspaces y las etapas existentes mediante `--adopt-workspace`. Los otros cinco portales tienen workspaces propios.

| Cuenta local | Perfil | Ámbito |
|---|---|---|
| `editor_tambored` (UID 3) | Edición | Tambopata, Cauce, Servicios y Turismo |
| `editor_ambiental` (UID 4) | Edición y moderación de reportes | Edición en Ambiente, Participación y Transparencia. La cola de reportes es transversal |
| `revisor_cauce` (UID 5) | Revisión | Los siete portales |
| `publicador_cauce` (UID 6) | Publicación y comunicados | Los siete portales |

Las cuentas UID 5 y 6 están deshabilitadas y se habilitan desde el backend después de asignar contraseñas individuales. La cuenta administrativa UID 2 sigue intacta. El módulo Reportes valida por separado la moderación y la redacción y publicación de comunicados. Las cuentas editoriales trabajan en borradores y Publicación envía a LIVE desde cada workspace. La regresión local se ejecuta con `ddev exec php packages/tambored_sitepackage/Tests/Integration/EditorialLifecycle.php`.

## Culminación territorial

| Página | Contenido administrable | Fuentes |
|---|---|---|
| Tambopata · Gestión ambiental (`10`) | Gestión de residuos, espacios públicos, drenaje y accesos a reportes y mapa. Fotografía del río en FAL. | [OEFA](https://www.gob.pe/institucion/oefa/noticias/1388873-oefa-analiza-acciones-administrativas-contra-la-municipalidad-provincial-de-tambopata-por-deficiente-gestion-de-residuos), [plan provincial en SIGRID](https://sigrid.cenepred.gob.pe/sigridv3/documento/18835). |
| Tambopata · Desarrollo social (`11`) | Atención familiar, canales de inclusión y orientación hacia trámites. Fotografía de la plaza en FAL. | [Municipalidad Provincial](https://www.gob.pe/munitambopata), [MIDIS y ULE](https://www.gob.pe/43476), [Pensión 65](https://www.gob.pe/pension65), [Contigo](https://www.gob.pe/contigo). |
| Tambopata · Seguridad ciudadana (`12`) | Prevención, seguimiento y teléfonos de atención inmediata. | [Directorio nacional](https://www.gob.pe/547-telefonos-de-emergencia), [INDECI](https://www.gob.pe/institucion/indeci/noticias/838989-indeci-recomienda-medidas-de-preparacion-ante-lluvias-intensas-y-peligros-asociados), [COPROSEC](https://www.gob.pe/institucion/munitambopata/informes-publicaciones/5565433-comite-provincial-de-seguridad-ciudadana-coprosec-2024). |
| Ambiente · Programas (`15`) | Cuatro líneas de trabajo, con acciones disponibles y propuestas diferenciadas. | [ANA](https://www.gob.pe/institucion/ana/noticias/1162448-ana-refuerza-vigilancia-ambiental-en-madre-de-dios-con-monitoreo-de-agua-en-las-cuencas-tambopata-e-inambari), [SERNANP](https://visitaareasnaturales.sernanp.gob.pe/anps/reserva-nacional-tambopata/). |
| Ambiente · Publicaciones (`14`) | Cinco referencias con categoría, fecha, entidad autora y enlace al original. Las descargas que ofrece cada entidad se acceden desde su ficha. | [Plan Maestro de Tambopata](https://www.gob.pe/institucion/sernanp/normas-legales/7288448-084-2025-sernanp), [ficha SERNANP](https://www.gob.pe/institucion/sernanp/informes-publicaciones/1793047-reserva-nacional-tambopata), [ANA](https://www.gob.pe/institucion/ana/noticias/1162448-ana-refuerza-vigilancia-ambiental-en-madre-de-dios-con-monitoreo-de-agua-en-las-cuencas-tambopata-e-inambari), [SIGRID](https://sigrid.cenepred.gob.pe/sigridv3/documento/18835), [OEFA](https://www.gob.pe/institucion/oefa/noticias/1388873-oefa-analiza-acciones-administrativas-contra-la-municipalidad-provincial-de-tambopata-por-deficiente-gestion-de-residuos). |
| Turismo · Atractivos (`241`) | Nueve fichas, incluidos Cocococha, Sachavacayoc, Condenado y Chuncho. Texto de visita, fecha de revisión y fuente editables. | [SERNANP](https://visitaareasnaturales.sernanp.gob.pe/anps/reserva-nacional-tambopata/), [PROMPERÚ](https://www.peru.travel/es/destinos/madre-de-dios), [inventario MINCETUR](https://transparencia.mincetur.gob.pe/documentos/newweb/portals/0/transparencia/pmi/Anexo_4-CPS-CB-ZonaDesarrolloTuristico-17092025.pdf). |
| Servicios · Catálogo (`231`) | Nueve fichas, incluidas las dos orientaciones existentes sobre residuos y vía pública. Requisitos, pasos y enlaces oficiales provienen de los registros. | [Trámites municipales](https://www.gob.pe/institucion/munitambopata/tramites-y-servicios), [TUPA](https://www.gob.pe/institucion/munitambopata/informes-publicaciones/6509410), [RENIEC](https://apps.reniec.gob.pe/actascertificadas), [MIDIS](https://www.gob.pe/445-sistema-de-focalizacion-de-hogares-sisfoh-empadronamiento-en-el-sisfoh). |

Las dos fotografías de Håkan Svensson (Xauxa) son [Plaza de Armas, CC BY 2.5](https://commons.wikimedia.org/wiki/File:PuertoMaldonado_Plaza_de_Armas.jpg) y [río Madre de Dios, CC BY-SA 3.0](https://commons.wikimedia.org/wiki/File:PuertoMaldonado_Rio_Madre_de_Dios.jpg). Los originales se importan a FAL y conservan el crédito en el pie de foto.

Tras aplicar las columnas nuevas desde **Maintenance → Analyze Database Structure**, ejecuta `tambored:editorial:seed --territorial` y `cauce:catalogs:ensure`. Las semillas estándar también incluyen estos contenidos. Los documentos externos se vinculan a su repositorio original y los PDF simulados siguen en Transparencia.
