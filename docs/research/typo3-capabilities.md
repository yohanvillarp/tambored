# Capacidades nativas de TYPO3 v14.3.12 para Cauce

- **Fecha de consulta:** 3 de diciembre de 2026
- **Versión instalada verificada en repositorio:** TYPO3 14.3.12, PHP 8.4 (restricción Composer `platform.php: 8.2.0`), MariaDB 11.8, `typo3/theme-camino` ^14.3, `tambored/sitepackage` (`@dev`).
- **Propósito:** Identificar qué capacidades resuelve TYPO3 v14.3 de forma nativa para evitar código redundante, extensiones innecesarias o patrones obsoletos de v11/v12/v13.

---

## 1. Matriz de capacidades nativas aprovechables en Cauce

| Capacidad TYPO3 v14.3 | Uso concreto en Cauce | Evita construir / instalar | Notas de versión 14.3 |
|---|---|---|---|
| **Site Handling + Base Variants** | 7 portales bajo una sola instalación (`cauce`, `tambopata`, `participa`, `transparencia`, `servicios`, `turismo`, `ambiente`) con conmutación automática `Development/Local` vs `Production`. | 7 instalaciones separadas o scripts de reemplazo de URLs. | Ya implementado por Cursor. En 14.3 la configuración de sitios se cachea, pero las expresiones `baseVariants` siguen evaluándose por petición (`#110358`). |
| **Site Sets** | Herencia modular de TypoScript, configuración por portal y presets visuales compartidos (`tambored/sitepackage`). | Registros `sys_template` en base de datos y `@import` manuales repetidos. | Cascada determinista: defaults del set → dependencias → overrides de `config/sites/<id>/settings.yaml`. Ideal para variar color de acento o navegación por portal sin duplicar plantillas. |
| **Fluid + PAGEVIEW** | Renderizado SSR rápido, accesible y cacheable de páginas institucionales, transparencia, servicios, turismo y ambiente. | SPA React completa para páginas informativas. | Usar `PAGEVIEW` en TypoScript (estándar v13/v14) y reservar islands JS/TS únicamente para el mapa interactivo y el asistente de reporte. |
| **TCA (Table Configuration Array)** | Definición declarativa del formulario administrativo de `tx_caucereports_domain_model_report` e intervenciones (estados, categoría, coordenadas, referencias FAL, moderación, departamento). | Paneles admin externos o CRUDs hechos a mano. | Permite editar, filtrar, auditar y moderar reportes desde el módulo List/Records nativo desde el día 1. |
| **Extbase + Fluid Plugins** | Plugin público del formulario de reporte, ficha de seguimiento y vista de transparencia/indicadores con validación y protección CSRF nativa. | Frameworks paralelos para endpoints simples. | En 14.3.6+, Extbase sigue `fallbackType` del idioma del sitio. Para endpoints JSON del mapa o análisis IA asíncrono, preferir **PSR-15 Middleware** o controlador ligero en lugar de sobrecargar Extbase. |
| **Backend Modules** | Módulo dedicado de moderación/bandeja de incidencias y tablero de indicadores internos (junto con List + Dashboard widgets en Fase 1 y módulo dedicado en Fase 2). | Backoffice separado. | Se registran en `Configuration/Backend/Modules.php` usando `ModuleTemplateFactory` y `ViewFactoryInterface`. |
| **Workspaces (`typo3/cms-workspaces`)** | Ya instalado junto a 2 grupos editoriales y `WorkspaceStageTransitionGuard`. Útil para revisión editorial de comunicados institucionales. | Flujo de publicación editorial desde cero. | **No forzar Workspaces en reportes ciudadanos:** los reportes deben usar un campo `status` propio (`borrador_ciudadano`, `pendiente_moderacion`, `publicado`, `en_intervencion`, `resuelto`, `rechazado`). |
| **File Abstraction Layer (FAL)** | Almacenamiento unificado de fotografías de incidencias, evidencias antes/después y PDFs de transparencia (`sys_file`, `sys_file_reference`, metadatos, procesamiento de miniaturas). | Gestores de archivos propios o rutas físicas sin control. | En v14 la API de recursos unificada (`EXT:`, `FAL:`, `PKG:`) simplifica referencias. Configurar un storage separado o carpeta protegida para evidencias sin moderar. |
| **Permisos editoriales (`be_groups`, DB Mounts, File Mounts)** | Aislamiento entre editores de Tambopata, moderadores de Participación y encargados de Transparencia/Ambiente sobre sus respectivos PIDs raíz. | Sistema de roles propio. | Permite demostrar gobernanza multi-área real en el backend de TYPO3. |
| **Core Form (`typo3/cms-form`)** | Ya instalado. Útil para formularios de contacto, sugerencias o solicitudes simples administrables por editores. | `powermail` (que además requiere EAP para v14). | **No usar `EXT:form` para el reporte multimodal con IA + mapa:** ese flujo requiere estado interactivo, previsualización de propuesta de IA, confirmación y escritura en tabla de dominio `cauce_reports`. |
| **Indexed Search (`typo3/cms-indexed-search`)** | Búsqueda de sitio nativa con Site Set `typo3/indexed-search`. | Motor externo (Solr/Meilisearch) en fase académica. | Suficiente para búsqueda básica en portales editoriales; si se requiere búsqueda facetada compleja, evaluar `ke_search`. |
| **Localización (`es_PE.UTF-8`)** | Todos los sitios ya usan `locale: es_PE.UTF-8`, flag `pe`. Extensible a idiomas adicionales (ej. inglés para `turismo` o lenguas originarias) desde `config.yaml`. | Tablas paralelas de traducción. | Activar idiomas adicionales por sitio cuando el contenido del portal correspondiente esté estructurado (Fase 3). |
| **Creación reproducible de árboles (`DataHandler` vía CLI)** | Ya implementado en `tambored:sites:ensure` usando `DataHandler` con `suggestedInsertUids` y clave `tx_tambored_sitepackage_sitekey`. | Volcados SQL destructivos en cada despliegue. | `DataHandler` actualiza el Reference Index y respeta restricciones de TYPO3. |
| **APIs de integración externa (`RequestFactory`, PSR-18, PSR-15, PSR-14, `RateLimiterFactory`)** | Cliente HTTP centralizado para Meta Muse, endpoints JSON públicos seguros (`/api/reports/analyze`, `/api/reports/geojson`), limitación de tasa por IP y eventos desacoplados al cambiar estado de reporte. | Guzzle manual sin configuración global, `eID` obsoleto o hooks legacy. | En v14 usar PSR-14 events en lugar de hooks (`processCmdmapClass` aún existe pero se considera legado; ver revisión en `architecture-review.md`). |
| **Dashboard (`typo3/cms-dashboard`)** | Ya instalado. Permite crear widgets nativos en el inicio del backend con conteo real de reportes por estado y categoría. | Librerías de dashboard admin externas. | Alto impacto visual en la demostración del backend con muy poco código PHP. |
| **Webhooks y Reactions (`cms-webhooks`, `cms-reactions`)** | Ya instalados en `composer.json`. Útiles para notificar sistemas externos o automatizaciones al registrarse una intervención. | Integraciones ad-hoc por cron. | Incorporar cuando existan consumidores externos concretos. |

---

## 2. Detalles técnicos clave de TYPO3 v14.3 a respetar

1. **Composer como única fuente de verdad (`Deprecation #108345`):** Las extensiones nuevas (`cauce_reports`, `cauce_ai`) no deben añadir `ext_emconf.php`; declarar versión y `Package.providesPackages` en `composer.json` con `"typo3/cms-core": "^14.3"`.
2. **Eliminación de concatenación/compresión de assets en Core (`#108055`):** TYPO3 v14 eliminó la concatenación/compresión de CSS/JS del core. Para mantener una arquitectura frontend limpia y sostenible (TypeScript, SCSS, Leaflet, `@meta-sam/parser`), adoptar **Vite 7** (siguiendo la skill local `typo3-vite`) compilando hacia `Resources/Public/Dist/` con assets versionados.
3. **Configuración por portal mediante Site Settings (`settings.definitions.yaml`):** En lugar de crear 7 site packages distintos, definir en `packages/tambored_sitepackage/Configuration/Sets/SitePackage/settings.definitions.yaml` parámetros tipados (`cauce.portalKey`, `cauce.accentColor`, `cauce.portalLabel`, `cauce.showPrototypeBanner`) y sobreescribirlos en `config/sites/<portal>/settings.yaml`. Así los 7 portales comparten arquitectura y cambian identidad cromática y navegación de forma declarativa.
4. **Fluid 5 y ViewFactory:** En controladores y módulos backend de v14, construir vistas con `TYPO3\CMS\Core\View\ViewFactoryInterface` en lugar de `StandaloneView` (eliminado/reemplazado).
5. **Seguridad de subidas y archivos públicos:** Activar `security.system.enforceAllowedFileExtensions = true` y validar MIME real (finfo) + re-codificación de imagen en servidor (GD/Imagick) al recibir fotos ciudadanas, eliminando metadatos EXIF antes de guardar en FAL.

---

## 3. Limitaciones identificadas en el entorno actual

- `composer.json` raíz fija `"platform": { "php": "8.2.0" }` mientras el runtime es PHP 8.4.28. Si alguna extensión v14 o paquete nuevo exige PHP 8.3/8.4, Composer bloqueará la resolución hasta alinear `platform.php` a `8.4.0`.
- `config/sites/*/config.yaml` tiene `errorHandling: {}` y `routes: {}` vacíos. Conviene añadir manejo de error 404/500 amigable y route enhancers al implementar fichas de detalle de reportes, documentos y noticias.
- En local, `additional.php` de DDEV sobrescribe `GFX` a ImageMagick, mientras `settings.php` declara GraphicsMagick. Producción debe fijar explícitamente el binario instalado en el contenedor Docker.

---

## 4. Fuentes consultadas (3 de diciembre de 2026)

- TYPO3 Explained 14.3: https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/
- TYPO3 Site Package Tutorial 14.3: https://docs.typo3.org/m/typo3/tutorial-sitepackage/14.3/en-us/
- TYPO3 Getting Started 14.3: https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/
- TYPO3 Core Changelog 14.3 (`#110358`, `#108345`, `#108055`): https://docs.typo3.org/c/typo3/cms-core/main/en-us/
- Skills locales verificadas contra TYPO3 14.3.x: `.agents/skills/typo3-v14-reference/SKILL.md`, `.agents/skills/typo3-typoscript-ref/SKILL.md`, `.agents/skills/typo3-security/SKILL.md`
- Estado del repositorio: `composer.json`, `docs/03-architecture.md`, `docs/04-multisite.md`
