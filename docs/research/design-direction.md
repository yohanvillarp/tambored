# Dirección de diseño y sistema visual compartido — Cauce

- **Fecha de consulta:** 3 de diciembre de 2026
- **Estado:** Propuesta de dirección visual (no implementada ni aprobada definitivamente). No se han instalado dependencias frontend en esta fase.
- **Objetivo:** Definir una identidad visual amazónica, moderna, sobria y accesible compartida entre los siete portales de Cauce mediante Site Sets, Fluid y componentes progresivos.

---

## 1. Concepto visual: «Río, selva y cauce cívico»

Cauce representa el flujo ordenado entre ciudadanía, territorio e institución en Madre de Dios. La dirección visual se aleja tanto de la estética gubernamental burocrática tradicional (azul genérico + sellos oficiales) como de los dashboards genéricos generados por IA (fondos oscuros neón, gradientes violeta/cyan, tarjetas repetitivas sin jerarquía).

### Lo que Cauce SÍ es
- **Editorial y cívico:** Tipografía muy legible, jerarquía clara, alto contraste y espacio en blanco generoso (inspirado en sistemas de diseño público modernos como GOV.UK Design System, USWDS y sistemas editoriales contemporáneos, adaptado al contexto amazónico).
- **Amazónico sin clichés folclóricos:** Paleta inspirada en el verde profundo del bosque de Tambopata, tonos cálidos de tierra/arcilla fluvial y papeles minerales claros que garantizan descanso visual y legibilidad bajo sol intenso en teléfonos móviles.
- **Transparente:** Cada portal incluye una franja superior discreta pero permanente indicando: *«Prototipo académico independiente — Datos de demostración simulados»*.

### Lo que Cauce EVITA explícitamente
- Gradientes llamativos o fondos oscuros decorativos en portales ciudadanos.
- Copiar escudos, logotipos o nombres oficiales de la Municipalidad Provincial de Tambopata o del Gobierno Regional de Madre de Dios.
- Rejillas interminables de tarjetas idénticas con íconos genéricos.
- Widgets de chat flotantes en la esquina inferior derecha.
- Animaciones innecesarias que afecten accesibilidad (`prefers-reduced-motion`).

---

## 2. Sistema de tokens (base compartida + acento por portal)

### Paleta base compartida (WCAG 2.1 AA — contraste mínimo 4.5:1 en texto normal)

| Token CSS | Valor sugerido | Uso | Contraste sobre `#F8F7F4` |
|---|---|---|---|
| `--cauce-bg` | `#F8F7F4` (Piedra cálida) | Fondo principal de página | — |
| `--cauce-surface` | `#FFFFFF` | Superficies de formularios, tablas, fichas | — |
| `--cauce-surface-muted` | `#EFECE6` | Bandas secundarias, avisos, pies | — |
| `--cauce-ink` | `#16241E` (Bosque carbón) | Texto principal y encabezados | **14.8:1 (AAA)** |
| `--cauce-ink-muted` | `#4A5B53` | Metadatos, subtítulos, etiquetas | **6.6:1 (AA+)** |
| `--cauce-border` | `#D6D2C8` | Separadores sutiles y bordes de inputs | — |
| `--cauce-primary` | `#14533C` (Selva profunda) | Acción principal, enlaces, foco | **8.7:1 (AAA)** |
| `--cauce-primary-hover` | `#0E3D2C` | Hover de botones y enlaces | **11.6:1 (AAA)** |
| `--cauce-accent-earth` | `#B4532A` (Arcilla Madre de Dios) | Acento secundario, alertas de incidencia | **4.7:1 (AA)** |
| `--cauce-status-open` | `#9A3412` / fondo `#FFF1EB` | Reporte recibido / pendiente | AA |
| `--cauce-status-progress` | `#1E40AF` / fondo `#EFF6FF` | En intervención | AA |
| `--cauce-status-resolved` | `#166534` / fondo `#ECFDF5` | Resuelto con evidencia | AA |

### Diferenciación sutil por portal vía TYPO3 Site Settings

En lugar de crear 7 hojas de estilo separadas, el layout base Fluid imprime `data-portal="{settings.cauce.portalKey}"` en `<body>` y una variable CSS `--portal-accent` configurada en `config/sites/<portal>/settings.yaml`:

| Portal | `portalKey` | `--portal-accent` | Propósito visual |
|---|---|---|---|
| **Cauce** | `cauce` | `#14533C` (Selva profunda) | Identidad matriz de plataforma |
| **Tambopata** | `tambopata` | `#1D4E56` (Río profundo) | Confianza institucional y comunicados |
| **Participación** | `participa` | `#B4532A` (Arcilla) | Acción ciudadana inmediata y reportes |
| **Transparencia** | `transparencia` | `#2E4A3E` (Pizarra amazónica) | Datos, indicadores y documentos |
| **Servicios** | `servicios` | `#2B5B6C` (Agua serena) | Trámites y orientación clara |
| **Turismo** | `turismo` | `#8F5B14` (Ocre dorado) | Catálogo y exploración territorial |
| **Medio ambiente** | `ambiente` | `#1E6B3A` (Hoja viva) | Biodiversidad y reportes ambientales |

### Tipografía (legible, ligera y sin dependencias bloqueantes)
- **Títulos:** `Instrument Sans` o `Plus Jakarta Sans` (alojada localmente en `Resources/Public/Fonts/` en formato WOFF2 para privacidad y rendimiento, sin peticiones a Google Fonts).
- **Cuerpo e interfaz:** `Inter` o stack del sistema (`system-ui, -apple-system, sans-serif`) en `16px–18px` con `line-height: 1.6`.
- **Datos numéricos e indicadores:** `font-variant-numeric: tabular-nums` en todas las tablas y contadores de transparencia.

---

## 3. Arquitectura de componentes en TYPO3 v14.3

### Estrategia por capas (modular, mantenible y alineada con TYPO3 v14)

1. **Capa 1 — Base editorial SSR (Fluid + Site Sets + CSS/SCSS moderno):**
   - Reutiliza `packages/tambored_sitepackage` (manteniendo su clave técnica mientras no sea estrictamente necesario migrarla, evitando romper `config/sites/*/config.yaml`).
   - Layouts Fluid limpios (`Default.html`, `Home.html`) con navegación superior compartida entre los 7 portales (selector de portal compacto), franja permanente de prototipo académico, `<main id="contenido">` con enlace «Saltar al contenido» y pie unificado.
   - Tokens CSS con Custom Properties, Grid/Flexbox y enfoque mobile-first (botones táctiles mínimo `44x44px` para uso en calle con celular).

2. **Capa 2 — Bloques editoriales reutilizables (`friendsoftypo3/content-blocks` + Fluid):**
   - `fluid_styled_content` + plantillas propias de `EXT:news` y `cauce_reports` para el núcleo inicial.
   - Incorporar `friendsoftypo3/content-blocks` (`^2.4.10`) para definir de forma declarativa en YAML los bloques administrables por editores (Tarjeta de indicador, Ficha de documento PDF con citas, Bloque de trámite, Ficha de atractivo turístico, Banner territorial).

3. **Capa 3 — Islands interactivas aisladas (Vite 7 + TypeScript + Leaflet; React solo donde aporta valor real):**
   - **Pipeline de compilación recomendado:** Dado que TYPO3 v14 eliminó la concatenación y compresión de assets del Core (`#108055`), incorporar **Vite 7 + TypeScript** (siguiendo la skill local `typo3-vite`) compilando hacia `Resources/Public/Dist/` con hashing de assets y soporte limpio para módulos como Leaflet y `@meta-sam/parser`.
   - **Dónde SÍ usar islands interactivas:**
     1. **Asistente de reporte ciudadano (`participa`, `ambiente`):** subida/compresión de foto, análisis de Meta Muse, campos editables con etiqueta «Propuesto por IA — confirma o edita», selector de ubicación en mapa Leaflet, aviso de duplicados, captura de voz (`MediaRecorder`) y overlay de segmentación SAM 3.1 (`@meta-sam/parser`).
     2. **Mapa público interactivo (`participa`, `ambiente`, `transparencia`):** Leaflet + MarkerCluster + filtros por categoría/estado + drawer lateral o panel inferior móvil con detalle del reporte y slider antes/después.
     3. **Interfaz generativa acotada (`servicios` — Fase 3):** Renderizador de lista blanca de componentes estructurados (React o Preact island justificada por el estado dinámico multi-componente).

---

## 4. Requisitos de accesibilidad (WCAG 2.1 AA)

- **Navegación por teclado:** Foco visible (`outline: 3px solid var(--cauce-accent-earth); outline-offset: 2px`) en todos los controles, pestañas y pines accesibles del mapa.
- **Alternativa al mapa:** El mapa público debe incluir una vista en lista/tabla filtrable de reportes con los mismos datos, para usuarios de lector de pantalla o conexiones lentas.
- **Estados de IA accesibles:** Anunciar el progreso del análisis de fotografía mediante `aria-live="polite"` («Analizando fotografía…», «Sugerencia lista: Bache. Puedes modificarla antes de enviar.»).
- **Contraste y formularios:** Etiquetas `<label>` explícitas siempre visibles (no depender solo de `placeholder`), mensajes de error claros vinculados con `aria-describedby` y tamaños de toque ≥ 44 px.

---

## 5. Fuentes consultadas (3 de diciembre de 2026)

- TYPO3 14.3 Site Package Tutorial & Site Sets: https://docs.typo3.org/m/typo3/tutorial-sitepackage/14.3/en-us/
- Skill local `typo3-vite` (`.agents/skills/typo3-vite/SKILL.md`) sobre eliminación de concatenación/compresión en v14 (`#108055`)
- Skill local `typo3-content-blocks` (`.agents/skills/typo3-content-blocks/SKILL.md`)
- Documentación del proyecto: `docs/02-requirements.md`, `docs/03-architecture.md`
