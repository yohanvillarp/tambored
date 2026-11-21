# Contribución a TamboRed

## Mensajes de commit

Los mensajes se escriben en español y siguen Conventional Commits:

```text
tipo(ámbito): descripción en español
```

El ámbito es opcional. Los tipos no se traducen:

`feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.

Válidos:

- `feat(multisitio): incorpora el portal ambiental`
- `feat(seguridad): configura permisos editoriales`
- `fix(typo3): corrige la configuración del sitio`
- `refactor(fluid): extrae componentes reutilizables`
- `docs: actualiza la documentación técnica`
- `chore(git): configura Husky y Commitlint`

Inválidos:

- `actualiza el sitio`
- `Feat: Agrega portal.`
- `feature(git): configura husky`

## Hooks

Husky ejecuta dos comprobaciones locales:

- `pre-commit`: `git diff --cached --check` (espacios en blanco y conflictos en el índice).
- `commit-msg`: Commitlint valida la primera línea del mensaje.

No instalan dependencias ni ejecutan la batería de TYPO3.

## Después de clonar

Se necesita Node.js 22 o superior en el `PATH`.

```bash
npm install
git config --local commit.template .gitmessage
```

`npm install` ejecuta `prepare` y activa Husky solo en este repositorio. La plantilla de commits también es local: hay que repetir `git config --local commit.template .gitmessage` en cada clonación. No forma parte de la configuración global de Git.

## Commitlint manual

```bash
echo 'feat(git): configura husky y commitlint' | npx --no -- commitlint
npm run commitlint -- .git/COMMIT_EDITMSG
```
