# Operación de Cauce y preparación para Azure

DDEV sirve los siete sitios locales. Los archivos de [producción](../deploy/) preparan la pila existente para una VM Linux en Azure. El despliegue y el DNS requieren autorización por separado.

## Proveedores en DDEV

El archivo privado es `/home/nikelyh/projects/tambored/.env`. Está excluido de Git y se conserva con permisos 0600. Edita los valores en el archivo mediante tu editor o gestor de secretos. Mantén las claves fuera de comandos, capturas y conversaciones.

| Variable | Valor de trabajo habitual |
|---|---|
| `CAUCE_EDITORIAL_AI_MODE` | `live` |
| `CAUCE_OPENAI_MODEL` | `gpt-5.4-mini`, configurable |
| `CAUCE_OPENAI_API_KEY` | Clave del proyecto Cauce |
| `CAUCE_OPENAI_DAILY_REQUESTS` | `25` |
| `CAUCE_AI_MODE` | `live` |
| `CAUCE_META_API_KEY` | Clave de Meta Model API |
| `CAUCE_AI_DAILY_LIMIT` | `200` |
| `CAUCE_PUBLIC_ASSIST_MODE` | `live` |

PHP carga el archivo al iniciar las operaciones. Para aplicar cambios en los controles de TYPO3, ejecuta `ddev exec php vendor/bin/typo3 cache:flush` y reabre el registro. La configuración del proceso prevalece cuando define otra variable con el mismo nombre. Cambiar el archivo privado no requiere reiniciar DDEV.

OpenAI devolvió un resultado válido para `gpt-5.4-mini` mediante Responses API. Meta devolvió y registró resultados válidos para extracción con verificación de citas, redacción y transcripción. También respondió al selector compartido, pero el destino obtenido en la comprobación fue menos pertinente que el esperado. El selector ahora acota el conjunto con señales del catálogo y conserva la búsqueda directa cuando la selección no supera la validación. La comprobación posterior de esa pertinencia contra el proveedor queda pendiente. Se conserva la evidencia histórica de clasificación, SAM y selección de trámites. Las operaciones nuevas quedaron en las bitácoras sin exponer claves. La consulta documental local recupera pasajes por página y Meta selecciona entre ellos. La interfaz indica cuándo utiliza búsqueda directa, selección asistida o documentos de referencia.

Desde [TYPO3 en DDEV](https://cauce.ddev.site/typo3/) con un perfil editorial, abre un registro guardado y usa **Asistencia editorial**. En CKEditor, una selección continua de texto se puede reemplazar. Las selecciones de varios bloques pueden aportar contexto para añadir un borrador al final. Se conservan los controles normales de revisión y guardado.

## Cuentas

`nikelyh`, `editor_tambored` y `editor_ambiental` están habilitadas. `revisor_cauce` y `publicador_cauce` conservan sus grupos y siguen deshabilitadas. Sus correos están pendientes de registrar. En **Administración → Usuarios → Usuarios del backend**, edita cada cuenta, confirma que los grupos y el rol siguen siendo correctos y establece una contraseña individual con tu gestor de contraseñas. Registra el correo de su titular y habilita la cuenta. Para las cuentas activas, el titular puede cambiar su contraseña en las preferencias de TYPO3; el administrador puede iniciar la recuperación desde Usuarios del backend si el correo está configurado y se comprobó su entrega. Las credenciales de producción deben ser individuales. Se conserva `nikelyh` como administrador. [Gestión de usuarios en TYPO3](https://docs.typo3.org/m/typo3/reference-coreapi/14.3/en-us/Administration/UserManagement/BackendUsers/Index.html)

## Pila de producción

- [Compose](../deploy/compose.yaml) usa el contexto `Production`, MariaDB 11.8 y PHP 8.4. Las bases de imagen tienen digest fijo. El contenedor web expone HTTP solo dentro de Compose. Caddy atiende 80/443 y obtiene los certificados de los siete dominios declarados en [Caddyfile](../deploy/Caddyfile) con DNS gestionado en Cloudflare. La red de MariaDB es interna. [HTTPS automático de Caddy](https://caddyserver.com/docs/automatic-https)
- **Despliegue automático de código vs. datos:** un servicio/temporizador `systemd` en la VM sincroniza `main` y actualiza los contenedores con el nuevo código, plantillas y assets sin sobrescribir la base de datos ni los volúmenes `fileadmin` / `private-media`. Las migraciones de esquema, comandos CLI y cambios editoriales se aplican de forma separada y controlada.
- **Precalentamiento opcional de TYPO3.** Después de un despliegue exitoso, ejecutar `python3 deploy/warm-public.py` desde el checkout en la VM. `--dry-run` lista las páginas sin solicitarlas. El script consulta los sitemaps de los siete dominios, solicita páginas públicas sin cookies de forma secuencial y limita cada portal a 50 URL. Ejecutarlo después del éxito del despliegue, como paso no bloqueante si se incorpora a la automatización.
- `db`, `fileadmin` y `private-media` son volúmenes distintos. El directorio de evidencias y PDF privados es `/app/var/caucereports/`, fuera de la raíz de Nginx. Caddy conserva también sus datos TLS. Las cachés de TYPO3 se regeneran con la imagen.
- Prepara `/etc/cauce/runtime.env` con permisos 0600 a partir de [deploy/.env.example](../deploy/.env.example). Usa secretos de la VM o inyectados desde el gestor de secretos aprobado. La clave OpenAI debe pertenecer a una cuenta de servicio del proyecto Cauce y tener los permisos API requeridos. Conserva la clave de cifrado de producción entre despliegues. Las claves de proveedor vacías deshabilitan la asistencia correspondiente y mantienen la operación manual. Production excluye los modos de prueba.
- Para recuperación de cuentas en producción, configura `TYPO3_MAIL_DSN` con `smtps://` o `smtp://` con `require_tls=true`. Usa el servidor de envío autenticado de tu proveedor y un remitente verificado en `TYPO3_MAIL_FROM`. Usa 587 o 465 según el proveedor y verifica entrega antes de depender del restablecimiento. Sin configuración válida el restablecimiento por correo permanece deshabilitado. [SMTP saliente en Azure](https://learn.microsoft.com/en-us/azure/virtual-network/troubleshoot-outbound-smtp-connectivity)
- Para revisar Compose en el servidor utiliza `docker compose --env-file /etc/cauce/runtime.env -f deploy/compose.yaml config --quiet`. La vista completa de `config` puede incluir secretos interpolados. La imagen excluye los archivos privados locales y el acceso HTTP no atraviesa directorios de configuración.

## Actualización del módulo Reportes Cauce

Después del respaldo y una vez actualizada la imagen web, incorpora las columnas aditivas `citizen_message` y `backend_actor` y el índice del historial antes de utilizar Moderación. El proceso conserva los casos y las notas anteriores. Las solicitudes anteriores a este cambio conservan la orientación genérica en el seguimiento privado. El retiro editorial reutiliza ese esquema. Si la actualización también incorpora «Mis reportes» (commit `28d51e1`), el mismo comando crea la relación `fe_user` y su índice.

Desde `/opt/cauce/deploy` en la VM:

```bash
sudo docker compose --env-file /etc/cauce/runtime.env -f compose.yaml exec -T web php vendor/bin/typo3 extension:setup --extension=cauce_reports
sudo docker compose --env-file /etc/cauce/runtime.env -f compose.yaml exec -T web php vendor/bin/typo3 cache:flush
```

## Traslado de contenidos y medios

1. Antes del traslado, acuerda una pausa de escritura. Desde DDEV, exporta la base con `ddev export-db --file=RUTA_PRIVADA/db.sql.gz`. Archiva por separado `public/fileadmin` y `var/caucereports` desde el contenedor DDEV. Conserva SQL y medios juntos en una copia privada. La base contiene UID, referencias FAL, permisos, Workspaces, versiones y cuentas. Algunas tablas contienen información privada.
2. En el primer arranque autorizado, restaura el SQL **solo en la base de destino vacía** y los dos archivos multimedia en sus volúmenes correspondientes. Mantén sus rutas relativas. Ajusta propietario de los nuevos volúmenes al usuario de aplicación de la imagen. Tras comprobar la restauración de medios privados, crea el marcador `.cauce-media-restored` en `/app/var/caucereports/`.
3. En el contenedor web ejecuta `php vendor/bin/typo3 extension:setup --extension=cauce_ai --extension=cauce_reports --extension=tambored_sitepackage`, seguido de `php vendor/bin/typo3 tambored:editorial:seed --composition` para trasladar a Layout las composiciones de instalaciones anteriores. Ejecuta `php vendor/bin/typo3 cauce:storage:relocate-private` y aplica con `--apply` al confirmar la ruta. El traslado del almacén conserva sus UID y referencias.

   Para actualizar la composición de Participación en una instalación existente, comprueba el respaldo y ejecuta `php vendor/bin/typo3 tambored:participation:reorganize`. Aplica el resultado con `php vendor/bin/typo3 tambored:participation:reorganize --apply`. La ejecución conserva los UID editoriales y registra el cambio para que pueda repetirse con seguridad.

   El flujo de envío usa dos columnas aditivas para la idempotencia y la huella visual. Tras el respaldo, aplica `php vendor/bin/typo3 extension:setup --extension=cauce_reports` en la imagen desplegada antes de habilitar el formulario. Conserva la clave de cifrado de TYPO3 para reproducir el comprobante de un envío durante un reintento.
4. Ejecuta `php vendor/bin/typo3 cauce:reports:provenance` y aplica con `--apply` si corresponde. Los mapas, indicadores y comunicados operativos utilizan reportes de procedencia operativa. Los nuevos envíos ciudadanos se registran como operativos y pasan por moderación.
5. Verifica el backend, un documento FAL, una evidencia autorizada y la resolución de los siete dominios después de habilitar DNS. Consulta [la culminación editorial](14-culminacion-funcional.md) para el flujo de revisión. Los despliegues posteriores actualizan imagen y esquema, conservando la base y los medios existentes.

Para una pila autorizada en ejecución, `deploy/backup.sh /etc/cauce/runtime.env /srv/backups/cauce` guarda base, FAL y medios privados con comprobaciones de integridad. Durante una migración, pausa las escrituras mientras obtienes el conjunto. Copia los respaldos fuera de la VM en un destino cifrado autorizado, con retención y acceso acordados. La primera restauración y la entrega de SMTP quedan pendientes de verificar en la infraestructura real.

Después de actualizar la imagen, ejecuta `php vendor/bin/typo3 cauce:reports:seed-comparison` dentro del contenedor web para instalar la referencia documental de residuos. El comando reutiliza la ficha y sus archivos al reanudar una importación parcial. Si se migró la base desde DDEV, verifica primero que FAL apunte al volumen privado restaurado mediante `php vendor/bin/typo3 cauce:storage:relocate-private`. Aplica el ajuste con `--apply` después de verificar los medios y su marcador de restauración.

Ocho fichas de Turismo tienen fotografía en FAL. Las cuatro incorporaciones de este corte muestran el lago Cocococha, el lago Condenado, el lago Sachavacayoc y la flora de la ribera cerca de Collpa Chuncho. La imagen de Sachavacayoc se conserva tal como la publicó su autor. Queda pendiente una fotografía del Mercado Modelo con licencia verificable. [Cocococha · Geoff Gallice · CC BY 2.0](https://commons.wikimedia.org/wiki/File:Flickr_-_ggallice_-_Cocococha.jpg), [Condenado · Murray Foubister · CC BY-SA 2.0](https://commons.wikimedia.org/wiki/File:On_the_Rio_Tambopata%E2%80%A6Lago_Condenado_(old_oxbow)_(8444746925).jpg), [Sachavacayoc · Anthony Tong Lee · CC BY-ND 2.0](https://www.flickr.com/photos/atonglee/15108100878/), [Collpa Chuncho · Alexey Yakovlev · CC BY-SA 2.0](https://www.flickr.com/photos/botalex/53471982531/).
