# Desarrollo local

## Decisiones confirmadas

- El entorno de trabajo es DDEV 1.25.6, dentro de WSL2, con Docker CE. No se reinstala.
- Proyecto DDEV: `tambored`. Docroot: `public`. PHP 8.4. Nginx-FPM. MariaDB 11.8. Node.js 24. Composer 2.
- Ubuntu del contenedor de trabajo comprobado en el host WSL: 26.04.1 LTS. Zona del contenedor: `America/Lima`.
- Los comandos de TYPO3 y Composer se ejecutan con `ddev exec`. En el host WSL no hay `php` en el `PATH`.
- Husky y Commitlint ya están configurados. El hook `commit-msg` ejecuta Commitlint. El `pre-commit` ejecuta `git diff --cached --check`.
- La configuración privada de TYPO3 no se versiona. Lo dicen `.gitignore` y el comentario de generación de `config/system/additional.php`.

## Hallazgos verificados

Versiones leídas dentro del contenedor el 3 de diciembre de 2026:

| Pieza | Versión |
|---|---|
| DDEV | 1.25.6 |
| Docker | 29.10.0 |
| Imagen web | `ddev/ddev-webserver:v1.25.6` |
| PHP CLI | 8.4.28 |
| Composer | 2.11.2 |
| Node.js | 24.22.3 |
| npm | 11.19.1 |
| TYPO3 CMS | 14.3.12 |
| MariaDB | 11.8 |
| `typo3/cms-*` y `typo3/theme-camino` en `composer.lock` | v14.3.12 |
| `tambored/sitepackage` | `dev-main`, repositorio path `./packages/*` |

`ddev describe` muestra web y db en estado OK. Los ocho hostnames del proyecto aparecen en las URLs de DDEV: `tambored` y los siete de Cauce.

`setlocale(LC_ALL, "es_PE.UTF-8")` y `en_US.UTF-8` devuelven el locale pedido. `.ddev/web-build/Dockerfile` genera `es_PE.UTF-8` porque la imagen base no lo trae. Los errores «Locale es_PE not found» del log `var/log/typo3_ea1c8eed32.log` son del 21 de noviembre de 2026, anteriores a ese arreglo. No hace falta otro `locale-gen` ahora.

Composer tiene `config.platform.php` en `8.2.0`. El lock declara `platform-overrides.php = 8.2.0`. El runtime es 8.4.28 y el núcleo acepta `^8.2`. No se cambia en esta fase. Cuando se toque Composer, la plataforma debería decir 8.4 para que la resolución coincida con DDEV y con la VM prevista.

### Comandos usados en la auditoría

```bash
ddev describe
ddev exec php vendor/bin/typo3 --version
ddev exec php vendor/bin/typo3 site:list
ddev exec php vendor/bin/typo3 site:show tambored
ddev exec php vendor/bin/typo3 site:validate
ddev exec php vendor/bin/typo3 site:sets:list
```

Las consultas de páginas fueron `SELECT` de solo lectura mediante `ddev mysql`. No se importó ni se vació la base.

### Qué no commitear

- `config/system/settings.php`
- `config/system/additional.php`
- `.env`, `auth.json` y credenciales de proveedor
- `wget-log`, presente y sin seguimiento. Es el resto de una descarga de Cursor, no del proyecto.
- El directorio local `--version/`. Contiene un esqueleto de hooks Husky y su propio ignore. No es parte de la aplicación.
- `vendor/`, `node_modules/`, `public/fileadmin/`, `var/` y el núcleo generado bajo `public/typo3/`

## Implementado

`.ddev/docker-compose.context.yaml` define `TYPO3_CONTEXT=Development/Local`. Tras reiniciar DDEV, CLI y una petición PHP servida por el sitio devuelven ese mismo valor. La guía usada es [Application context — Getting Started 14.3](https://docs.typo3.org/m/typo3/tutorial-getting-started/14.3/en-us/Installation/ApplicationContext.html).

El reinicio dejó de presentar el certificado del proyecto porque `mkcert -CAROOT` no encontraba la CA. El arreglo local fue un enlace `~/.local/share/mkcert` hacia la CA ya existente en el perfil de Windows. No se creó otra autoridad. Después, `curl` volvió a verificar `https://cauce.ddev.site/` con `ssl_verify_result` 0.

## Propuesta
- Después de cambiar un `config.yaml` de sitio, ejecutar `site:validate` y solicitar la URL HTTPS. Limpiar la caché de TYPO3 si el sitio cacheado no refleja el archivo.
- Mantener el paquete en `packages/tambored_sitepackage` hasta el cambio de identidad acordado.
- No añadir todavía Vite ni una cadena de frontend. `package.json` solo instala Husky y Commitlint.
- Tratar `wget-log` y `--version/` como basura local en una limpieza posterior, no como fuente de código.

## Dependencias pendientes

- Aprobación para el archivo de contexto de DDEV. Es un cambio de entorno, no de contenido, pero altera el comportamiento de depuración.
- Si se vendorizan skills, se copian a `.agents/skills/` desde el commit fijado en [research/current-state-audit.md](research/current-state-audit.md), sin ejecutar `install.sh`.

## Riesgos

- `additional.php` pone `displayErrors` en 1, `devIPmask` en `*` y `trustedHostsPattern` en `.*.*` cuando `IS_DDEV_PROJECT` es verdadero. En el contenedor esa variable lo es, y FPM no limpia el entorno. El valor por defecto del núcleo para hosts confiables es `SERVER_NAME` (`DefaultConfiguration.php`). El archivo de DDEV no debe salir de la máquina local.
- El contexto `Production` desactiva depuración que el equipo puede creer activa. Hasta que se fije `Development/Local`, un error de frontend puede ocultarse detrás de la página genérica.
- `settings.php` también contiene la clave de cifrado y el hash de Install Tool. Permanecen fuera de Git. Esta documentación no los reproduce.

## Preguntas abiertas

- ¿La VM de producción usará la misma versión menor de PHP 8.4 y MariaDB 11.8 para no introducir otra matriz de compatibilidad?
