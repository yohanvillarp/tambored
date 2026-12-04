# Arquitectura

## Decisiones confirmadas

- Una instalación TYPO3 conserva el CMS, el renderizado, la edición, los archivos, los permisos y la administración.
- No se modifica el núcleo ni `vendor/`.
- La arquitectura histórica de [ARCHITECTURE.md](ARCHITECTURE.md) ya fijó el monolito modular y el rechazo de microservicios innecesarios. Eso se mantiene.
- El site package actual, `tambored/sitepackage`, sigue siendo la base visual. Su clave y su namespace no se han renombrado. El comando `tambored:sites:ensure` vive ahí porque es el mecanismo reproducible de los árboles, no un módulo de negocio. El set depende de `typo3/fluid-styled-content` y `typo3/fluid-styled-content-css`.
- No hay `sys_template` en la base. La presentación sale de Site Sets, que es el mecanismo actual de TYPO3 14.
- El tema `typo3/theme-camino` v14.3.12 permanece instalado hasta una decisión de retiro. No es la identidad de Cauce.

## Fuente editorial

TYPO3 es el CMS del contenido, no solo el enrutador. Fluid presenta, CSS define el sistema visual y Motion y TypeScript animan e interactúan. Esas capas no sustituyen el texto, la imagen ni el enlace que un editor debe poder cambiar. El diseño personalizado se conserva al mover el contenido.

| Qué | Dónde vive |
|---|---|
| Títulos, bajadas, secciones, imágenes y enlaces editoriales | Páginas y `tt_content`, con archivos en FAL |
| Variante real de un sitio: nombre corto, antetítulo, titular y bajada de portada, color | Site Settings `cauce.portal*` |
| Etiquetas fijas de interfaz, como «Publicar» o «Cerrar» | Archivos de traducción |
| Reportes, evidencias, intervenciones, comunicados, categorías y territorios | Tablas de `cauce_reports` |
| Indicadores | Cálculo sobre esos registros, nunca un número escrito en la plantilla |
| Trámites, atractivos y documentos de muestra | Registros editables. La semilla PHP solo crea la primera versión y no la reescribe si el editor ya la cambió |

El inventario de lo que hoy está fijo, lo que ya sale de un registro y lo que ya está en `tt_content` está en [11-editorial-inventory.md](11-editorial-inventory.md). El 4 de diciembre de 2026 las portadas de Cauce, Participación, Transparencia, Servicios y Turismo no tenían ningún elemento visible. Tambopata y Ambiente tenían uno cada una, y no es el contenido que el visitante ve en la portada.

## Propuesta — responsabilidades

TYPO3 sigue siendo dueño de páginas, contenido editorial, archivos FAL, usuarios de backend y publicación.

Un reporte ciudadano no es una página camuflada. Es un registro propio, con estado, ubicación, fotografías y área responsable. El backend lo edita mediante TCA. El frontend lo crea por una acción acotada, con validación y protección CSRF, escribiendo solo los campos previstos. DataHandler queda para el backend y para comandos de mantenimiento autorizados.

Participación y ambiente leen el mismo registro. El ámbito o la categoría distinguen un bache de un reporte de residuos.

Los documentos de transparencia viven en FAL. Un análisis posterior puede extraer datos, pero la pantalla muestra el archivo original y la cifra agregada se calcula en código.

Los trámites y los atractivos, cuando existan, son contenido estructurado administrado en TYPO3. Un modelo puede ayudar a redactar o a orientar; no es la fuente del requisito o del horario.

### Paquetes

| Paquete | Decisión de esta fase |
|---|---|
| `tambored_sitepackage` | Se conserva. Cambiar su clave ahora rompe `config/sites/*/config.yaml` y el set `tambored/sitepackage`. La identidad visual puede decir Cauce antes de renombrar el paquete. |
| `cauce_reports` | Dominio compartido de territorios, reportes, evidencias, historial, intervenciones e indicadores. Los contratos están en `docs/contracts/`. |
| `cauce_ai` | Cliente único. Hoy corre en modo simulado. La llamada real espera autorización y una clave de servidor. |
| `cauce_documents`, `cauce_services`, `cauce_core` | No se crean vacíos. Documentos simples pueden usar FAL y páginas. Un paquete aparece cuando la lógica ya no cabe en el site package ni en reportes. |

El frontend de páginas sigue en Fluid. El CSS actual es `packages/tambored_sitepackage/Resources/Public/Css/main.css`. TypeScript, Tailwind, Vite o un componente React se justifican solo para una interfaz que Fluid no cubra bien, como el mapa y la confirmación del reporte. El sitio no se convierte en una aplicación React separada.

### Integración de IA

Proveedor previsto: Meta Model API. Base documentada: `https://api.meta.ai/v1`. Referencia leída el 3 de diciembre de 2026: [Meta Model API overview](https://dev.meta.ai/docs/overview).

El cliente, si se construye, concentra configuración de modelos, esquema JSON, tiempos de espera, reintentos limitados, registro de la operación, tope de uso y una respuesta degradada cuando el proveedor falla. El navegador nunca recibe la clave. Las herramientas que el modelo pueda invocar son funciones del servidor, con una lista cerrada. El texto de la ciudadanía se trata como datos, no como instrucciones del sistema.

Estados de capacidad:

| Capacidad | Estado el 3 de diciembre de 2026 |
|---|---|
| Muse Spark, salida estructurada y tool calling | Documentados por Meta. No hay prueba con esta cuenta. Base del cliente común. |
| Comprensión de imagen | Documentada. No probada aquí. Alimenta la clasificación del reporte. |
| Análisis de PDF y de vídeo | Documentados. Parte de la visión documental y de la comparación de evidencias. |
| SAM 3.1 (`sam-3.1`) | Documentado para cajas y máscaras. No mide dimensiones. Parte de la visión del reporte. |
| Muse Voice Transcribe | Documentado. Parte de la visión de participación y de servicios. |
| Muse Image | Documentado. Parte de la visión turística, para postales a partir de contenido existente. |
| Search grounding | Documentado. Se usa cuando una respuesta deba citar una fuente externa comprobable. |
| Muse Wonder, Muse Ember, Muse Spark Open, Muse Glimmer | Documentados como modelos del mismo proveedor. La elección de modelo es técnica y se hace al construir el cliente; no sustituye las capacidades de producto de la tabla. |

Contributor mode aparece en la documentación como un modo más barato de Muse Spark. Esta auditoría no verificó si conserva entradas. No se usa hasta leer esa política. Tampoco se leyeron claves ni se hizo una llamada.

Si el modelo propone una categoría, el formulario la muestra como propuesta editable. El valor guardado es el que la persona confirma.

## Hallazgos verificados

- PHP de ejecución 8.4.28, restricción de `typo3/cms-core` `^8.2`, y `config.platform.php` de Composer fijado en `8.2.0`. El código actual corre en 8.4; Composer resuelve como si el runtime fuera 8.2.
- `ext_localconf.php` registra `WorkspaceStageTransitionGuard` en el hook `processCmdmapClass`, y ese hook todavía se invoca en `DataHandler` de 14.3.12. Revierte un cambio de etapa con un `UPDATE` directo si un miembro no administrador intenta saltar etapas. No es una validación previa.
- Hay dos workspaces editoriales y dos grupos de editores no administradores. Sirven al flujo de revisión de contenido ya probado en TamboRed. No obligan a que el reporte ciudadano use workspaces.

## Dependencias pendientes

- Aprobación para crear `cauce_reports` como primer paquete de negocio.
- Prueba autorizada de una imagen ficticia contra el modelo de visión, antes de diseñarlo como dependencia obligatoria.
- Elección de procesador de imágenes de producción. En local, `settings.php` declara GraphicsMagick y `additional.php` lo sustituye por ImageMagick mientras `IS_DDEV_PROJECT` es verdadero.

## Riesgos

- Renombrar el site package, las clases `TamboRed\Sitepackage` y los identificadores de sitio en el mismo cambio mezcla identidad visual con una migración de configuración.
- Copiar `additional.php` a producción dejaría `displayErrors` activo, `devIPmask` en `*` y `trustedHostsPattern` en `.*.*`.
- Un prompt injection en la descripción de un reporte no debe poder publicar, cambiar un estado o leer otros expedientes. El modelo no recibe herramientas de escritura.

## Preguntas abiertas

- ¿La clave de extensión debe seguir siendo `tambored_sitepackage` mientras los sitios dependan de ese set?
- ¿El borrador de comunicado lo guarda el editor como contenido oculto de TYPO3, o basta un texto mostrado en el backend para que lo copie al elemento de contenido?

## Referencias

- [Site package tutorial 14.3](https://docs.typo3.org/m/typo3/tutorial-sitepackage/14.3/en-us/)
- [TYPO3 Explained 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/)
- [Getting Started 14.3](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/)
- [Base variants 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/SiteHandling/BaseVariants.html)
- [Application context 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/SystemSettings/ApplicationContext/Index.html)
- [Meta Model API overview](https://dev.meta.ai/docs/overview)
