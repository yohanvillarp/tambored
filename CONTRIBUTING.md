# Contribución a Cauce (`tambored`)

## Mensajes de commit

Los mensajes siguen **Conventional Commits** en español (o inglés técnico en descripciones breves cuando corresponda):

```text
tipo(ámbito): descripción concisa
```

El ámbito es opcional. Tipos permitidos:

`feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.

Ejemplos válidos:

- `feat(multisitio): incorpora el portal ambiental`
- `feat(seguridad): configura permisos editoriales`
- `fix(typo3): corrige la resolución dinámica del favicon`
- `refactor(fluid): extrae parciales reutilizables`
- `docs: actualiza la documentación técnica`

## Hooks locales

Husky ejecuta dos comprobaciones al hacer commit:

- `pre-commit`: `git diff --cached --check` (detecta conflictos y espacios sobrantes).
- `commit-msg`: Commitlint valida el formato de la primera línea.

## Configuración después de clonar

Requiere Node.js 22 o superior en el `PATH`.

```bash
npm install
git config --local commit.template .gitmessage
```

## Principios de desarrollo

- No modificar `vendor/` ni TYPO3 Core.
- Mantener el contenido editorial administrable desde TYPO3 (`tt_content`, FAL, Site Settings, XLIFF) en lugar de fijarlo en plantillas Fluid o TypeScript.
- No versionar secretos, `.env`, `config/system/settings.php`, `config/system/additional.php` ni exportaciones de base de datos o medios de producción.
- Validar configuración de sitios (`ddev exec php vendor/bin/typo3 site:validate`) después de modificar `config/sites/`.
