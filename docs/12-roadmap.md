# Hoja de ruta

La auditoría de partida es del 3 de diciembre de 2026. El orden siguiente no depende de una fecha de presentación.

Los siete sitios y sus árboles ya existen en DDEV. Las portadas tienen bloques nativos en TYPO3 y el catálogo de cada portal consume sus registros funcionales. Queda por verificar el recorrido editorial completo y el contenido residual. El detalle está en [11-editorial-inventory.md](11-editorial-inventory.md).

## Coordinación activa

El [corte de culminación funcional](14-culminacion-funcional.md) registra cambios aplicados y comprobaciones de edición, seguimiento ciudadano, páginas e IA.

- Transparencia conserva sus componentes de Layout y separa la portada, el análisis de indicadores y la biblioteca. El cálculo operativo se comparte entre portales. Las simulaciones y fuentes oficiales se consultan por separado. El cambio usa los registros publicados y no requiere migrar contenido ni volver a importar conjuntos de datos.
- El buscador global descubre herramientas publicadas en Layout. Los formularios, mapas, planificadores y el seguimiento pueden aparecer junto a guías, fichas y documentos. El [contrato HTTP](contracts/reports.md#consulta-pública-compartida) describe cómo se priorizan los destinos de acción.
- La misma búsqueda permite limitar los resultados al sitio actual. Los comunicados y las incidencias públicas conservan destinos separados para leer el comunicado o seleccionar el caso en el mapa.
- La composición de Participación concentra el reporte y el seguimiento en la portada, el mapa en `/mapa` y las seis etapas, la privacidad y el comparador en `/como-participar`. La [guía de despliegue](09-deployment.md) incluye la migración de Layout.

- Culminación territorial en DDEV con cinco páginas interiores, nueve fichas turísticas, nueve guías de Servicios y cabeceras compactas para Participación y Servicios. Las fuentes y pasos de instalación quedaron en el [inventario editorial](11-editorial-inventory.md#culminación-territorial).

- Codex publicó en DDEV tres PDF de referencia en el repositorio de Transparencia con `cauce:documents:seed-reference`. Las descargas devolvieron HTTP 200 y Poppler confirmó las once citas en su página. La segunda ejecución no cambió registros. El [contrato HTTP](contracts/reports.md) conserva los campos del buscador y comparador de Antigravity.
- Codex instaló en DDEV cuatro casos ambientales y uno vial, todos simulados, y publicó tres comunicados enlazados. La segunda ejecución de `cauce:reports:seed-reference` no añadió registros. Antigravity puede consumir `?scope=ambiente`, `indicators.ambiente` y los campos `summary` y `updatedAt` según el [contrato HTTP](contracts/reports.md). Los cambios de plantillas, estilos y TypeScript siguen a cargo de Antigravity.
- Codex aplicó el posicionamiento corporativo en DDEV mediante DataHandler y actualizó semillas, Site Settings, prompts y documentación. El cambio compartido con Antigravity se limitó al texto del encabezado, pie y etiquetas XLIFF. El aviso legal conserva el UID 203 y su URL histórica.
- Codex aplicó el esquema, activó las membresías de los editores y separó la moderación de reportes de la publicación de comunicados. Las cuentas nuevas de Revisión y Publicación esperan la configuración de contraseñas. El detalle está en [el inventario editorial](11-editorial-inventory.md#semilla-y-permisos-editoriales).
- La integración visual de los CTypes utiliza las plantillas Fluid, TypeScript, CSS, Kori, Motion y los artefactos de Vite. La coordinación actual sigue la modalidad de [AGENTS.md](../AGENTS.md).
- Los cambios de payload de catálogo o publicación se registran en [los contratos](contracts/README.md) antes de ajustar frontend y backend.
- El modelo de agenda y publicaciones ya alimenta la portada de Tambopata a través del Site Set. Antigravity puede conectar el parcial al [contrato de Tambopata](contracts/tambopata-editorial.md).
- Participación distingue una respuesta válida de SAM sin coincidencias de un fallo de segmentación.
- Voz, PDF y orientación de trámites están integrados y tienen pruebas con transporte simulado. Los contratos están en [reports.md](contracts/reports.md) y [ai.md](contracts/ai.md).
- Codex retiró las postales de Turismo en `TurismoHome.fluid.html`, `turismo.ts`, `main.css` y los artefactos de Vite. En DDEV, la portada conserva el catálogo, el mapa y el planificador, y la antigua ruta de generación devuelve 404.

## Decisiones confirmadas

- DDEV no se reconfigura otra vez para los hostnames que ya resuelve.
- No se accede a Azure sin autorización.
- El primer conjunto integrado es el reporte de un bache y su consecuencia editorial, descrito en [02-requirements.md](02-requirements.md). Después siguen el resto de portales y las capacidades de IA de la visión.

## Hechos que ordenan el trabajo

1. Los siete sitios locales resuelven por HTTPS con `Development/Local`.
2. `tambored:sites:ensure` crea los árboles iniciales y `tambored:editorial:seed` instala los bloques de partida. TYPO3 conserva las ediciones posteriores.
3. Hay pruebas de dominio, IA y semilla editorial. GitHub Actions valida Composer y la imagen de producción sigue pendiente de construcción.
4. El cliente común admite clasificación, extracción y borradores de comunicados mediante el proveedor configurado. Las pruebas de esta fase usan clientes simulados.

## Hecho en esta fase

1. Skills revisadas en `.agents/skills/` y compartidas entre Codex y Antigravity.
2. Commits locales de hostnames, HTTPS, workspaces y el guardia de etapas. Sin push.
3. Contexto `Development/Local` comprobado en CLI y en la web.
4. Respaldo `var/backups/pre-cauce-sites-2026-12-03.sql.gz`.
5. Siete sitios, árboles idempotentes y retirada de la configuración pública de TamboRed y Camino.
6. Borrador de Compose y workflow que solo valida Composer. Azure no se ha tocado.

## Orden siguiente

Cada bloque espera al anterior cuando consume sus registros. Dentro de un bloque, la calidad y la seguridad mandan sobre el número de pantallas.

1. Cliente de IA único: esquema, tiempos, reintentos, registro, tope de uso y degradación. Una prueba con imagen ficticia, cuando haya autorización para usar la clave.
2. `cauce_reports`: alta confirmada, clasificación asistida, moderación, mapa, estados e historial. Participación y ambiente leen el mismo modelo.
3. Intervención, comparación de evidencias e indicador de transparencia calculado en PHP.
4. Comunicado institucional revisado por un editor, con borrador asistido.
5. Documentos de transparencia con el archivo original y extracción citada.
6. SAM 3.1 como superposición orientativa, sin medidas físicas.
7. Voz, orientación a partir de las fichas de trámites y planificación de itinerarios con el catálogo turístico de TYPO3.
8. Permisos de editor para los árboles nuevos y, si el comunicado lo necesita, los workspaces ya existentes.
9. Pruebas del recorrido y endurecimiento del despliegue descrito en [09-deployment.md](09-deployment.md). El arranque en Azure espera autorización, digest de imágenes y certificado.

El renombre de `tambored_sitepackage` se hace cuando deje de arrastrar identificadores de sitio, no como un reemplazo masivo de textos.

## Dependencias pendientes

- Decisión de infraestructura: región, tamaño, créditos, proxy y certificado para nombres de dos niveles bajo `cauce.nikelyh.com`.
- Autorización explícita antes de leer o configurar una clave de Meta, y antes de tocar Azure.

## Riesgos

- Un despliegue que importe la base local encima de producción borraría datos reales del servidor.
- Conectar SAM, voz o PDF sin el cliente común repetiría credenciales, timeouts y registros en cada portal.
- El guardia de etapas revierte un salto después de aplicarlo. Conviene un rechazo previo antes de apoyarse en él para la publicación.

## Preguntas abiertas

- ¿Quién ejecuta DNS y la VM cuando el despliegue esté listo para salir de local?

## Coordinación anterior

- **Antigravity (frontend / editorial):** consolidada la identidad corporativa e institucional no comercial de Cauce en TYPO3, flujo guiado de 3 secciones y buscador de lugares en Participación, y pobladas 4 categorías nativas (`sys_category`), 3 publicaciones (con FAL) y 3 actividades de agenda en Tambopata (`tx_tamboredsitepackage_activity`, `pid=9`) con filtrado dinámico por categoría en `TambopataHome`.
- **Coordinación pendiente con Codex (backend / TYPO3):** actualizar `AGENTS.md` con el propósito institucional no comercial, evaluar incorporar `/lineas-de-actuacion` y los registros iniciales de `tx_tamboredsitepackage_activity` en comandos de inicialización para instalaciones limpias, y activar la siguiente capacidad real de IA (Opción B: `audio.transcribe` o `document.extract`).
