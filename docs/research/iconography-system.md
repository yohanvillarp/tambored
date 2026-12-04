# Sistema integral de iconografía — Cauce

- **Fecha de consulta:** 3 de diciembre de 2026
- **Decisión adoptada:** **Phosphor Icons (`@phosphor-icons/core`)** como biblioteca principal compilada en un **sprite SVG local curado**, manteniendo la Icon API nativa de TYPO3 para el backend administrativo.

---

## 1. Evaluación comparativa de bibliotecas

| Biblioteca | Variantes / Estilo | Licencia | Ajuste a Cauce | Decisión |
|---|---|---|---|---|
| **Phosphor Icons** (`@phosphor-icons/core`) | 6 pesos (`thin`, `light`, `regular`, `bold`, `fill`, `duotone`) sobre grilla 256×256. | **MIT** | **Óptimo.** `Duotone` aporta profundidad editorial para los 7 portales e hitos sin encajonar iconos en cajas de color; `Regular`/`Light` resuelven controles funcionales con sobriedad. | **Seleccionada (principal)** |
| **Iconoir** | Trazo limpio ligeramente redondeado (24px), ~1,700 iconos. | **MIT** | Bueno, pero sin variante `Duotone` nativa para diferenciar identidad de portales vs. controles. | Descartada |
| **Tabler Icons** | ~6,000 iconos outline/filled (24px). | **MIT** | Muy completo para dashboards empresariales, pero estética más rígida/administrativa y sin `Duotone`. | Descartada |
| **Lucide** | Fork de Feather (24px, trazo 2px), ~1,800 iconos. | **ISC** | Muy asociado a plantillas genéricas SaaS/`shadcn`; carece de `Duotone` y pesos variados. | Descartada |
| **Material Symbols** | Fuente variable (Google), ~15,000 iconos. | **Apache 2.0** | Estética fuertemente ligada al ecosistema Google/Android; requiere fuente pesada o extracción manual. | Descartada |
| **Iconify** | Meta-agregador de +200 colecciones. | **Mixta** (MIT motor; licencias dispares por set) | Riesgo de mezclar estilos inconsistentes y depender de runtime CDN si no se compila. | Descartada |
| **Mapbox Maki** | ~100 marcadores cartográficos de precisión para mapas. | **BSD 2-Clause** | Excelente complemento **solo** si en el futuro se requieren pines cartográficos especializados de POIs en Turismo/Ambiente. | **Opcional futura solo para POIs en mapa** |

---

## 2. Arquitectura en TYPO3 (sin React, sin CDN, sin duplicación)

1. **Dependencia de desarrollo únicamente:** `@phosphor-icons/core` (MIT) en `devDependencies` de `package.json`. No se envía la biblioteca completa al navegador.
2. **Sprite SVG curado local:** `scripts/build-icons.mjs` extrae exclusivamente los **42 iconos semánticos** necesarios y genera `packages/tambored_sitepackage/Resources/Public/Icons/cauce-sprite.svg` (~20 KB total, cacheable por el navegador).
3. **Componente reutilizable Fluid:** `Partials/Icon.fluid.html` centraliza el renderizado (`<use href="...cauce-sprite.svg#ic-{name}" />`), con `aria-hidden="true"` y `focusable="false"` por defecto.
4. **Backend TYPO3:** Los módulos administrativos conservan la **Icon API nativa de TYPO3 v14**.
5. **Reglas visuales y de movimiento:**
   - **Portales e identidad temática:** variante `Duotone` en `26px–32px`, integrados directamente sobre el fondo (sin círculos ni cuadrados decorativos), tintados con `--portal-accent` / `--row-accent`.
   - **Controles funcionales (navbar, formularios, búsqueda, estados):** variante `Regular` o `Fill` en `16px–20px`.
   - **Motion:** microinteracciones discretas solo ante eventos reales (hover direccional en flechas, rotación del chevron al abrir el Popover, confirmación visual al analizar o enviar un reporte), respetando `prefers-reduced-motion`.
