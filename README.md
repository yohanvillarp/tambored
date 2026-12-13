<p align="left">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="packages/tambored_sitepackage/Resources/Public/Brand/cauce-logo-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="packages/tambored_sitepackage/Resources/Public/Brand/cauce-logo-light.svg">
    <img alt="Cauce" src="packages/tambored_sitepackage/Resources/Public/Brand/cauce-logo-light.svg" width="180">
  </picture>
</p>

# Cauce

Plataforma multisite de desarrollo y gestión territorial orientada a **Madre de Dios** (Perú), con operación inicial en **Puerto Maldonado y la provincia de Tambopata**. Construida sobre una única instalación de **TYPO3 CMS 14.3** con siete portales especializados, gestión editorial nativa e integraciones de inteligencia artificial con supervisión humana.

> Cauce representa una empresa ficticia de desarrollo y gestión territorial independiente de entidades gubernamentales. Los registros simulados se identifican en su contexto; el repositorio y el entorno DDEV conservan los identificadores técnicos `tambored` y `tambored_sitepackage`.

## Ecosistema de portales

| Portal | Producción | Propósito y capacidades actuales |
|---|---|---|
| **Cauce** | [cauce.nikelyh.com](https://cauce.nikelyh.com) | Identidad corporativa, misión, visión, estructura organizacional, territorios, líneas de actuación, publicaciones y aviso legal. |
| **Tambopata** | [tambopata.cauce.nikelyh.com](https://tambopata.cauce.nikelyh.com) | Información local, agenda, comunicados publicados, áreas de gestión (ambiental, desarrollo social, seguridad ciudadana) y conexión con reportes. |
| **Participación** | [participa.cauce.nikelyh.com](https://participa.cauce.nikelyh.com) | Registro ciudadano de incidencias con fotografía, ubicación en mapa, dictado por voz, segmentación asistida (SAM 3.1), moderación y seguimiento público por código. |
| **Transparencia** | [transparencia.cauce.nikelyh.com](https://transparencia.cauce.nikelyh.com) | Indicadores territoriales calculados desde registros verificables, trazabilidad de intervenciones, búsqueda documental y comparación de PDFs con citas por página. |
| **Servicios** | [servicios.cauce.nikelyh.com](https://servicios.cauce.nikelyh.com) | Catálogo editorial de trámites y orientación ciudadana con búsqueda guiada sobre recursos publicados. |
| **Turismo** | [turismo.cauce.nikelyh.com](https://turismo.cauce.nikelyh.com) | Catálogo fotográfico de atractivos de Tambopata, mapa interactivo y planificador de recorridos por duración e interés. |
| **Ambiente** | [ambiente.cauce.nikelyh.com](https://ambiente.cauce.nikelyh.com) | Monitoreo ambiental, indicadores en vivo de reportes ambientales, mapa temático, programas y publicaciones ambientales. |

## Arquitectura y tecnologías

| Capa | Tecnología y versión |
|---|---|
| CMS y núcleo | **TYPO3 CMS 14.3** (`typo3/cms-core ^14.3`) |
| Lenguaje y base de datos | **PHP 8.4**, **MariaDB 11.8** |
| Frontend y compilación | **Vite 8.4**, **TypeScript 7.0**, CSS nativo, **Motion 14.14**, **Leaflet** |
| Extensiones locales | `packages/tambored_sitepackage` (diseño, Fluid, branding, SEO y acceso), `packages/cauce_reports` (reportes, moderación, catálogos, documentos e indicadores), `packages/cauce_ai` (cliente de proveedores, cuotas y asistencia editorial) |
| Despliegue | **Azure VM (Ubuntu 24.04)**, **Docker Compose**, **Caddy 2** (TLS automático), **Cloudflare DNS**, actualización automática mediante **systemd** |

### Capacidades nativas de TYPO3

- **Multisitio y Site Sets:** siete sitios en `config/sites/` con base de producción (`cauce.nikelyh.com`) y variante local `Development/Local` (`cauce.ddev.site`).
- **Layout y componentes editoriales:** `tt_content`, elementos personalizados (`cauce_editorial_band`, componentes de portal) y relaciones IRRE (`tx_tamboredsitepackage_item`) administrables desde el CMS.
- **FAL (File Abstraction Layer):** gestión centralizada de fotografías territoriales y recursos de marca con textos alternativos y créditos.
- **Workspaces y permisos:** roles editoriales diferenciados (`editor_tambored`, `editor_ambiental`, `revisor_cauce`, `publicador_cauce`) y separación entre borrador, revisión y publicación.
- **Registros de dominio y SEO:** tablas estructuradas para reportes, evidencias, documentos, trámites y atractivos; metadatos `seo_title`, Open Graph, `canonical`, JSON-LD y sitemap XML nativo (`typo3/seo-sitemap`).
- **Acceso editorial personalizado:** proveedor nativo `LoginProviderInterface` (`CauceLoginProvider`) en `/typo3/login` con traducciones XLIFF en español, conservando autenticación, CSRF y recuperación de contraseña de TYPO3.

### Integraciones de inteligencia artificial

Las funciones de IA proponen y asisten; las decisiones de publicación y clasificación requieren confirmación humana. Si las claves de API están vacías, la plataforma mantiene su operación manual sin bloquear el servicio.

- **Meta Model API (`CAUCE_META_API_KEY`):**
  - Segmentación visual de evidencias con **SAM 3.1** en Participación.
  - Transcripción de voz para captura de reportes.
  - Extracción documental de PDFs con verificación de citas por página y enrutamiento asistido sobre catálogos publicados.
- **OpenAI Responses API (`CAUCE_OPENAI_API_KEY`, modelo configurable `gpt-5.4-mini`):**
  - **Asistencia editorial** integrada en el backend de TYPO3 (FormEngine y CKEditor) para redacción y mejora de contenidos y metadatos SEO, siempre sujeta a revisión del editor antes de guardar.

## Instalación local (DDEV)

Requisitos: Docker, DDEV y Node.js 22+.

```bash
git clone https://github.com/yohanvillarp/tambored.git
cd tambored
ddev start
ddev composer install
npm install
npm run build
```

Verificación del entorno local:

```bash
ddev exec php vendor/bin/typo3 --version
ddev exec php vendor/bin/typo3 site:validate
ddev exec php vendor/bin/typo3 cache:flush
```

Las variables privadas para proveedores de IA se configuran en `.env` (ignorado por Git, permisos `0600`) a partir de `.env.example`.

## Infraestructura de producción

La pila de producción está definida en `deploy/` (`Dockerfile`, `compose.yaml`, `Caddyfile`, `settings.production.php`, `backup.sh`) sobre una máquina virtual Linux en **Azure**:

- **Servicios en Docker Compose:** `db` (MariaDB 11.8 en red interna), `web` (PHP 8.4 + Nginx en contexto `Production`) y `caddy` (Caddy 2 en puertos 80/443 con TLS automático para los siete dominios).
- **DNS:** siete registros `A` gestionados en **Cloudflare DNS** apuntando a la IP pública de la VM.
- **Secretos:** `/etc/cauce/runtime.env` (`chmod 600`) fuera del repositorio, creado a partir de `deploy/.env.example`.
- **Almacenamiento persistente:** volúmenes separados para `db`, `fileadmin` (`/app/public/fileadmin`) y medios privados (`private-media` en `/app/var/caucereports/`, fuera de la raíz pública de Nginx).

### Despliegue automático vs. migraciones y contenido

- **Actualización automática de código (`systemd`):** un servicio/temporizador `systemd` en la VM sincroniza `main` y reconstruye/reinicia los contenedores de `deploy/compose.yaml`, actualizando código PHP, plantillas Fluid, assets compilados y configuración versionada.
- **Base de datos y contenido editorial:** el despliegue automático de código **no sobrescribe** la base de datos ni los volúmenes `fileadmin` / `private-media`. Los cambios editoriales se realizan desde el backend de TYPO3 en producción; las migraciones de esquema o semillas puntuales se ejecutan explícitamente mediante CLI (`typo3 extension:setup`, `tambored:editorial:seed`, `deploy/backup.sh`) tras respaldar la base.

## Documentación técnica

| Documento | Contenido |
|---|---|
| [docs/01-project-overview.md](docs/01-project-overview.md) | Visión del proyecto, alcance y decisiones confirmadas |
| [docs/02-requirements.md](docs/02-requirements.md) | Requisitos funcionales y primer conjunto integrado |
| [docs/03-architecture.md](docs/03-architecture.md) | Arquitectura general y paquetes locales |
| [docs/04-multisite.md](docs/04-multisite.md) | Configuración multisitio y dominios |
| [docs/08-development.md](docs/08-development.md) | Guía de desarrollo local |
| [docs/09-deployment.md](docs/09-deployment.md) | Operación en producción, Azure, respaldos y traslado de medios |
| [docs/10-database.md](docs/10-database.md) | Modelo de datos y tablas de dominio |
| [docs/11-editorial-inventory.md](docs/11-editorial-inventory.md) | Inventario editorial de portadas y páginas interiores |
| [docs/12-roadmap.md](docs/12-roadmap.md) | Orden de trabajo y coordinación |
| [docs/14-culminacion-funcional.md](docs/14-culminacion-funcional.md) | Estado funcional y flujo de revisión |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Convenciones de commits y contribución |
| [SECURITY.md](SECURITY.md) | Política de seguridad y manejo de credenciales |
| [AGENTS.md](AGENTS.md) | Reglas de trabajo para agentes y colaboradores |
