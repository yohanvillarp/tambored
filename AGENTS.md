# Reglas de trabajo — Cauce

Cauce se presenta públicamente como una empresa ficticia de desarrollo y gestión territorial orientada a Madre de Dios, con identidad corporativa propia y un ecosistema de seis portales especializados. Su primera implementación territorial es Tambopata. El contexto universitario pertenece al desarrollo y la evaluación del trabajo. La identidad pública se comunica mediante el propósito, los servicios y los contenidos de Cauce. El pie de página y el aviso legal aclaran discretamente el carácter ficticio de la empresa y su independencia gubernamental. Identifica los datos simulados donde se muestran. El repositorio, el proyecto DDEV y el paquete principal conservan los identificadores `tambored` y `tambored_sitepackage`.

Estas reglas aplican a Codex y Antigravity. El detalle vive en `docs/`. La documentación oficial de las versiones instaladas prevalece sobre cualquier skill comunitaria.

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

Concentra el trabajo en culminar las funcionalidades, la calidad editorial, la experiencia de usuario y la preparación para producción. Aplica la verificación proporcional descrita abajo. Reducir comprobaciones redundantes no reduce el alcance funcional.

Toda integración de IA debe resolver una necesidad concreta de la ciudadanía, los visitantes, la organización o el territorio. Evalúa quién se beneficia, qué valor aporta frente a una solución convencional, su coherencia con el propósito institucional, su confiabilidad, su privacidad y su costo operativo. Juzga la innovación por su utilidad. La disponibilidad de una API o el interés de demostrar lo que genera no bastan para incorporar una funcionalidad.

## Contenido editorial

TYPO3 es la fuente principal del contenido editorial. El detalle y el inventario están en `docs/03-architecture.md` y `docs/11-editorial-inventory.md`.

- Los títulos, descripciones, imágenes, enlaces y secciones editoriales se administran desde el CMS.
- Fluid define la presentación. No guarda el texto editorial que un editor debería poder cambiar.
- CSS define el sistema visual. Ese diseño personalizado se conserva.
- Motion y TypeScript definen animaciones e interacciones, no el contenido.
- Las extensiones de dominio administran operaciones y registros funcionales.
- Los indicadores salen de registros y de cálculos verificables.
- Site Settings guarda la configuración global y las variantes que de verdad cambian por sitio.
- Las etiquetas funcionales traducibles de interfaz se mantienen en XLIFF.
- FAL administra los recursos multimedia editoriales.
- El contenido inicial se instala de forma reproducible. Una migración no pisa lo que un editor ya cambió.
- Cada contenido tiene una fuente. Los estados vacío, oculto y eliminado de esa fuente se respetan también en Fluid y TypeScript.
- Una fecha no justifica dejar el texto fijo en la plantilla.

No todo vive en `tt_content`. Un reporte, su evidencia, su intervención, su comunicado, un indicador calculado y el catálogo que sostiene una operación siguen siendo registros de dominio. La excepción se documenta cuando el registro tiene estado, permisos o un cálculo que una página no expresa.

## Cómo cambiar el sistema

- Preferir Site Handling, Site Sets, TypoScript, Fluid, TCA, FAL, permisos de backend y Workspaces antes de escribir un sustituto.
- Extbase, DBAL, middleware PSR-15, eventos PSR-14 y comandos de consola se usan cuando resuelven una responsabilidad concreta.
- DataHandler pertenece al backend y a la CLI autorizada. Una escritura pública anónima no lo usa como atajo.
- Las estadísticas salen de registros verificables. Un modelo generativo no inventa cifras, requisitos legales ni dimensiones físicas.
- La IA propone; una persona confirma antes de publicar o de dar por válida una clasificación.
- Un paquete nuevo solo aparece cuando tiene código y una responsabilidad distinta. No crear extensiones vacías para completar un diagrama.
- Los cambios deben ser pequeños. Revisa el diff antes de editar y conserva el trabajo existente.

## Configuración y secretos

- `config/system/settings.php` y `config/system/additional.php` están ignorados por Git y contienen material local. No se versionan ni se copian a la documentación.
- `additional.php` es generado por DDEV. Dentro del contenedor relaja `trustedHostsPattern`, `devIPmask` y `displayErrors`. No forma parte del despliegue de producción.
- La base de producción no se sobrescribe al desplegar código.
- DDEV es solo el entorno local. Su contexto de aplicación es `Development/Local`, definido en `.ddev/docker-compose.context.yaml`.

## Verificación mínima

- Comprobar `git status` y `git diff` antes de editar.
- Después de tocar sitios, comprobar el contexto con `ddev exec php vendor/bin/typo3 --version` y una solicitud HTTPS real.
- Después de cambiar configuración de sitio, validar con `ddev exec php vendor/bin/typo3 site:validate`.
- No dar por corregido un dominio solo porque DDEV lo anuncia. TYPO3 tiene que resolver un sitio.

## Validación proporcional

- Reutiliza los resultados previos. Repite una prueba superada solo si el cambio afecta al comportamiento que cubre.
- Agrupa comprobaciones relacionadas y usa pruebas de humo para cambios ordinarios. Para cambios editoriales y visuales, verifica recorridos representativos en navegador.
- Reserva las pruebas específicas para permisos, privacidad, persistencia, seguridad e integraciones externas. Prueba la implementación de Cauce y confía en el comportamiento documentado de TYPO3 Core.
- Aplica las skills para implementar y elegir las comprobaciones pertinentes. Evita auditorías completas de rutina e infraestructura de pruebas sin una necesidad concreta. Registra brevemente el resultado y las limitaciones relevantes.

## Skills compartidas

Codex y Antigravity descubren las skills del proyecto en `.agents/skills/`. Se conservan los enlaces de compatibilidad de `.gemini/skills/` y los enlaces históricos de Cursor. La procedencia, las licencias y las exclusiones están en `.agents/skills/PROVENANCE.md`.

Usa `frontend-design` para dirección artística y composición editorial, `animate` para movimiento, `maps` para cartografía accesible y `forms` para formularios y validación. Usa `typo3-playwright` para verificar en navegador los cambios que lo requieran. Aplica estas guías a la identidad documental de Madre de Dios y al stack existente. Conserva el contenido en TYPO3, los medios en FAL y los datos verificables como fuente común de mapas, tablas e indicadores. Reutiliza Motion, Leaflet y los componentes existentes y comprueba teclado, pantallas estrechas, movimiento reducido y rendimiento según el cambio.

Una skill no autoriza a reinstalar TYPO3, borrar la base, ejecutar instaladores ni cambiar grupos de backend. Si discrepa con `vendor/` o con la documentación de TYPO3 14.3.12, manda la instalación.

`typo3-ddev` no está incluida. `typo3-site-conformance` no define la infraestructura de Cauce.

## Coordinación

Codex puede trabajar de principio a fin en backend, frontend, diseño, experiencia de usuario, contenidos, IA e infraestructura, dentro de las autorizaciones correspondientes. Aplica las skills pertinentes a cada tarea. Antigravity puede colaborar cuando se use, sin una división obligatoria de responsabilidades ni una dependencia para cerrar entregas.

Conserva la identidad visual, las decisiones arquitectónicas y TYPO3 como base del producto. Registra en [la hoja de ruta](docs/12-roadmap.md#coordinación-activa) el alcance de cambios compartidos y documenta las ampliaciones de contratos en `docs/contracts/`. Mantén el contexto histórico de `docs/research/`. Prioriza entregables verificables y pruebas proporcionales al cambio.

## Dónde leer

| Tema | Documento |
|---|---|
| Producto y estado | `docs/01-project-overview.md` |
| Requisitos y primer conjunto | `docs/02-requirements.md` |
| Arquitectura y paquetes | `docs/03-architecture.md` |
| Inventario editorial | `docs/11-editorial-inventory.md` |
| Dominios y sitios | `docs/04-multisite.md` |
| Entorno local | `docs/08-development.md` |
| Orden de trabajo | `docs/12-roadmap.md` |
| Despliegue | `docs/09-deployment.md` |
| Evidencia de la auditoría | `docs/research/current-state-audit.md` |
| Arquitectura histórica de TamboRed | `docs/ARCHITECTURE.md` |
