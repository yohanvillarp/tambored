# Política de seguridad — Cauce (`tambored`)

## Manejo de secretos y credenciales

- Nunca versionar archivos de entorno locales (`.env`), credenciales de producción (`/etc/cauce/runtime.env`), claves de proveedores de IA (`CAUCE_OPENAI_API_KEY`, `CAUCE_META_API_KEY`), claves de cifrado de TYPO3 (`TYPO3_ENCRYPTION_KEY`) ni `config/system/settings.php` / `additional.php`.
- No incluir secretos, tokens ni exportaciones de base de datos de producción en commits, issues, pull requests, capturas o registros compartidos.
- En producción, `/etc/cauce/runtime.env` debe mantenerse fuera del árbol web con permisos `0600`.

## Endurecimiento de producción

- El entorno de producción ejecuta TYPO3 con `TYPO3_CONTEXT=Production`, `displayErrors = 0`, `trustedHostsPattern` restringido a `cauce.nikelyh.com` y sus subdominios, y sin `devIPmask`.
- MariaDB corre en una red interna de Docker Compose sin exposición directa a Internet.
- Las evidencias y documentos privados se almacenan en `/app/var/caucereports/`, fuera de la raíz pública de Nginx.
- Caddy gestiona certificados TLS válidos para los siete dominios; no se desactiva la validación TLS.
- Las cuentas de backend de producción deben usar contraseñas individuales y fuertes administradas con un gestor de contraseñas.

## Reporte de vulnerabilidades

Si detectas una vulnerabilidad de seguridad, un fallo de permisos o una exposición accidental de datos:

1. No abras un issue público con detalles explotables.
2. Comunica el hallazgo de forma privada a los responsables del repositorio indicando el componente afectado, los pasos de reproducción y el impacto estimado.
3. Si se trata de una credencial expuesta, rótala de inmediato antes de limpiar el historial o los registros.
