# Reglas de trabajo — Cauce

Cauce es un prototipo académico de gobierno digital. El repositorio y el proyecto DDEV siguen llamándose `tambored`. El nombre público del producto es Cauce.

Estas reglas aplican al agente de ingeniería y a Antigravity. El detalle vive en `docs/`. La documentación oficial de las versiones instaladas prevalece sobre cualquier skill comunitaria.

## Límites

- No modificar TYPO3 Core ni `vendor/`.
- No reinstalar TYPO3, Docker, DDEV ni el sistema.
- No renombrar el directorio del proyecto ni el identificador DDEV `tambored`.
- No borrar la base de datos ni los volúmenes Docker.
- No hacer actualizaciones masivas de Composer sin una razón concreta y revisable.
- No sustituir TamboRed por Cauce con reemplazos globales.
- No eliminar funcionalidad existente sin revisar qué páginas, registros y dependencias la usan.
- No leer credenciales de AWS, Azure, GitHub o Meta, ni copiarlas a la conversación, a Git o al frontend.
- No desactivar la validación TLS.
- No acceder a Azure ni a producción sin autorización explícita.
- Una decisión técnica dentro del alcance asignado se toma y se documenta. Se pide intervención cuando hay una decisión de producto importante, un riesgo significativo, una operación destructiva, un coste externo o un cambio de infraestructura real.

## Estrategia

La fecha de una presentación no recorta el alcance, no descarta una tecnología y no justifica una implementación superficial.

El orden de trabajo sale de las dependencias técnicas, la calidad, la mantenibilidad, la seguridad, la experiencia de uso, las capacidades nativas de TYPO3, la innovación con IA, la reutilización entre portales y el valor funcional.

El primer conjunto integrado —reporte, moderación, mapa, intervención, indicador y comunicado— es la primera entrega coherente. El producto sigue incluyendo los siete portales y las capacidades investigadas: SAM 3.1, procesamiento documental, transcripción de voz e interfaces generativas. Cada una entra cuando sus dependencias están resueltas y la implementación es verificable.

## Cómo cambiar el sistema

- Preferir Site Handling, Site Sets, TypoScript, Fluid, TCA, FAL, permisos de backend y Workspaces antes de escribir un sustituto.
- Extbase, DBAL, middleware PSR-15, eventos PSR-14 y comandos de consola se usan cuando resuelven una responsabilidad concreta.
- DataHandler pertenece al backend y a la CLI autorizada. Una escritura pública anónima no lo usa como atajo.
- Las estadísticas salen de registros verificables. Un modelo generativo no inventa cifras, requisitos legales ni dimensiones físicas.
- La IA propone; una persona confirma antes de publicar o de dar por válida una clasificación.
- Un paquete nuevo solo aparece cuando tiene código y una responsabilidad distinta. No crear extensiones vacías para completar un diagrama.
- Los cambios deben ser pequeños. Si Antigravity está editando un archivo, no modificar ese mismo archivo a la vez.

## Configuración y secretos

- `config/system/settings.php` y `config/system/additional.php` están ignorados por Git y contienen material local. No se versionan ni se copian a la documentación.
- `additional.php` es generado por DDEV. Dentro del contenedor relaja `trustedHostsPattern`, `devIPmask` y `displayErrors`. No forma parte del despliegue de producción.
- La base de producción no se sobrescribe al desplegar código.
- DDEV es solo el entorno local. Su contexto de aplicación es `Development/Local`, definido en `.ddev/docker-compose.context.yaml`.

## Verificación mínima

- Comprobar `git status` antes de editar.
- Después de tocar sitios, comprobar el contexto con `ddev exec php vendor/bin/typo3 --version` y una solicitud HTTPS real.
- Después de cambiar configuración de sitio, validar con `ddev exec php vendor/bin/typo3 site:validate`.
- No dar por corregido un dominio solo porque DDEV lo anuncia. TYPO3 tiene que resolver un sitio.

## Skills compartidas

La copia canónica está en `.agents/skills/`. Cursor las ve por `.cursor/skills/` y Antigravity por `.gemini/skills/`. Procedencia, licencia y exclusiones: `.agents/skills/PROVENANCE.md`.

Una skill no autoriza a reinstalar TYPO3, borrar la base, ejecutar instaladores ni cambiar grupos de backend. Si discrepa con `vendor/` o con la documentación de TYPO3 14.3.12, manda la instalación.

`typo3-ddev` no está incluida. `typo3-site-conformance` no define la infraestructura de Cauce.

## Coordinación

Antigravity investiga IA, extensiones y experiencia de uso. La clasificación automática de reportes es una función central; la clasificación manual queda como alternativa si el proveedor falla. SAM 3.1, el procesamiento documental, la transcripción de voz y las interfaces generativas forman parte de la visión.

No editar a la vez un archivo que el otro agente esté cambiando. Los documentos de `docs/research/` asignados a Antigravity no se reescriben desde aquí. Si uno de ellos todavía planifica contra el 7 de diciembre de 2026, manda esta estrategia y `docs/02-requirements.md`.

## Dónde leer

| Tema | Documento |
|---|---|
| Producto y estado | `docs/01-project-overview.md` |
| Requisitos y primer conjunto | `docs/02-requirements.md` |
| Arquitectura y paquetes | `docs/03-architecture.md` |
| Dominios y sitios | `docs/04-multisite.md` |
| Entorno local | `docs/08-development.md` |
| Orden de trabajo | `docs/12-roadmap.md` |
| Despliegue | `docs/09-deployment.md` |
| Evidencia de la auditoría | `docs/research/current-state-audit.md` |
| Arquitectura histórica de TamboRed | `docs/ARCHITECTURE.md` |
