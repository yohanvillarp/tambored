# Evaluación de Agent Skills y configuración compartida (Cursor + Antigravity)

- **Fecha de consulta:** 3 de diciembre de 2026
- **Alcance:** Evaluación de `dirnbauer/typo3-skills`, contribuciones de Netresearch, verificación real de descubrimiento y uso de las 11 skills ya instaladas por Cursor en `.agents/skills/`, compatibilidad con Antigravity y Cursor, licencias y riesgos.
- **Restricción cumplida:** No se instalaron skills, plugins, MCP ni scripts adicionales, y no se modificaron archivos de Cursor.

---

## 1. Verificación real de descubrimiento en Antigravity (3 de diciembre de 2026)

Se comprobó directamente en esta sesión de Antigravity:

1. **Reglas del proyecto (`AGENTS.md`):** Cargadas automáticamente en el contexto del agente como regla activa del espacio de trabajo.
2. **Skills instaladas en `.agents/skills/`:** Las **11 skills** incorporadas por Cursor fueron **descubiertas automáticamente** por Antigravity con su `name` y `description` (progressive disclosure):
   - `typo3-backend-rights`
   - `typo3-content-blocks`
   - `typo3-datahandler`
   - `typo3-playwright`
   - `typo3-security`
   - `typo3-site-conformance`
   - `typo3-testing`
   - `typo3-typoscript-ref`
   - `typo3-v14-reference`
   - `typo3-vite`
   - `typo3-workspaces`
3. **Lectura y uso verificado:** Se leyeron directamente `.agents/skills/typo3-v14-reference/SKILL.md`, `.agents/skills/typo3-security/SKILL.md` y `.agents/skills/PROVENANCE.md`. El contenido es consistente con TYPO3 14.3.x, cita changelogs concretos (`#108345`, `#108055`, `#110358`) y exige verificar las clases contra `vendor/`.
4. **¿Se necesita configuración adicional?** **No.** Según el sistema de personalización de Antigravity (`agy-customizations`), `.agents/skills/*/SKILL.md` y `AGENTS.md` son ubicaciones de descubrimiento nativas de Antigravity. Los enlaces simbólicos en `.gemini/skills/` (para Gemini CLI) y `.cursor/skills/` (para Cursor) no generan duplicación en Antigravity porque el motor deduplica por ruta resuelta.

---

## 2. Evaluación de `dirnbauer/typo3-skills` y skills de Netresearch

- **Origen verificado:** `https://github.com/dirnbauer/typo3-skills` (commit fijado `c158583b32f4b62a627bffde4bd2f2ace7b476d8` del 5 de noviembre de 2026).
- **Licencia:** Doble licencia debidamente conservada en `.agents/skills/`:
  - `LICENSE-MIT` para código, scripts y configuración.
  - `LICENSE-CC-BY-SA-4.0` para el contenido de `SKILL.md` y documentación (requiere atribución y ShareAlike si se modifica).
- **Aporte de Netresearch y webconsulting:** Varias skills de este repositorio incorporan conocimiento verificado de Netresearch y webconsulting (p. ej. `typo3-v14-reference`, `typo3-security`, `typo3-site-conformance`, `typo3-testing`, `typo3-workspaces`). Aportan un valor alto porque previenen errores frecuentes de modelos entrenados con TYPO3 v11/v12 (como usar `StandaloneView`, `ext_emconf.php` en extensiones nuevas, `INCLUDE_TYPOSCRIPT` en lugar de `@import`, o concatenación de assets eliminada en v14).

### Matriz de evaluación de las skills para Cauce

| Skill | Utilidad real en Cauce | Riesgos / Precauciones | Veredicto |
|---|---|---|---|
| `typo3-v14-reference` | **Muy alta.** Referencia de PHP 8.4, `ViewFactory`, PSR-14, TCA, QueryBuilder y `composer.json` sin `ext_emconf.php`. | Si discrepa con `vendor/` en 14.3.12, manda `vendor/`. | **Mantener activa** |
| `typo3-datahandler` | **Alta.** Base de `tambored:sites:ensure` y futuras importaciones CLI idempotentes. | Recordar la regla de `AGENTS.md`: no usar `DataHandler` para escrituras anónimas públicas. | **Mantener activa** |
| `typo3-typoscript-ref` | **Alta.** Site Sets, `PAGEVIEW`, Fluid 5, configuración por portal. | Ninguno relevante. | **Mantener activa** |
| `typo3-security` | **Muy alta.** Checklist concreto de `settings.php`, `trustedHostsPattern`, CSP, `enforceAllowedFileExtensions` y QueryBuilder. | Contiene valores de ejemplo (`lockIP`, etc.) que deben adaptarse al proxy de producción. | **Mantener activa** |
| `typo3-workspaces` | **Media.** Útil si se conectan comunicados institucionales al flujo de workspaces ya existente. | No aplicar a reportes ciudadanos. | **Mantener activa** |
| `typo3-backend-rights` | **Media-alta.** Referencia para aislar editores por sitio (`tambopata`, `participa`, `transparencia`, `ambiente`). | **No ejecutar** sus scripts de escritura ni fusionar grupos existentes sin autorización. | **Mantener como referencia** |
| `typo3-content-blocks` | **Alta (Fase 2).** Guía directa cuando se incorpore `friendsoftypo3/content-blocks` para bloques reutilizables. | No asume que el paquete esté instalado hasta su incorporación. | **Mantener activa** |
| `typo3-vite` | **Alta (Fase 1–2).** Guía directa para el build moderno con Vite 7 + TypeScript tras la eliminación de concatenación en v14. | Seguir sus patrones al configurar Vite en `tambored_sitepackage`. | **Mantener activa** |
| `typo3-testing` / `typo3-playwright` | **Alta (Transversal).** Guía de pruebas funcionales PHPUnit y E2E de navegador para calidad continua. | Contiene contraseña de fixture `Joh316` en ejemplos ajenos; no usar ni ejecutar `setup-testing.sh`. | **Mantener activa** |
| `typo3-site-conformance` | **Baja-media (asesoría).** Sirve como checklist de Docker/Compose y secretos. | **No adoptar su stack opinado** (Valkey, Ofelia, Concourse, registro privado de Netresearch); excede el alcance académico. | **Mantener solo como checklist** |
| `typo3-ddev` *(excluida por Cursor)* | **Nula / perjudicial.** Asume MariaDB 10.11, PHP 8.3, `DROP DATABASE` e instaladores `curl \| sh`. | Peligrosa para este repositorio. | **Bien excluida; no añadir** |

---

## 3. Brechas detectadas (skills útiles que faltan, sin instalar aún)

En el conjunto actual de 11 skills hay excelente cobertura de TYPO3 backend/core, pero no existe una skill específica de:
1. **Accesibilidad web (WCAG 2.1 AA) para portales públicos y mapas.**
2. **Contratos de Meta Model API (`muse-spark-1.3`, `sam-3.1`) específicos de Cauce.**

**Recomendación:** No instalar repositorios de terceros no auditados para cubrir estas brechas. Los documentos `docs/research/meta-muse-capabilities.md` y `docs/research/design-direction.md` ya cubren esa guía de forma auditable, y cuando empiece la implementación de `cauce_ai` y del sistema de diseño se puede crear una skill interna del proyecto en `.agents/skills/cauce-conventions/SKILL.md` (propia, sin dependencias externas) para consolidar contratos de IA y reglas WCAG 2.1 AA.

---

## 4. Compatibilidad de configuración compartida

La arquitectura ya implementada por Cursor cumple con las mejores prácticas de ambos agentes:
- `AGENTS.md` en la raíz: leído tanto por Cursor como por Antigravity.
- `.agents/skills/<skill>/SKILL.md`: fuente canónica única versionada en Git, con `PROVENANCE.md` y licencias.
- `.cursor/skills/` y `.gemini/skills/`: enlaces simbólicos relativos hacia `../../.agents/skills/`.
- **Regla de seguridad ya bien aplicada:** Prohibición explícita en `AGENTS.md` y `PROVENANCE.md` de ejecutar scripts de descarga o mutación incluidos en skills (`install.sh`, `lookup.sh --update`, `fetch-docs.sh`, `setup-testing.sh`).

---

## 5. Fuentes consultadas (3 de diciembre de 2026)

- Repositorio de origen: https://github.com/dirnbauer/typo3-skills
- Sistema de personalización de Antigravity (`agy-customizations` built-in skill y documentación de descubrimiento de `.agents/` y `AGENTS.md`)
- Archivos locales verificados: `AGENTS.md`, `.agents/skills/PROVENANCE.md`, `.agents/skills/typo3-v14-reference/SKILL.md`, `.agents/skills/typo3-security/SKILL.md`
