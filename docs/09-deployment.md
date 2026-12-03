# Despliegue

Estado el 3 de diciembre de 2026: hay una base reproducible en el repositorio y no hay infraestructura de Azure creada ni modificada.

## Decisiones confirmadas

- DDEV permanece solo en local. Producción usa su propio `TYPO3_CONTEXT=Production`, el valor por defecto cuando la variable no se define.
- La base de producción no se importa encima en cada versión. El volúmen de MariaDB, `public/fileadmin` y `var` se conservan.
- Los árboles iniciales se crean con `ddev exec php vendor/bin/typo3 tambored:sites:ensure` o el mismo comando dentro del contenedor de producción, una vez, sobre una base vacía de esas páginas. La segunda ejecución no duplica.
- El respaldo anterior a este cambio local está en `var/backups/pre-cauce-sites-2026-12-03.sql.gz`. Git lo ignora.

## Propuesta lista para revisar, no arrancada

| Archivo | Función |
|---|---|
| `deploy/compose.yaml` | MariaDB 11.8 y un servicio web PHP 8.4, con volúmenes persistentes. Escucha en `127.0.0.1:8080` para dejar el HTTPS a un proxy. |
| `deploy/Dockerfile` | Instala dependencias con Composer. No se ha construido. |
| `deploy/.env.example` | Nombres de variables, sin contraseñas. |
| `deploy/additional.production.php.example` | Base y `trustedHostsPattern` leídos del entorno. No reemplaza el `additional.php` de DDEV. |
| `.github/workflows/ci.yml` | Valida `composer.json` en PHP 8.4. No despliega. |

Las imágenes usan etiquetas flotantes (`mariadb:11.8`, `webdevops/php-nginx:8.4`). Antes del primer arranque real hay que fijar el digest, añadir un `.dockerignore` que no rompa DDEV y comprobar que el healthcheck de MariaDB existe en esa etiqueta.

Un proxy delante de la VM debe terminar HTTPS y redirigir el puerto 80. Un certificado `*.nikelyh.com` no cubre `tambopata.cauce.nikelyh.com`. Hace falta `*.cauce.nikelyh.com` o un nombre por portal.

La primera base de producción se inicializa con el instalador o con una copia consciente del respaldo, y después se ejecuta `tambored:sites:ensure`. Un despliegue posterior hace `composer install --no-dev`, actualiza el esquema si hace falta y vacía cachés. No lanza el volcado SQL.

## Dependencias pendientes

- Región, tamaño de VM, créditos y el proxy elegido.
- DNS de los siete nombres.
- Autorización para crear o cambiar recursos en Azure.

## Riesgos

- Construir la imagen sin `.dockerignore` puede copiar `var/`, `vendor/` o archivos locales al contexto.
- Copiar `config/system/additional.php` de DDEV activaría `displayErrors`, `devIPmask = *` y un patrón de hosts abierto.
- `settings.php` de DDEV no sirve en la VM: trae la base local y la clave de cifrado de desarrollo.

## Preguntas abiertas

- ¿El proxy de la VM será Caddy, Traefik o el balanceador de Azure?
- ¿La primera base pública sale del respaldo local de demostración o de una instalación vacía más `tambored:sites:ensure`?
