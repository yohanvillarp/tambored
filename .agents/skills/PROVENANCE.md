# Procedencia de las skills

Origen: [dirnbauer/typo3-skills](https://github.com/dirnbauer/typo3-skills).

Commit copiado: `c158583b32f4b62a627bffde4bd2f2ace7b476d8` (5 de noviembre de 2026, `main`).

No se ejecutó `install.sh` ni ningún otro instalador del repositorio. Los directorios se copiaron después de leer cada `SKILL.md` y de buscar instrucciones de borrado de bases, tuberías `curl | sh` y credenciales embebidas. El texto se conserva como en ese commit, espacios incluidos. El hook `pre-commit` no reescribe `.agents/skills/` para no alterar la copia.

## Licencia

El repositorio declara una licencia dividida. Las copias están en este directorio:

- `LICENSE-MIT`: código, scripts y configuración.
- `LICENSE-CC-BY-SA-4.0`: contenido de las skills, incluido `SKILL.md`.

Varias skills añaden `license: MIT / CC-BY-SA-4.0` en su frontmatter y citan a webconsulting o a Netresearch. Esos avisos se conservan dentro de cada directorio. Al modificar una skill hay que mantener la atribución y la licencia ShareAlike del contenido.

## Incluidas

| Skill | Motivo en Cauce |
|---|---|
| `typo3-v14-reference` | API de la versión instalada. Manda el código de `vendor/` si discrepa. |
| `typo3-datahandler` | Altas idempotentes de páginas desde CLI. |
| `typo3-typoscript-ref` | Site Sets, PAGEVIEW y Fluid ya usados por el site package. |
| `typo3-security` | Hosts confiables, Install Tool y salida pública. |
| `typo3-site-conformance` | Lista de comprobación de un proyecto desplegable. Es asesoría, no el diseño de Cauce. |
| `typo3-workspaces` | Workspaces editoriales que ya existen. |
| `typo3-backend-rights` | Referencia para permisos futuros. No autoriza a fusionar grupos ni a ejecutar sus scripts de escritura. |
| `typo3-content-blocks` | Referencia si más adelante hay bloques. No instala `friendsoftypo3/content-blocks`. |
| `typo3-testing` | Referencia de pruebas. Las contraseñas `Joh316` de sus ejemplos son de fixtures ajenos y no se usan aquí. |
| `typo3-vite` | Referencia para un build futuro. El CSS actual del site package sigue siendo válido. |
| `typo3-playwright` | Referencia para pruebas de navegador futuras. No descarga navegadores en esta fase. |

## Excluida

`typo3-ddev` no se incorporó. Su guía asume varias instalaciones TYPO3, MariaDB 10.11 y PHP 8.3, publica la contraseña de demostración `Joh316`, propone `DROP DATABASE` y enlaza instaladores por tubería. Nada de eso es compatible con este proyecto.

## Diseño, interacción y accesibilidad

| Skill y ruta | Finalidad en Cauce | Fuente y revisión | Licencia y dependencias | Adaptación local |
|---|---|---|---|---|
| `.agents/skills/frontend-design/` | Dirección artística, tipografía, composición editorial y revisión visual adaptable a Fluid y CSS. | Anthropic · [anthropics/skills](https://github.com/anthropics/skills/tree/c82f95bc9d46711013adb11f692bcd915f559ce0/skills/frontend-design) · `c82f95bc9d46711013adb11f692bcd915f559ce0` | Apache-2.0 · `LICENSE.txt` original · Sin dependencias adicionales. | Copia íntegra. |
| `.agents/skills/animate/` | Propósito, duración, interrupción, transiciones y movimiento reducido. Los ejemplos transferibles se aplican a CSS o a Motion para JavaScript. | Emil Kowalski · [emilkowalski/skills](https://github.com/emilkowalski/skills/tree/f2a50de0df80919bea4a498af1c7d2b38bce5ebf/skills/animate) · `f2a50de0df80919bea4a498af1c7d2b38bce5ebf` | MIT · `LICENSE` del repositorio · Motion ya existe en el proyecto. | Se retiró la respuesta fija inicial, se priorizaron los controles existentes sobre elegir otra biblioteca y se enlazó la guía de coreografía en el commit fijado. |
| `.agents/skills/forms/` | Etiquetas, validación, recuperación de errores y estados de envío para reportes y trámites. | Mike Gifford · [mgifford/accessibility-skills](https://github.com/mgifford/accessibility-skills/tree/3f7adea8127056fbff1e00ba6784acf39cf9cd81/skills/forms) · `3f7adea8127056fbff1e00ba6784acf39cf9cd81` | AGPL-3.0 · `LICENSE` del repositorio · Sin dependencias adicionales. | Copia íntegra con `SYNC.md` para mantener la atribución y el origen de las referencias. |
| `.agents/skills/maps/` | Mapas Leaflet utilizables con teclado y alternativas sincronizadas para directorios, rutas e indicadores territoriales. | Mike Gifford · [mgifford/accessibility-skills](https://github.com/mgifford/accessibility-skills/tree/3f7adea8127056fbff1e00ba6784acf39cf9cd81/skills/maps) · `3f7adea8127056fbff1e00ba6784acf39cf9cd81` | AGPL-3.0 · `LICENSE` del repositorio · Leaflet ya existe en el proyecto. | Se enlazó la guía SVG en el commit fijado y se conservó `SYNC.md`. |

Se revisaron los archivos de las cuatro skills, incluidas las recetas, la documentación de sincronización y las licencias. La instalación contiene Markdown y licencias. Se copiaron los archivos del commit fijado sin ejecutar instaladores, scripts ni ejemplos de terceros. Las referencias hacia otras skills son documentación opcional y no instalan paquetes.

Entre las candidatas descartadas, la skill oficial de [Motion AI Kit](https://github.com/motiondivision/ai-kit) necesita su MCP, la de [MapSnippets](https://github.com/mapsnippets/leaflet-skill) impone MapLibre y MapTiler, y la de [Microsoft](https://github.com/microsoft/a11y-llm-eval/tree/main/config/skills/building-accessible-ui) propone instalar herramientas de prueba cuando faltan. La alternativa de [Paul Razvan Berg](https://github.com/PaulRBerg/agent-skills/tree/main/skills/frontend-design) parte de escritorio y duplica la dirección artística. La [guía de Vercel](https://github.com/vercel-labs/agent-skills/tree/main/skills/web-design-guidelines) se solapa con la selección y contiene reglas específicas de React y Tailwind. Para verificación visual se conserva `typo3-playwright`.

## Descubrimiento y compatibilidad

Antigravity CLI 1.5.25 y Codex CLI 0.174.0 usan la copia canónica de `.agents/skills/<nombre>/SKILL.md`. La ruta compartida y el frontmatter `name` / `description` siguen la [documentación de Antigravity](https://antigravity.google/docs/skills/), la [de Codex](https://learn.chatgpt.com/docs/build-skills#where-codex-loads-local-skills) y la [especificación Agent Skills](https://agentskills.io/specification).

Desde la raíz del proyecto, abre `agy` y usa `/skills` para ver las skills. En una sesión abierta ejecuta `/skills reload` o inicia una conversación nueva. Se pueden invocar con `/frontend-design`, `/animate`, `/forms` y `/maps` seguidos de la tarea. En Codex usa `/skills` o menciona la skill con `$nombre`.

Se comprobaron las cuatro skills en el panel `/skills` de Antigravity y mediante `skills/list` del servidor local de Codex. Codex también enumeró las once skills TYPO3 originales.

Los enlaces existentes de `.cursor/skills/` y `.gemini/skills/` conservan la compatibilidad histórica de las skills TYPO3. Las nuevas skills usan solo la ruta compartida.

Reglas de este proyecto, por encima de cualquier skill:

- No reinstalar TYPO3 ni DDEV, no borrar la base y no ejecutar `lookup.sh --update`, `fetch-docs.sh`, `setup-testing.sh` ni los scripts que escriben grupos.
- `typo3-site-conformance` no impone Valkey, Ofelia, Concourse ni el registro de Netresearch.
- La documentación de TYPO3 14.3.12 instalada y el código de `vendor/` prevalecen sobre la skill.
