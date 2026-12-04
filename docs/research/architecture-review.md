# Revisión independiente de arquitectura y producción — Cauce

- **Fecha de consulta:** 3 de diciembre de 2026
- **Alcance:** Auditoría técnica independiente de la arquitectura implementada y propuesta por Cursor (monolito modular TYPO3 14.3.12, 7 sitios, `tambored:sites:ensure`, `deploy/compose.yaml`, `deploy/Dockerfile`, `deploy/additional.production.php.example`, permisos entre portales y despliegue en Azure VM).
- **Restricción cumplida:** No se modificó ningún archivo de Cursor, ni DNS, ni Azure, ni base de datos. Cada hallazgo incluye evidencia directa del repositorio y alternativa concreta.

---

## 1. Evaluación general de la arquitectura implementada por Cursor

La base construida en los 8 commits locales es **sólida y adecuada para TYPO3 14.3**:
- Monolito modular sobre una sola instalación TYPO3 con Site Sets (`tambored/sitepackage`) y sin `sys_template` en BD.
- Separación limpia de entornos mediante `TYPO3_CONTEXT=Development/Local` y `baseVariants` en los 7 `config/sites/*/config.yaml`.
- Rechazo correcto de microservicios y de crear extensiones vacías antes de tiempo.
- Comando CLI idempotente `tambored:sites:ensure` usando `DataHandler` (actualiza Reference Index y no destruye contenido existente).

Sin embargo, la revisión directa del código y de `deploy/` detectó **7 problemas o brechas concretas** que conviene corregir antes de desplegar a producción en Azure.

---

## 2. Hallazgos concretos con evidencia y alternativas

### Hallazgo 1 (Crítico para producción): `deploy/additional.production.php.example` carece de configuración de Reverse Proxy y `encryptionKey`
- **Evidencia:** En `deploy/compose.yaml` (línea 40), el contenedor `web` escucha en `127.0.0.1:8080:80` detrás de un proxy HTTPS (Caddy, Traefik o Azure Load Balancer). Sin embargo, `deploy/additional.production.php.example` solo define `DB`, `displayErrors`, `devIPmask` y `trustedHostsPattern`. No define `SYS.reverseProxyIP`, `SYS.reverseProxySSL`, `SYS.reverseProxyHeaderMultiValue`, `SYS.encryptionKey` ni `GFX`.
- **Impacto:** Detrás de un proxy que termina TLS, TYPO3 verá las peticiones como HTTP en puerto 80, provocará bucles de redirección o generará URLs absolutas con `http://` en lugar de `https://`, y fallará `BE.lockSSL` si se activa.
- **Alternativa recomendada:** Añadir en el `additional.php` de producción (alimentado por variables de entorno):
  - `'reverseProxyIP' => '127.0.0.1,172.16.0.0/12'` (ajustado a la red del proxy),
  - `'reverseProxySSL' => '*'`,
  - `'reverseProxyHeaderMultiValue' => 'first'`,
  - `'encryptionKey' => getenv('TYPO3_ENCRYPTION_KEY')`,
  - Configuración explícita de `GFX.processor` (`ImageMagick` o `GraphicsMagick` según el binario real de la imagen Docker).

### Hallazgo 2 (Crítico para producción): `config/system/` no tiene persistencia ni montaje en `deploy/compose.yaml` y falta `.dockerignore`
- **Evidencia:** `deploy/Dockerfile` ejecuta `COPY . /app` sin `.dockerignore`, y `deploy/compose.yaml` solo monta volúmenes para `db`, `public/fileadmin` y `var`.
- **Impacto:**
  1. Si se construye la imagen sin `.dockerignore`, copiará `config/system/settings.php` y `additional.php` de DDEV (con `displayErrors`, `devIPmask=*` y credenciales locales), además de `.git/`, `var/` y `node_modules/`.
  2. Si `.dockerignore` ignora `config/system/*.php`, el contenedor arrancará sin `settings.php` ni `additional.php` salvo que se monten como volumen o bind mount de solo lectura.
- **Alternativa recomendada:**
  - Crear un `.dockerignore` en la raíz (verificando que no afecte a DDEV, que usa `.ddev/`).
  - Montar `config/system/settings.php` y `config/system/additional.php` desde un directorio de secretos del host en la VM (`/srv/cauce/config/system:/app/config/system:ro` o con permisos mínimos) en `deploy/compose.yaml`.
  - Fijar los digests SHA256 de `mariadb:11.8` y `webdevops/php-nginx:8.4` antes del primer arranque.

### Hallazgo 3 (Seguridad): `trustedHostsPattern` demasiado amplio en `deploy/additional.production.php.example`
- **Evidencia:** Línea 29 de `deploy/additional.production.php.example`:
  `'trustedHostsPattern' => '(?:[a-z0-9-]+\\.)*cauce\\.nikelyh\\.com'`
- **Impacto:** Acepta cualquier subdominio arbitrario o anidado (`admin.evil.cauce.nikelyh.com`), exponiendo a Host Header Injection si el DNS o proxy acepta comodines.
- **Alternativa recomendada:** Lista cerrada exacta de los 7 hosts:
  `'trustedHostsPattern' => '(?:(?:tambopata|participa|transparencia|servicios|turismo|ambiente)\\.)?cauce\\.nikelyh\\.com'`

### Hallazgo 4 (Dependencias): `composer.json` fija `config.platform.php: "8.2.0"` aunque el runtime es PHP 8.4
- **Evidencia:** `composer.json` líneas 11–13: `"platform": { "php": "8.2.0" }`, mientras el contenedor DDEV y `deploy/Dockerfile` (`webdevops/php-nginx:8.4`) corren PHP 8.4.
- **Impacto:** Puede impedir instalar paquetes o extensiones TYPO3 14.3 que requieran PHP `^8.3` o `^8.4`, y no refleja el entorno real de producción.
- **Alternativa recomendada:** Alinear `config.platform.php` a `8.4.0` cuando se autorice el siguiente cambio de dependencias.

### Hallazgo 5 (Estrategia de PIDs fijos y `tambored:sites:ensure`)
- **Evidencia:** `packages/tambored_sitepackage/Classes/Command/EnsureCauceSitesCommand.php` reserva UIDs `200–241`, inserta una página centinela borrada en `299` y ejecuta `ALTER TABLE pages AUTO_INCREMENT = 300`, reutilizando los UIDs históricos `9` (`tambopata`) y `13` (`ambiente`).
- **Evaluación:** La estrategia es **sólida, segura e idempotente**. Protege contra colisiones, verifica `tx_tambored_sitepackage_sitekey` y no sobrescribe contenido editado.
- **Dos observaciones menores a documentar:**
  1. `renameLegacyIntroductions()` (líneas 252–287) referencia `tt_content` UIDs `51` y `53` de forma fija. En una base de datos limpia no fallará (hace `continue` si no coinciden), pero ese código de migración puntual debería retirarse tras consolidar la base inicial.
  2. Si en el futuro alguien ejecuta el reciclador (`recycler`) y purga definitivamente la página centinela `299`, el comando la recrearía sin problema porque consulta sin restricciones; buena resiliencia.

### Hallazgo 6 (Hook legado en `WorkspaceStageTransitionGuard`)
- **Evidencia:** `docs/03-architecture.md` confirma que `WorkspaceStageTransitionGuard` usa el hook `processCmdmapClass` y realiza un `UPDATE` directo fuera de transacción.
- **Evaluación:** Funciona en 14.3.12, pero es un patrón legado que modifica la BD fuera de transacción. Planificar su migración a un evento PSR-14 / validación previa limpia junto con pruebas funcionales en PHPUnit.

### Hallazgo 7 (Certificados HTTPS para subdominios anidados en Azure)
- **Problema:** Los 7 portales usan subdominios de segundo nivel bajo `nikelyh.com` (`tambopata.cauce.nikelyh.com`, etc.). Un certificado wildcard `*.nikelyh.com` **NO cubre** `*.cauce.nikelyh.com` según RFC 2818 / TLS.
- **Solución recomendada y mantenible para la VM en Azure:**
  - Usar **Caddy 2** como reverse proxy en la misma VM Linux (en contenedor Docker o servicio systemd escuchando en puertos `80` y `443`, haciendo proxy a `127.0.0.1:8080`).
  - Caddy emite y renueva automáticamente certificados Let's Encrypt **HTTP-01** individuales para los 7 nombres explícitos (`cauce.nikelyh.com`, `tambopata.cauce.nikelyh.com`, `participa.cauce.nikelyh.com`, `transparencia.cauce.nikelyh.com`, `servicios.cauce.nikelyh.com`, `turismo.cauce.nikelyh.com`, `ambiente.cauce.nikelyh.com`) sin necesidad de configurar DNS-01 ni pagar certificados wildcard.
  - Además, Caddy redirige automáticamente HTTP → HTTPS, añade cabeceras de seguridad (`HSTS`, `X-Content-Type-Options`, `Referrer-Policy`) y permite restringir `/typo3` o `/typo3/install.php` si se desea.

---

## 3. Permisos entre sitios y aislamiento lógico

Para demostrar gobernanza multi-área real y mantenible en TYPO3:

1. **Aislamiento editorial en backend (`be_groups`):**
   - `Editorial Tambopata`: DB Mount en PID `9` (`tambopata`) + File Mount en `fileadmin/cauce/tambopata/` + permiso sobre `tx_news_domain_model_news`.
   - `Moderación Participación y Ambiente`: DB Mount en PID `210` (`participa`) y `13` (`ambiente`) + Storage de reportes + permiso para moderar `tx_caucereports_domain_model_report` (sin acceso a `config` ni `be_users`).
   - `Transparencia`: DB Mount en PID `220` (`transparencia`) + File Mount `fileadmin/cauce/transparencia/` (PDFs).
   - Mantener siempre un usuario administrador separado.
2. **Aislamiento lógico de registros compartidos:**
   - Participación (`210`) y Ambiente (`13`) comparten la misma tabla `tx_caucereports_domain_model_report` almacenada en una carpeta de sistema común (SysFolder dedicado, p. ej. PID `250`), diferenciados por el campo `scope` (`participacion` | `ambiente`) y `category`. Así los indicadores globales de Transparencia consultan una sola tabla sin duplicar esquemas.

---

## 4. Despliegues sin pérdida de contenido y disponibilidad en la demo

- **Regla de oro:** El despliegue de código **nunca** ejecuta `mysql < dump.sql` ni borra volúmenes Docker (`db`, `fileadmin`, `typo3-var`).
- **Flujo de despliegue seguro:**
  1. `git pull` / nueva imagen construida en CI o VM.
  2. Respaldo previo automático de MariaDB (`mariadb-dump | gzip`) antes de actualizar.
  3. `docker compose up -d --build web`.
  4. `docker compose exec web vendor/bin/typo3 database:updateschema` (solo cambios aditivos).
  5. `docker compose exec web vendor/bin/typo3 cache:flush`.
  6. Smoke test HTTPS de los 7 hosts (`200 OK`) y prueba del formulario en modo degradado y con IA.
- **Alta disponibilidad y resiliencia operativa:**
  - Mantener respaldos automatizados de MariaDB y pruebas de humo automatizadas (PHPUnit + Playwright sobre los 7 hosts).
  - Cachear en TYPO3 las respuestas de IA por hash SHA-256 de imagen/PDF para optimizar latencia, controlar costes y mantener resiliencia ante cortes temporales del proveedor externo.

---

## 5. Fuentes consultadas (3 de diciembre de 2026)

- Archivos del repositorio inspeccionados: `deploy/compose.yaml`, `deploy/Dockerfile`, `deploy/additional.production.php.example`, `packages/tambored_sitepackage/Classes/Command/EnsureCauceSitesCommand.php`, `config/sites/participa/config.yaml`, `composer.json`, `docs/03-architecture.md`, `docs/04-multisite.md`, `docs/09-deployment.md`.
- TYPO3 14.3 Reverse Proxy & Security Configuration (`.agents/skills/typo3-security/SKILL.md` y documentación Core API 14.3).
- Documentación de Caddy 2 Automatic HTTPS (HTTP-01 para múltiples hostnames explícitos).
