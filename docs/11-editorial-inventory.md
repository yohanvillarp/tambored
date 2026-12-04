# Inventario editorial

Actualización del 4 de diciembre de 2026 tras la migración editorial a cinco CTypes nativos de TYPO3 v14 (`cauce_hero`, `cauce_ecosystem`, `cauce_territories`, `cauce_principles`, `cauce_editorial_band`), la tabla hija IRRE `tx_tamboredsitepackage_item`, recursos FAL en `fileadmin/cauce/editorial/` y la eliminación de fuentes de contenido duplicadas en el frontend.

## `tt_content` visible en LIVE (`deleted=0`, `hidden=0`)

| Portal / Página | UID | Elementos visibles | Notas |
|---|---|---|---|
| Cauce `/` | 200 | 4 | `cauce_hero` (FAL), `cauce_ecosystem`, `cauce_territories`, `cauce_principles` |
| Cauce `/la-plataforma`, `/territorios`, `/alcance-academico` | 201, 202, 203 | 1 c/u | `cauce_editorial_band` / `cauce_territories` |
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
| Cauce `/` y `/la-plataforma`, `/territorios`, `/alcance-academico` | Hero, ecosistema, territorios, principios y bandas | `ContentElements/Cauce*.fluid.html` | 100% `tt_content` + `tx_tamboredsitepackage_item` + FAL (`fileadmin/cauce/editorial/madre-de-dios-hero.jpg`). Parcial estático `CauceHome.fluid.html` eliminado. |
| Tambopata `/` | Comunicados publicados | `TambopataHome.fluid.html`, `tambopata.ts` | Fuente única `GET /cauce/api/communiques` (`tx_caucereports_communique`) con filtro por estado y estados de carga/vacío/error. Notas de muestra eliminadas. |
| Tambopata `/` | Últimos casos y áreas de gestión | `TambopataHome.fluid.html`, `tambopata.ts` | `GET /cauce/api/reports/public` y `mainMenu` desde TYPO3. |
| Tambopata `/` | Agenda y publicaciones institucionales | `TambopataHome.fluid.html` | Estado vacío honesto (jornadas fijas de muestra eliminadas) a la espera de modelo estructurado de noticias/eventos coordinado con backend. |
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
