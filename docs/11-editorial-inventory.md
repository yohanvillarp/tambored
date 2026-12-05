# Inventario editorial

El aviso legal conserva el UID 203 y la URL histórica `/alcance-academico` para que sigan resolviendo los enlaces existentes. La navegación y el pie lo identifican como «Aviso legal».

Actualización del 4 de diciembre de 2026 tras la migración editorial a cinco CTypes nativos de TYPO3 v14 (`cauce_hero`, `cauce_ecosystem`, `cauce_territories`, `cauce_principles`, `cauce_editorial_band`), la tabla hija IRRE `tx_tamboredsitepackage_item`, recursos FAL en `fileadmin/cauce/editorial/` y la eliminación de fuentes de contenido duplicadas en el frontend.

## `tt_content` visible en LIVE (`deleted=0`, `hidden=0`)

| Portal / Página | UID | Elementos visibles | Notas |
|---|---|---|---|
| Cauce `/` | 200 | 5 | `cauce_hero` (FAL), `cauce_editorial_band` (`#institucion`), `cauce_ecosystem`, `cauce_territories`, `cauce_principles` |
| Cauce `/la-plataforma` (Nosotros), `/lineas-de-actuacion`, `/territorios`, `/alcance-academico` (Aviso legal) | 201, 300, 202, 203 | 3, 2, 2, 2 | Identidad institucional, misión/visión/valores, estructura funcional, 6 líneas de actuación y programas de IA, territorio y aviso legal |
| Tambopata `/` | 9 | 2 | Bloque editorial + nota introductoria; comunicados y casos desde API |
| Tambopata `/gestion-ambiental`, `/desarrollo-social`, `/seguridad-ciudadana` | 10, 11, 12 | 1, 1, 2 | `cauce_editorial_band` por área de gestión |
| Participación `/` y `/como-participar` | 210, 211 | 1 c/u | `cauce_editorial_band` + estudio y mapa funcionales |
| Transparencia `/` | 220 | 1 | `cauce_editorial_band` + indicadores, trazabilidad y documentos desde API |
| Servicios `/` | 230 | 1 | `cauce_editorial_band` + catálogo desde `/cauce/api/procedures` |
| Turismo `/` | 240 | 1 | `cauce_hero` con fotografía FAL (`tambopata-canopy.jpg`) + catálogo desde `/cauce/api/attractions` |
| Ambiente `/` y `/publicaciones`, `/programas-ambientales` | 13, 14, 15 | 2, 1, 1 | `cauce_editorial_band` + mapa ambiental desde API |

## Origen de cada bloque (fuente única)

| Portal y página | Sección | Plantilla / módulo | Fuente de datos actual |
|---|---|---|---|
| Todos | Barra, megamenú y pie | `Header.fluid.html`, `Footer.fluid.html`, `Language/locallang.xlf` | Menú desde árbol de páginas; enlaces entre portales con `<f:link.page pageUid="...">` (cero hosts `*.ddev.site`) y etiquetas funcionales en XLIFF (`locallang.xlf`). |
| Todos | Antetítulo, titular y bajada de portadas secundarias | `Home.fluid.html`, `TambopataHome.fluid.html` | Site Settings `cauce.portal*`. |
| Cauce `/` y `/la-plataforma`, `/lineas-de-actuacion`, `/territorios`, `/alcance-academico` (Aviso legal) | Hero, identidad institucional, ecosistema, territorios, principios, líneas de actuación y organización | `ContentElements/Cauce*.fluid.html` | 100% `tt_content` + `tx_tamboredsitepackage_item` + FAL (`fileadmin/cauce/editorial/madre-de-dios-hero.jpg`). Navegación dirigida por el árbol de TYPO3 (`mainMenu`). |
| Tambopata `/` | Comunicados publicados | `TambopataHome.fluid.html`, `tambopata.ts` | Fuente única `GET /cauce/api/communiques` (`tx_caucereports_communique`) con filtro por estado y estados de carga/vacío/error. Notas de muestra eliminadas. |
| Tambopata `/` | Últimos casos y áreas de gestión | `TambopataHome.fluid.html`, `tambopata.ts` | `GET /cauce/api/reports/public` y `mainMenu` desde TYPO3. |
| Tambopata `/` | Agenda y publicaciones institucionales | `TambopataHome.fluid.html` | El Site Set entrega registros de TYPO3. Antigravity integrará las listas en el parcial según el [contrato editorial](contracts/tambopata-editorial.md). |
| Participación `/` y `/mapa` | Estudio, Kori, duplicados, seguimiento `CAU-...`, mapa y comparador | `ParticipaStudio.fluid.html`, `ReportTracker.fluid.html`, `participa.ts`, `tracker.ts`, `mascot.ts`, `alerts.ts` | `cauce_ai` y `cauce_reports` (`/cauce/api/reports/*`, `/cauce/api/audio/transcribe`). `STORY_STAGES` eliminado de `ui.ts`. |
| Transparencia `/`, `/indicadores`, `/documentos` | Indicadores, seguimiento `CAU-...`, trazabilidad con evidencias antes/después y sala documental | `TransparenciaPanel.fluid.html`, `ReportTracker.fluid.html`, `TransparenciaDocs.fluid.html`, `transparencia.ts`, `tracker.ts` | Fuente única `GET /cauce/api/indicators`, `GET /cauce/api/reports/*` y `GET /cauce/api/documents` (`SAMPLE_DOCS` y tarjetas fijas eliminados). |
| Servicios `/` y `/catalogo` | Orientación guiada y catálogo de trámites | `ServiciosHome.fluid.html`, `servicios.ts` | Fuente única `GET /cauce/api/procedures` (`tx_caucereports_procedure`). `serviceGuides` y tarjetas fijas eliminados. |
| Turismo `/` y `/atractivos` | Hero fotográfico, atractivos y planificador | `Home.fluid.html`, `TurismoHome.fluid.html`, `turismo.ts` | Hero desde `tt_content` (`cauce_hero`) + FAL (`tambopata-canopy.jpg`); atractivos e itinerario únicamente desde `GET /cauce/api/attractions` (`ATTRACTIONS` y tarjetas fijas eliminados). |
| Ambiente `/`, `/publicaciones`, `/programas-ambientales` | Mapa ambiental y contenido editorial | `Home.fluid.html`, `AmbienteMap.fluid.html` | Reportes ambientales desde `/cauce/api/reports/public` + `tt_content`. |

## Qué sigue fuera de `tt_content` (registros funcionales)

- Reportes, evidencias, historial, intervenciones y comunicados (`cauce_reports`).
- Catálogos estructurados de trámites (`tx_caucereports_procedure`), atractivos (`tx_caucereports_attraction`) y documentos (`tx_caucereports_document`).
- Categorías, departamentos, territorios e indicadores calculados por `IndicatorSummary`.
- Futuras publicaciones institucionales y agenda territorial (requieren modelo estructurado con fecha, categoría, imagen, autor y detalle, en coordinación entre Codex y Antigravity).

## Duplicados resueltos en este corte

- Eliminado `CauceHome.fluid.html` (portada de Cauce 100% en `tt_content` + FAL).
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

Las cuentas UID 5 y 6 se habilitan desde el backend después de asignar contraseñas individuales. La cuenta administrativa UID 2 sigue intacta. El módulo Reportes valida por separado la moderación y la redacción y publicación de comunicados. Las cuentas editoriales trabajan en borradores y Publicación envía a LIVE desde cada workspace. La regresión local se ejecuta con `ddev exec php packages/tambored_sitepackage/Tests/Integration/EditorialLifecycle.php`.
