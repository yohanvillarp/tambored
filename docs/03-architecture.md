# Arquitectura

## Decisiones confirmadas

- Una instalación TYPO3 conserva el CMS, el renderizado, la edición, los archivos, los permisos y la administración.
- No se modifica el núcleo ni `vendor/`.
- La arquitectura histórica de [ARCHITECTURE.md](ARCHITECTURE.md) ya fijó el monolito modular y el rechazo de microservicios innecesarios. Eso se mantiene.
- El site package actual, `tambored/sitepackage`, sigue siendo la base visual. Su clave y su namespace no se han renombrado. El comando `tambored:sites:ensure` vive ahí porque es el mecanismo reproducible de los árboles, no un módulo de negocio. El set depende de `typo3/fluid-styled-content` y `typo3/fluid-styled-content-css`.
- No hay `sys_template` en la base. La presentación sale de Site Sets, que es el mecanismo actual de TYPO3 14.
- El tema `typo3/theme-camino` v14.3.12 permanece instalado hasta una decisión de retiro. No es la identidad de Cauce.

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
| `cauce_reports` | Primer paquete nuevo, cuando empiece el flujo del reporte. Ahí viven el modelo, la moderación y la consulta del mapa. |
| `cauce_ai` | Se crea cuando exista un cliente HTTP real, no antes. Ningún portal llama al proveedor por su cuenta. |
| `cauce_documents`, `cauce_services`, `cauce_core` | No se crean vacíos. Documentos simples pueden usar FAL y páginas. Un paquete aparece cuando la lógica ya no cabe en el site package ni en reportes. |

El frontend de páginas sigue en Fluid. El CSS actual es `packages/tambored_sitepackage/Resources/Public/Css/main.css`. TypeScript, Tailwind, Vite o un componente React se justifican solo para una interfaz que Fluid no cubra bien, como el mapa y la confirmación del reporte. El sitio no se convierte en una aplicación React separada.

### Integración de IA

Proveedor previsto: Meta Model API. Base documentada: `https://api.meta.ai/v1`. Referencia leída el 3 de diciembre de 2026: [Meta Model API overview](https://dev.meta.ai/docs/overview).

El cliente, si se construye, concentra configuración de modelos, esquema JSON, tiempos de espera, reintentos limitados, registro de la operación, tope de uso y una respuesta degradada cuando el proveedor falla. El navegador nunca recibe la clave. Las herramientas que el modelo pueda invocar son funciones del servidor, con una lista cerrada. El texto de la ciudadanía se trata como datos, no como instrucciones del sistema.

Estados de capacidad:

| Capacidad | Estado el 3 de diciembre de 2026 |
|---|---|
| Muse Spark, salida estructurada y tool calling | Documentados por Meta. No hay prueba con esta cuenta. |
| Comprensión de imagen | Documentada. No probada aquí. Es la candidata del reporte. |
| Análisis de PDF y de vídeo | Documentados como comprensión de archivos. Fuera del mínimo del lunes. |
| SAM 3.1 (`sam-3.1`) | Documentado para cajas y máscaras. No mide dimensiones. Fuera del mínimo. |
| Muse Voice Transcribe | Documentado. Fuera del mínimo. |
| Muse Image | Documentado. Fuera del mínimo. |
| Search grounding | Documentado. Sin un caso que lo necesite en la demo. |
| Muse Wonder, Muse Ember, Muse Spark Open, Muse Glimmer | Documentados. No forman parte del diseño de Cauce. |

Contributor mode aparece en la documentación como un modo más barato de Muse Spark. Esta auditoría no verificó si conserva entradas. No se usa hasta leer esa política. Tampoco se leyeron claves ni se hizo una llamada.

Si el modelo propone una categoría, el formulario la muestra como propuesta editable. El valor guardado es el que la persona confirma.

## Hallazgos verificados

- PHP de ejecución 8.4.28, restricción de `typo3/cms-core` `^8.2`, y `config.platform.php` de Composer fijado en `8.2.0`. El código actual corre en 8.4; Composer resuelve como si el runtime fuera 8.2.
- `ext_localconf.php` registra `WorkspaceStageTransitionGuard` en el hook `processCmdmapClass`, y ese hook todavía se invoca en `DataHandler` de 14.3.12. El guardia está en la caché de `ext_localconf`, así que esta instalación lo carga. Revierte un cambio de etapa con un `UPDATE` directo si un miembro no administrador intenta saltar etapas. No es una validación transaccional y no está en Git.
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

- ¿La clave de extensión debe seguir siendo `tambored_sitepackage` durante toda la presentación?
- ¿El borrador de comunicado lo guarda el editor como contenido oculto de TYPO3, o basta un texto mostrado en el backend para que lo copie al elemento de contenido?

## Referencias

- [Site package tutorial 14.3](https://docs.typo3.org/m/typo3/tutorial-sitepackage/14.3/en-us/)
- [TYPO3 Explained 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/)
- [Getting Started 14.3](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/)
- [Base variants 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/SiteHandling/BaseVariants.html)
- [Application context 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/SystemSettings/ApplicationContext/Index.html)
- [Meta Model API overview](https://dev.meta.ai/docs/overview)
