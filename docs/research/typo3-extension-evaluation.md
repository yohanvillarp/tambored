# Evaluación de extensiones TYPO3 v14.3 para Cauce

- **Fecha de consulta:** 3 de diciembre de 2026
- **Objetivo:** Evaluar extensiones reales y compatibles con TYPO3 14.3.12 para noticias, contenido estructurado, eventos, formularios, mapas/geolocalización, búsqueda, gestión documental e IA, determinando cuáles aportan calidad, mantenibilidad y aprovechamiento nativo frente a código propio.
- **Criterio estricto:** Solo se recomiendan extensiones con compatibilidad verificada para TYPO3 14.3 LTS en TER/Packagist, mantenimiento activo y encaje arquitectónico limpio.

---

## 1. Tabla comparativa de extensiones evaluadas

| Categoría | Extensión / Paquete Composer | Versión v14.3 | Licencia | Mantenimiento | Veredicto para Cauce |
|---|---|---|---|---|---|
| **Noticias y comunicados** | `georgringer/news` (`EXT:news`) | `^14.1` (compatible v13/v14) | GPL-2.0-or-later | Muy activo (estándar de facto) | **RECOMENDADA (P0)** para portal institucional `tambopata` (comunicados, noticias, filtros, RSS, detalle). |
| **Contenido estructurado** | `friendsoftypo3/content-blocks` | `^2.4.10` (requiere `cms-core ^14.3.7`) | GPL-2.0-or-later | Muy activo (Content Types Team) | **RECOMENDADA (Fase 2):** Estándar moderno de TYPO3 para definir bloques reutilizables (trámites, atractivos, fichas de documentos, tarjetas de indicadores) por YAML con TCA y migraciones limpias. |
| **Formularios** | `typo3/cms-form` (Core) | `^14.3` (ya instalada) | GPL-2.0-or-later | Core TYPO3 | **USAR NATIVA** para formularios editoriales simples. **NO** para el reporte ciudadano con IA. |
| **Formularios (alternativa)** | `in2code/powermail` | v13.4 en TER; v14 vía EAP | GPL-2.0-or-later | Activo (con EAP comercial para v14) | **DESCARTADA:** No tiene liberación estándar abierta verificada para v14.3 y duplica `cms-form`. |
| **Mapas (Leaflet / OSM)** | `jweiland/maps2` (`^13.2`) / `joachimruhs/myleaflet` (`^2.3`) | Compatibles v14.3 | GPL-2.0-or-later | Activos | **NO USAR PARA REPORTES:** Están pensadas para POIs/direcciones (`tt_address`), no para captura interactiva de incidencias con filtros por estado, moderación y GeoJSON propio. Mejor **Leaflet.js + OpenStreetMap directo** dentro de `cauce_reports`. |
| **Directorios / Contactos** | `friendsoftypo3/tt-address` | `^10.0.1` (v13.4 / v14.3) | GPL-2.0-or-later | Activo (FriendsOfTYPO3) | **EVALUAR EN FASE 3:** Útil cuando se implemente un directorio institucional extenso en `tambopata` o puntos de atención en `servicios`. |
| **Eventos / Agenda** | `derhansen/sf_event_mgt` (`^9.0`) / `lochmueller/calendarize` (`^15.1`) | Compatibles v14.3 | GPL-2.0-or-later | Activos | **EVALUAR EN FASE 2–3:** `calendarize` (^15.1) o `sf_event_mgt` (^9.0) son viables cuando se implemente la agenda municipal completa en `tambopata` o eventos turísticos. |
| **Búsqueda** | `typo3/cms-indexed-search` (Core) vs `tpwd/ke_search` (`^7.5`) | Ambas compatibles v14.3 | GPL-2.0-or-later | Core / Activo | **ESCALONADA:** Iniciar con `cms-indexed-search` (nativo con Site Set) y migrar a `ke_search` (^7.5) cuando se requiera búsqueda facetada sobre PDFs y catálogos. |
| **Descarga segura de documentos** | `bitmotion/secure-downloads` (`^14.x`) vs `beechit/fal-securedownload` (`6.0.x` en v13) | `secure_downloads` sí v14; `fal_securedownload` en v13 | GPL-2.0-or-later | `secure_downloads` activo en v14 | **OPCIONAL (Fase 2):** Para evidencias sin moderar basta un FAL Storage no público (`is_public = 0`) servido solo a backend/controlador autorizado; si se añaden documentos restringidos a usuarios frontend, usar `secure_downloads` ^14.x. |
| **Inteligencia Artificial** | `b13/aim`, `autodudes/ai-suite`, chatbots genéricos | Varias con soporte v14 | GPL / comercial mixto | Variado | **DESCARTADAS PARA EL NÚCLEO DE CAUCE:** Están orientadas a SEO/alt-text/traducción editorial con OpenAI/DeepL, no a flujos ciudadanos multimodales con Meta Muse (`muse-spark-1.3`, `sam-3.1`) ni structured output de dominio. Construir `cauce_ai` ligero y propio. |
| **URLs amigables (legacy)** | `dmitryd/typo3-realurl` | Abandonada (máx. v8.7) | GPL-2.0 | Abandonada | **PROHIBIDA:** TYPO3 14.3 resuelve routing y slugs de forma nativa en `config.yaml`. |

---

## 2. Análisis detallado de las recomendaciones clave (P0)

### 2.1. `georgringer/news` — Sí para el portal institucional `tambopata`
- **Repositorio:** `https://github.com/georgringer/news` (`composer require georgringer/news:^14.1`)
- **Qué resuelve inmediatamente:** Comunicados institucionales, noticias municipales, fechas de publicación, categorías, imágenes FAL, listado en portada y vista de detalle con slugs nativos.
- **Por qué conviene frente a desarrollo propio:** Evita reinventar listados, paginación, categorías, detalle SEO, RSS y vistas de comunicados, permitiendo concentrar el esfuerzo en el dominio único de Cauce. Con `EXT:news`, se puede enlazar una intervención resuelta con un comunicado publicado (incluso generando el borrador con Muse como registro oculto en `tx_news_domain_model_news` para revisión editorial).
- **Riesgo y mitigación:** Añade tablas y plantillas Fluid propias. Sobreescribir únicamente 2–3 parciales mínimos (`List/Item.html`, `Detail.html`) dentro de `tambored_sitepackage` usando el estilo de Cauce.

### 2.2. Mapas, geolocalización y evidencias fotográficas (P0.7) — Solución propia ligera con Leaflet + OpenStreetMap
- **Por qué NO usar `maps2` ni `myleaflet` para `participa`:**
  - `maps2` introduce su propia tabla `tx_maps2_domain_model_poicollection` y acoplamiento de TCA pensados para ubicaciones editoriales estáticas.
  - En Cauce, el ciudadano debe **colocar o ajustar un pin en el mapa** (con fallback manual si niega `navigator.geolocation`), el backend modera el reporte y el mapa público consume un **endpoint JSON/GeoJSON filtrado** por estado (`publicado`, `en_intervencion`, `resuelto`), ámbito (`participacion`, `ambiente`) y categoría.
- **Stack recomendado para mapas y geolocalización:**
  - **Librería frontend:** **Leaflet 1.9.x** + **Leaflet.markercluster** (open-source BSD-2-Clause, sin clave API, ~42 KB gzipped, funciona perfecto en móvil).
  - **Tiles base:** OpenStreetMap estándar (`tile.openstreetmap.org`, con atribución obligatoria `© OpenStreetMap contributors`) o Carto Positron/Voyager para estética más limpia y legible; **centrado por defecto en Puerto Maldonado (`-12.5933, -69.1891`, zoom 14)** y acotado a un bounding box de Madre de Dios para evitar reportes en coordenadas absurdas.
  - **Geolocalización híbrida:** Botón opcional «Usar mi ubicación» (`navigator.geolocation.getCurrentPosition`, requiere HTTPS — ya disponible en DDEV y producción) **siempre acompañado** de selección manual arrastrando el marcador sobre el mapa.
  - **Geocodificación inversa opcional:** Nominatim solo bajo petición explícita y con caché/throttling (límite 1 req/s), o mejor aún: **no depender de geocodificador externo en el MVP** y permitir que el ciudadano escriba una referencia textual breve (ej. «Av. León Velarde cuadra 4»).
  - **Detección de duplicados sin PostGIS:** En MariaDB 11.8, una consulta con bounding box (`lat BETWEEN ... AND ...`) + fórmula de Haversine en PHP/SQL sobre reportes abiertos de los últimos 30 días en un radio de 50–100 metros resuelve la alerta de posibles duplicados en <5 ms sin dependencias GIS pesadas.
- **Gestión de evidencias fotográficas (FAL):**
  - Almacenar las fotos en un **FAL Storage privado** (`public = false`, p. ej. `var/storage/reports_private/`) mientras el reporte esté en estado `pendiente_moderacion`.
  - Al aprobar el moderador, mover o publicar una versión **procesada sin metadatos EXIF** en `public/fileadmin/cauce/reports/` (o servir mediante controlador seguro con caché).
  - Comparación antes/después: almacenar 2 relaciones FAL distintas en el registro del reporte (`evidence_before` y `evidence_after`), renderizadas en frontend con un control deslizante accesible (rango HTML nativo + CSS, <30 líneas de JS).

### 2.3. `friendsoftypo3/content-blocks` — Recomendado para Fase 2 (bloques reutilizables)
- **Repositorio:** `https://github.com/FriendsOfTYPO3/content-blocks`
- **Compatibilidad:** `v2.4.10+` requiere `typo3/cms-core ^14.3.7` (cumplimos con `14.3.12`).
- **Cuándo incorporarlo:** En cuanto se alinee `config.platform.php` a `8.4.0` y se definan los bloques editoriales reutilizables de los portales (tarjeta de indicador, ficha de documento PDF, bloque de trámite, ficha de atractivo turístico, banner de portal). Evita escribir TCA, `ext_tables.sql` y registro de CTypes manualmente, mejorando mantenibilidad a largo plazo.

---

## 3. Decisión concreta sobre paquetes por fase

| Fase / Acción | Paquete | Justificación técnica |
|---|---|---|
| **Fase 1 — Instalar** | `georgringer/news` (`^14.1`) | Resuelve comunicados e historial institucional de `tambopata` (y publicaciones de `ambiente`) con calidad de producción. |
| **Fase 1 — Construir propio** | `packages/cauce_reports` | Modelo de dominio propio (reporte, intervención, moderación, mapa Leaflet/GeoJSON, indicadores en PHP). Ninguna extensión del TER cubre este flujo. |
| **Fase 1 — Construir propio** | `packages/cauce_ai` | Cliente HTTP centralizado hacia Meta Model API (`RequestFactory` + `RateLimiterFactory` + structured output + SAM 3.1 + PDF + voz + fallback manual). |
| **Fase 2 — Instalar** | `friendsoftypo3/content-blocks` (`^2.4.10`) | Estándar declarativo para bloques editoriales reutilizables en los 7 portales. |
| **Fase 2–3 — Evaluar según necesidad** | `tpwd/ke_search` (`^7.5`), `lochmueller/calendarize` (`^15.1`), `friendsoftypo3/tt-address` (`^10.0`) | Incorporar únicamente cuando exista el catálogo/agenda real que los requiera. |
| **No instalar** | `powermail`, `maps2`, `myleaflet`, `ai_suite`, `realurl` | Redundantes frente al Core, desalineadas con el modelo de dominio interactivo o incompatibles/obsoletas. |

---

## 4. Fuentes consultadas (3 de diciembre de 2026)

- TYPO3 Extension Repository (TER): https://extensions.typo3.org/
- `georgringer/news` (v14.1+): https://extensions.typo3.org/extension/news
- `friendsoftypo3/content-blocks` (v2.4.10+): https://extensions.typo3.org/extension/content_blocks y `.agents/skills/typo3-v14-reference/SKILL.md`
- `tpwd/ke_search` (v7.5+), `jweiland/maps2` (v13.2+), `joachimruhs/myleaflet` (v2.3+), `derhansen/sf_event_mgt` (v9.0+), `lochmueller/calendarize` (v15.1+), `friendsoftypo3/tt-address` (v10.0+), `bitmotion/secure-downloads` (v14.x): https://extensions.typo3.org/
- `in2code/powermail` (v13.4 TER / v14 EAP): https://extensions.typo3.org/extension/powermail
