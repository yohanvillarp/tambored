# Auditoría del estado actual

Fecha: 3 de diciembre de 2026. Alcance: lectura del repositorio, de la configuración y de la base local. No se modificó código de aplicación, no se vació la base y no se llamó a ningún proveedor de IA ni a Azure.

Clasificación usada en el resto de `docs/`: decisión confirmada, propuesta, hallazgo verificado, dependencia pendiente, riesgo y pregunta abierta. Este informe reúne la evidencia.

## Método

- `git status`, `git diff` y `git log` en `/home/nikelyh/projects/tambored`.
- Lectura de `composer.json`, `composer.lock`, `package.json`, `.ddev/config.yaml`, los tres `config/sites/*/config.yaml`, el site package y `docs/ARCHITECTURE.md`.
- `ddev describe`, `ddev version` y comandos dentro del contenedor web.
- `ddev exec php vendor/bin/typo3` para versión, `site:list`, `site:show tambored`, `site:validate` y `site:sets:list`.
- Consultas `SELECT` de solo lectura con `ddev mysql`.
- `curl` e `openssl s_client` contra los hostnames locales.
- Documentación de TYPO3 14.3 y la página de visión general de Meta Model API, consultadas el mismo día.
- Metadatos del repositorio [dirnbauer/typo3-skills](https://github.com/dirnbauer/typo3-skills) en el commit indicado abajo. No se ejecutó `install.sh`.

## Git

Rama `main`, alineada con `origin/main` en el commit `1caf86f`. Remoto: `https://github.com/yohanvillarp/tambored.git`.

Historial visible:

| Commit | Asunto |
|---|---|
| `e179e24` | chore: initialize TamboRed TYPO3 project |
| `0b1ad5a` | docs: define TamboRed system architecture |
| `8b633e3` | refactor: extract reusable Fluid header and footer |
| `b161b27` | chore(git): configura Husky y Commitlint |
| `1caf86f` | chore(mantenimiento): normaliza Composer y configura el idioma peruano |

Cambios locales sin commit:

| Ruta | Qué cambia |
|---|---|
| `.ddev/config.yaml` | Añade los siete `additional_hostnames` de Cauce. |
| `composer.json` y `composer.lock` | Añaden `typo3/cms-workspaces` ^14.3, resuelto como v14.3.12. |
| `config/sites/tambored/config.yaml` | La base pasa de `http://tambored.ddev.site/` a `https://`. |
| `config/sites/ambiental/config.yaml` | La base pasa de `http://tambored.ddev.site/portal-ambiental/` a `https://`. |
| `packages/tambored_sitepackage/ext_localconf.php` | Sin seguimiento. Registra el guardia de etapas. |
| `packages/tambored_sitepackage/Classes/Hook/WorkspaceStageTransitionGuard.php` | Sin seguimiento. |
| `wget-log` | Sin seguimiento. Registro de una descarga de Cursor. No pertenece al producto. |

`git log` no muestra historia de `config/system/settings.php`: está ignorado. El directorio `--version/` no aparece en `git status` porque el ignore interno de su carpeta `_` oculta el esqueleto de Husky. Es un artefacto local, no una extensión.

No hay `.github/workflows` ni directorio `tests/`.

## Dependencias y plataforma

`composer.json` sigue llamándose `typo3/cms-base-distribution`. Exige el site package local, el conjunto habitual de system extensions de TYPO3 14.3, `typo3/cms-workspaces` en el árbol de trabajo y `typo3/theme-camino`.

`typo3/cms-core` requiere PHP `^8.2`. El runtime medido es PHP 8.4.28. `config.platform.php` y el override del lock están en `8.2.0`. Composer 2.11.2. Node.js 24.22.3 y npm 11.19.1 están dentro del contenedor; `package.json` solo declara Husky 9 y Commitlint 21.

`typo3/cms-indexed-search` no está instalado. El set de Camino lo declara como dependencia opcional.

El núcleo y el tema están en `vendor/` y no se modifican. `vendor/` está ignorado.

## DDEV y HTTPS

`ddev describe`: proyecto `tambored`, router Traefik, web OK, db OK, docroot `public`, performance mode `none`, xdebug desactivado. Imagen de base `ddev/ddev-dbserver-mariadb-11.8:v1.25.6`. Docker 29.10.0 sobre `wsl2-docker-ce`.

`.ddev/web-build/Dockerfile` solo añade la generación de `es_PE.UTF-8`. En el contenedor actual `setlocale` acepta `es_PE.UTF-8` y `en_US.UTF-8`.

Certificado de `cauce.ddev.site`: emitido por la CA de desarrollo mkcert. El SAN contiene `tambored.ddev.site`, `cauce.ddev.site`, `tambopata.cauce.ddev.site`, `participa.cauce.ddev.site`, `transparencia.cauce.ddev.site`, `servicios.cauce.ddev.site`, `turismo.cauce.ddev.site` y `ambiente.cauce.ddev.site`. `curl` informa `ssl_verify_result` 0 en esos hosts.

| URL | HTTP | Qué responde TYPO3 |
|---|---|---|
| `https://tambored.ddev.site/` | 200 | Portada TamboRed, menú y aviso académico. |
| `https://tambored.ddev.site/gestion-ambiental` | 200 | Página interior del sitio `tambored`. |
| `https://tambored.ddev.site/portal-ambiental/` | 200 | Sitio `ambiental`. |
| `https://tambored.ddev.site/camino/` | 404 | «The requested page does not exist». |
| `https://tambored.ddev.site/typo3/` | 200 | Login del backend. No se inició sesión. |
| `https://cauce.ddev.site/` y los otros seis hosts de Cauce | 404 | Título «Page Not Found». En `cauce.ddev.site`, el motivo es «No site configuration found». |

`http://cauce.ddev.site/` también llega a nginx y devuelve 404. No hay redirección de HTTP a HTTPS. El puerto 80 y el 443 escuchan en el server block generado.

La corrección HTTPS de `tambored` y `ambiental` está en el árbol de trabajo y funciona. Los hosts nuevos fallan por ausencia de sitio, no por el certificado.

## TYPO3 efectivo

- `ddev exec php vendor/bin/typo3 --version` → `TYPO3 CMS 14.3.12 (Application Context: Production) - PHP 8.4.28`.
- `TYPO3_CONTEXT` no está definida en el contenedor. `printenv` termina con código 1.
- No existe `.ddev/docker-compose.context.yaml`.
- El nginx generado no envía `TYPO3_CONTEXT` a FastCGI.
- `clear_env = no` en `/etc/php/8.4/fpm/pool.d/www.conf`, así que PHP-FPM hereda ese entorno. La web queda también en el valor por defecto, `Production`.
- `IS_DDEV_PROJECT=true`. `config/system/additional.php` aplica entonces sus overrides locales, incluido `displayErrors = 1`, `devIPmask = *` y `trustedHostsPattern = .*.*`. El defecto del núcleo es `SERVER_NAME`.
- `config/system/settings.php` existe solo en local. Declara la base `db` de DDEV, GraphicsMagick, la clave de cifrado y el hash de Install Tool. `systemMaintainers` contiene el uid 2. Esos secretos no se copian aquí.
- Zona horaria del contenedor: `America/Lima`.
- Mail local: `settings.php` usa Mailpit y `additional.php` lo vuelve a fijar por SMTP en `localhost:1025` dentro de DDEV.
- Caché de páginas, hash y rootline en base de datos. `FE/cacheHash/enforceValidation` y `disableNoCacheParameter` activos. `security.system.enforceAllowedFileExtensions` activo.
- No hay plantillas `sys_template`. Cero filas.

`site:validate`: los tres sitios son válidos. Sets disponibles: `tambored/sitepackage`, `typo3/theme-camino`, Fluid Styled Content y su CSS, felogin, form, seo-sitemap y email. Los sitios `tambored` y `ambiental` dependen de `tambored/sitepackage`. `camino` depende de `typo3/theme-camino`.

## Páginas y registros

Lectura de `pages` no borradas:

| UID | PID | Título | Slug | Rol |
|---|---|---|---|---|
| 1 | 0 | Camino | `/` | Raíz del sitio `camino`, `is_siteroot = 1` |
| 2 | 1 | Footer navigation | `/footer-navigation` | Folder, doktype 254 |
| 3–7 | 1 o 2 | Privacy, Imprint, FAQs, Packing List, Camino Route Comparison | slugs en inglés | Demostración del tema |
| 9 | 0 | TamboRed | `/` | `rootPageId` del sitio `tambored`, `is_siteroot = 0` |
| 10–12 | 9 | Gestión Ambiental, Desarrollo Social, Seguridad Ciudadana | slugs en español | Páginas interiores |
| 13 | 0 | TamboRed Ambiental | `/` | Raíz del sitio `ambiental` |
| 14–15 | 13 | Publicaciones, Programas ambientales | slugs en español | Páginas interiores |

La página 8, título TamboRed, está borrada.

`tt_content` tiene 57 filas. La mayoría son elementos `camino_*` y textos del tema. El contenido propio visible es corto: «¿Qué es TamboRed?», tres textos de área, el texto del portal ambiental y sus dos hijas. Dos elementos de la página 12, «TamboRed workspace probe 20261121», están borrados.

Workspaces y usuarios, sin leer hashes de contraseña:

- Usuarios de backend: `_cli_`, el administrador de sistema uid 2, `editor_tambored` y `editor_ambiental`. Los dos editores no son administradores.
- Grupos: «Editors - TamboRed» y «Editors - Ambiental».
- Workspaces: «TamboRed — Editorial» y «Ambiental — Editorial».
- Etapas personalizadas: dos filas, ambas tituladas «Revisión», una por workspace.

`sys_file` tiene 10 archivos `.webp`. Los nombres corresponden a imágenes del tema Camino, varias de Unsplash, bajo `public/fileadmin/camino/`. No hay fotografías del caso Tambopata. `SHOW TABLES LIKE 'sys_redirect'` no devolvió una tabla en esa consulta; no se tomó como inventario de redirecciones. `sys_template` tiene cero filas.

El log `var/log/typo3_ea1c8eed32.log` pesa unos 94 KB. Los mensajes de locale `es_PE` y `en_US` son del 21 de noviembre. También hay errores de ese día del tipo «No site configuration or TypoScript template record found» y excepciones de backend con `DebugExceptionHandler`. No describen el estado HTTPS comprobado hoy.

## Site package y Camino

`packages/tambored_sitepackage/` está instalado como path repository. Clave `tambored_sitepackage`, namespace `TamboRed\Sitepackage`, licencia GPL-2.0-or-later. No hay `ext_emconf.php` ni `Services.yaml`; al instalarse por Composer el paquete funciona sin ellos, y el frontend lo demuestra.

El set `Configuration/Sets/SitePackage/` define:

- `setup.typoscript` con `PAGEVIEW` sobre `Resources/Private/PageView/`, procesadores `page-content` y `menu`, y `main.css`.
- `page.tsconfig` con dos backend layouts de una columna: portada e interior.
- Plantillas Fluid `Home`, `Default`, `Page`, `Header` y `Footer`.

El pie ya dice que es un proyecto académico y que no es un portal gubernamental. La cabecera muestra `websiteTitle` y un menú de un nivel. El CSS ocupa 2265 bytes y no usa un bundler.

Camino aporta sus propios content elements, layouts y datos de demostración en `vendor/typo3/theme-camino/`. Es reutilizable como referencia de Site Set de TYPO3 14. Su contenido editorial no se reutiliza para Cauce.

El guardia de etapas está referenciado desde la caché `var/cache/code/core/ext_localconf_*.php`, así que esta instalación lo carga. Su `processCmdmap_postProcess` comprueba si el usuario es administrador o propietario del workspace y, si no lo es, deshace con SQL un salto de etapa que no sea adyacente. `processCmdmapClass` sigue existiendo en `vendor/typo3/cms-core/Classes/DataHandling/DataHandler.php`. El archivo PHP no está versionado.

## Seguridad y compatibilidad

Hallazgos, no correcciones aplicadas:

- Los secretos locales están fuera de Git. Hay que mantenerlos así. No existe una plantilla de `settings.php` para producción, así que el despliegue todavía no es reproducible en ese punto.
- `additional.php` no puede copiarse a producción por los overrides de depuración y de hosts.
- El contexto `Production` con `displayErrors` forzado a 1 es una combinación solo de DDEV. Confunde el diagnóstico y no debe replicarse.
- La base absoluta de desarrollo dentro de YAML versionado, sin `baseVariants`, publicaría URLs `ddev.site` si ese archivo llegara a producción tal como está en el árbol de trabajo.
- El guardia de workspace escribe fuera de DataHandler después de que el comando ya ocurrió. No se considera un control de seguridad cerrado.
- No se revisaron contraseñas, no se entró al backend y no se buscó una clave de Meta. No hay `.env` de proveedor en el árbol versionado.
- Las imágenes de Camino no deben presentarse como fotografías de Madre de Dios.

Compatibilidad: la pila instalada coincide con TYPO3 14.3.12, PHP 8.4 y MariaDB 11.8. El desajuste real es la plataforma de Composer en 8.2, no una extensión incompatible detectada en esta pasada.

## Preparación de despliegue

No está listo para un despliegue reproducible.

- No hay Compose de producción, proxy, manifiesto de volúmenes ni workflow.
- `public/fileadmin/`, `var/` y `config/system/settings.php` están fuera de Git, que es correcto, pero no hay semilla que reconstruya páginas, usuarios de editor ni archivos.
- Importar la base de DDEV encima de producción violaría la regla de no sobrescribir datos al publicar una versión nueva.
- DDEV queda limitado al desarrollo. Los proveedores de ejemplo en `.ddev/providers/` son plantillas de DDEV y no constituyen una decisión de hosting.
- Azure no se ha inspeccionado. Siguen abiertos región, cuota, tamaño de VM, créditos, proxy, persistencia y el certificado. Un comodín `*.nikelyh.com` no cubre `tambopata.cauce.nikelyh.com`.

## Skills y documentación

Repositorio comunitario: [dirnbauer/typo3-skills](https://github.com/dirnbauer/typo3-skills).

- Commit de `main` consultado: `c158583b32f4b62a627bffde4bd2f2ace7b476d8`, 5 de noviembre de 2026, mensaje «Rewrite the README for readers new to agent skills».
- El listado `skills/` contiene 61 directorios. Las once pedidas existen: `typo3-v14-reference`, `typo3-content-blocks`, `typo3-datahandler`, `typo3-typoscript-ref`, `typo3-backend-rights`, `typo3-workspaces`, `typo3-testing`, `typo3-security`, `typo3-site-conformance`, `typo3-vite` y `typo3-playwright`.
- Licencia del repositorio, leída en `LICENSE`: código MIT (`LICENSE-MIT`) y contenido de skills CC-BY-SA-4.0 (`LICENSE-CC-BY-SA-4.0`). Hay avisos de terceros. `typo3-testing` figura como skill adaptada de Netresearch, MIT para código y CC-BY-SA-4.0 para el contenido. Al copiar cada skill hay que conservar el aviso de su propio `SKILL.md`; esta auditoría no abrió los once archivos.
- `install.sh` existe y no se ejecutó.

Propuesta de incorporación, todavía no hecha: copiar solo esas once skills, más `typo3-ddev` si hace falta operar el entorno, a `.agents/skills/`, junto con los dos archivos de licencia y el SHA. No instalar el catálogo completo de 61. La documentación de TYPO3 14.3.12 instalada manda si una skill, fechada el 5 de noviembre, discrepa.

Fuentes oficiales usadas:

- [TYPO3 Explained 14.3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/)
- [Base variants](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/ApiOverview/SiteHandling/BaseVariants.html)
- [Application context](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/SystemSettings/ApplicationContext/Index.html)
- [Getting Started — Application context](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/Installation/ApplicationContext.html)
- [Site package tutorial 14.3](https://docs.typo3.org/m/typo3/tutorial-sitepackage/14.3/en-us/)
- [Changelog #110358](https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/14.3.x/Important-110358-SiteConfigurationCachesResolvedSiteData.html)
- [DDEV](https://docs.ddev.com/en/stable/)
- [Meta Model API overview](https://dev.meta.ai/docs/overview)

La página concreta `SiteConfigurations.html` bajo Explained 14.3 devolvió 404 el día de la auditoría. La referencia vigente de variantes es `BaseVariants.html`.

## Qué hacer con lo existente

Conservar:

- La instalación TYPO3 14.3.12, DDEV, el nombre interno `tambored` y la base MariaDB.
- El site package, sus plantillas Fluid, el aviso académico y los sets.
- Los árboles 9 y 13 como punto de partida institucional y ambiental.
- Workspaces, grupos y editores ya creados.
- Husky, Commitlint, el Dockerfile del locale y el `.gitignore` de secretos.
- `docs/ARCHITECTURE.md`, con el aviso de que es histórico.

Refactorizar más adelante:

- Bases de sitio, para separar desarrollo y producción con `baseVariants`.
- Contexto de aplicación local.
- Textos y marca visibles, de TamboRed a Cauce, sin un reemplazo ciego de namespaces.
- `config.platform.php`, de 8.2.0 a 8.4, en el momento en que se toque Composer.
- El flag `is_siteroot` de la página 9.
- El guardia de etapas, si se decide versionarlo: la regla funcional puede quedarse, el `UPDATE` posterior conviene revisarlo contra el evento o el comando que TYPO3 14 ofrezca para rechazar el cambio antes de aplicarlo.

Sustituir más adelante:

- La separación por rutas (`/` y `/portal-ambiental/`) por un host por portal.
- La dependencia del contenido solo en la base local, por una semilla idempotente.

Eliminar más adelante, no en esta fase:

- `wget-log` y el directorio `--version/`.
- El enrutado público de Camino, cuando los hosts de Cauce ya respondan. Las páginas y el paquete Composer se retiran en un cambio distinto, después de confirmar que ningún sitio de Cauce depende del tema.
- Los elementos borrados de prueba de workspace, en una limpieza de contenido, no con un vaciado de tablas.

No eliminar ahora el tema Camino ni los árboles 9 y 13. Son el único contenido español que ya renderiza.

## Pruebas ejecutadas

- Estado, diff y log de Git.
- Parseo de `composer.lock` e `installed.json`.
- `ddev describe` y `ddev version`.
- Versiones de PHP, Composer, Node, npm y TYPO3 dentro del contenedor.
- `printenv TYPO3_CONTEXT`, `clear_env` de FPM y existencia del archivo de contexto.
- `setlocale` para `es_PE.UTF-8` y `en_US.UTF-8`.
- `site:list`, `site:show tambored`, `site:validate` y `site:sets:list`.
- `SELECT` de páginas, contenido, usuarios sin credenciales, grupos, workspaces, etapas, archivos y plantillas.
- HTTPS de los ocho hostnames, rutas `/`, `/camino/`, `/portal-ambiental/`, `/gestion-ambiental` y `/typo3/`, más el certificado y una petición HTTP sin TLS.
- Búsqueda de `processCmdmapClass` en el núcleo instalado y del guardia en la caché de `ext_localconf`.

No se usó el navegador para recorrer formularios: esta fase no cambió interfaz. No se ejecutó la suite de TYPO3 ni se crearon pruebas, porque el proyecto no tiene suite propia.
