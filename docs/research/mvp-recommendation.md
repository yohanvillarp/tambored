# Priorización y hoja de ruta por fases — Cauce

- **Fecha de consulta:** 3 de diciembre de 2026 (actualizado por cambio de estrategia de desarrollo)
- **Criterio de planificación:** Sin restricción de fecha límite artificial. El orden de implementación se define estrictamente por **dependencias técnicas, calidad de implementación, mantenibilidad, seguridad, experiencia de usuario, aprovechamiento nativo de TYPO3, innovación con IA, reutilización entre portales y valor funcional**.
- **Principio rector:** El primer bloque integrado («Fase 1 — Núcleo integrado») es el cimiento funcional sobre el que crecen SAM 3.1, procesamiento documental PDF, transcripción de voz, interfaces generativas y los siete portales completos. No se implementa nada de forma superficial ni se descartan capacidades por prisa.

---

## 1. Matriz de priorización técnica y funcional

Escala: **Alto (A)**, **Medio (M)**, **Bajo (B)**.

| Funcionalidad | Valor funcional | Uso real TYPO3 | Uso real Muse | Complejidad | Dependencias técnicas | Coste API | Reutilización | Fase asignada |
|---|---|---|---|---|---|---|---|---|
| **Núcleo de reportes e intervenciones (`cauce_reports` + FAL privado/público + TCA + moderación)** | A | A | — | M | Base TYPO3 14.3 + `platform.php` 8.4 | $0 | A (`participa`, `ambiente`, `transparencia`) | **Fase 1** |
| **Cliente centralizado de IA (`cauce_ai`: `RequestFactory`, `RateLimiterFactory`, caché SHA-256, auditoría, fallback)** | A | A | A | M | Clave Meta + prueba controlada | Muy bajo | A (todos los portales con IA) | **Fase 1** |
| **Clasificación multimodal de fotografía (`muse-spark-1.3` + Structured Output `strict: true`)** | A | M | A | M | `cauce_ai` + `cauce_reports` | ~$0.002/foto | A (`participa`, `ambiente`) | **Fase 1** |
| **Mapa interactivo Leaflet + GeoJSON + detección determinista de duplicados (Haversine)** | A | M (PSR-15) | — | M | `cauce_reports` | $0 | A (`participa`, `ambiente`, `transparencia`) | **Fase 1** |
| **Intervenciones, comparador visual antes/después e indicadores deterministas + trazabilidad** | A | A (`QueryBuilder`, FAL) | — | B-M | `cauce_reports` | $0 | A (`participa`, `transparencia`, `tambopata`) | **Fase 1** |
| **Comunicados institucionales (`georgringer/news` ^14.1) + borrador asistido en backend** | A | A (`EXT:news`, Workspaces) | M | B-M | `cauce_reports` + `cauce_ai` | Muy bajo | A (`tambopata`, `ambiente`) | **Fase 1** |
| **Sistema de diseño compartido (Site Sets/Settings + Vite 7 + TypeScript + WCAG 2.1 AA)** | A | A (Site Sets, Fluid) | — | M | `tambored_sitepackage` | $0 | A (los 7 portales) | **Fase 1** |
| **Procesamiento documental PDF en `transparencia` (`muse-spark-1.3` + citas verificables por página)** | A | A (FAL + registro revisable) | A | M | `cauce_ai` + FAL | Bajo (1 vez/PDF) | M (`transparencia`, `ambiente`) | **Fase 2** |
| **Segmentación visual con SAM 3.1 (`sam-3.1` + `@meta-sam/parser` sobre SVG/Canvas)** | A | M | A (`sam-3.1`) | M-A | `cauce_ai` + `cauce_reports` + Vite/TS | $0.0025/img | A (`participa`, `ambiente`) | **Fase 2** |
| **Reportes mediante voz (`muse-voice-transcribe-1.0` vía HTTP multipart + `MediaRecorder`)** | A | M | A | M | `cauce_ai` + HTTPS | $0.18/hora | A (`participa`, `servicios`) | **Fase 2** |
| **Bloques editoriales reutilizables (`friendsoftypo3/content-blocks` ^2.4.10)** | A | A (Content Blocks) | — | B-M | `platform.php` 8.4 | $0 | A (los 7 portales) | **Fase 2** |
| **Navegación por intención + interfaz generativa acotada + trámites estructurados (`servicios`)** | A | A (registros + plugins) | A (Tool Use) | A | `cauce_ai` + `content-blocks` + catálogo | Bajo | M (`servicios`, `cauce`) | **Fase 3** |
| **Catálogo turístico, itinerarios grounded en CMS y localización (`turismo`)** | M-A | A (l10n + registros) | M-A (Tool Use) | M | `cauce_ai` + catálogo turístico | Bajo | M (`turismo`) | **Fase 3** |
| **Módulo backend dedicado de moderación + Dashboard widgets + `be_groups` por portal** | A | A (Backend Modules) | — | M | `cauce_reports` | $0 | A (gobernanza multi-área) | **Fase 2–3** |
| **Suite de pruebas (PHPUnit + Playwright), hardening y despliegue reproducible en Azure + Caddy 2** | A | A | — | M | `deploy/` corregido + Azure/DNS | Infra VM | A | **Transversal (desde Fase 1)** |

---

## 2. Arquitectura por fases basada en dependencias técnicas

### Fase 1 — Núcleo integrado y cimientos de calidad
Construye el circuito ciudadano completo de punta a punta con estándares de producción (sin atajos temporales):
1. **Alineación técnica base:** Corregir `config.platform.php` a `8.4.0`, corregir `deploy/` (`.dockerignore`, `additional.production.php`, `reverseProxyIP`/`SSL`, `trustedHostsPattern` exacto, digests) e incorporar pipeline frontend limpio (**Vite 7 + TypeScript** según `typo3-vite`).
2. **Sistema visual compartido:** Tokens CSS amazónicos/editoriales, Site Settings por portal (`--portal-accent`), accesibilidad WCAG 2.1 AA y navegación unificada entre los 7 portales.
3. **`packages/cauce_ai`:** Cliente HTTP centralizado sobre `RequestFactory`, `RateLimiterFactory`, validación estricta de esquemas JSON, caché SHA-256, bitácora sin PII y fallback manual transparente.
4. **`packages/cauce_reports`:** Modelo de dominio compartido por `participa` y `ambiente` (`scope`), almacenamiento FAL privado para evidencias sin moderar (re-codificadas sin EXIF), clasificación multimodal con `muse-spark-1.3`, mapa Leaflet + GeoJSON, detección determinista de duplicados (Haversine), registro de intervenciones con comparador antes/después e indicadores deterministas + trazabilidad en `transparencia`.
5. **Portal institucional (`tambopata`):** Incorporar `georgringer/news` (`^14.1`) para comunicados y noticias, conectado al borrador asistido opcional desde intervenciones reales y al flujo de Workspaces existente.

### Fase 2 — Capacidades multimodales avanzadas y contenido estructurado
Una vez estabilizados `cauce_ai` y `cauce_reports`, se construyen las capacidades diferenciadoras con profundidad real:
1. **Análisis documental PDF (`transparencia`):** Extracción estructurada con `muse-spark-1.3` (`type: "file"`), citas verificables por página (`#page=N`), revisión editorial en backend antes de publicar y enlace permanente al PDF original en FAL.
2. **Segmentación visual SAM 3.1 (`participa` y `ambiente`):** Integración con `POST /v1/responses` (`sam-3.1`) y decodificación de cajas y máscaras mediante `@meta-sam/parser` en frontend TypeScript (overlay interactivo toggleable, nunca presentando dimensiones físicas inventadas).
3. **Transcripción de voz (`participa`):** Captura con `MediaRecorder` en navegador y transcripción en español vía `muse-voice-transcribe-1.0` (`POST /v1/asr/transcribe` desde servidor PHP) para asistir el llenado del reporte.
4. **Contenido estructurado y gobernanza backend:** Incorporar `friendsoftypo3/content-blocks` (`^2.4.10`), configurar `be_groups` aislados por portal, añadir widgets nativos en `EXT:dashboard` y módulo backend dedicado para moderación y seguimiento de incidencias.

### Fase 3 — Experiencias inteligentes en Servicios, Turismo y Ambiente
1. **`servicios`:** Catálogo estructurado de trámites administrado en TYPO3 + barra de navegación por intención con `muse-spark-1.3` + Function Calling de solo lectura que ensambla una **interfaz generativa acotada** a una lista blanca de componentes (sin inventar requisitos legales ni horarios).
2. **`turismo`:** Catálogo de atractivos de Madre de Dios en TYPO3 + generador de itinerarios basado estrictamente en registros publicados + soporte multi-idioma nativo de TYPO3 (`es_PE` / `en_US`).
3. **`ambiente`:** Capas temáticas en Leaflet (residuos, inundaciones, áreas verdes), reportes ambientales avanzados y biblioteca documental ambiental en FAL.

### Transversal — Calidad, seguridad, pruebas y producción
- Migración de `WorkspaceStageTransitionGuard` desde hook legado `processCmdmapClass` a evento PSR-14.
- Pruebas funcionales PHPUnit (`typo3-testing`) para `cauce_ai`, `cauce_reports` y `tambored:sites:ensure`, más pruebas E2E de navegador (`typo3-playwright`) para el flujo ciudadano y los 7 hosts.
- Despliegue en Azure VM con Docker Compose + **Caddy 2** (HTTPS automático para los 7 subdominios anidados bajo `cauce.nikelyh.com`) sin pérdida de datos ni volúmenes.

---

## 3. Decisiones que requieren intervención humana

1. **Acceso y prueba controlada de Meta Model API:** Confirmar disponibilidad de cuenta en `dev.meta.ai` y autorizar pruebas controladas (con coste mínimo acotado) sobre `muse-spark-1.3`, `sam-3.1` y `muse-voice-transcribe-1.0` usando únicamente datos ficticios en Standard Mode.
2. **Aprobación de identidad visual:** Validar la dirección visual amazónica/editorial propuesta en [design-direction.md](file:///home/nikelyh/projects/tambored/docs/research/design-direction.md) antes de construir los componentes definitivos.
3. **Infraestructura real en Azure y DNS:** Autorizar cuando corresponda la creación/configuración de la VM en Azure, los registros DNS de los 7 subdominios y Caddy 2 como proxy HTTPS.
4. **Instalación de dependencias Composer clave:** Confirmar la incorporación de `georgringer/news` (`^14.1`), `friendsoftypo3/content-blocks` (`^2.4.10`) y el ajuste de `config.platform.php` de `8.2.0` a `8.4.0`.
