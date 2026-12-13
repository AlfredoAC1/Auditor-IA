# Sistema de diseño Auditor-IA — Editorial jurídico

Aplica a TODA vista Blade, componente, CSS o JS de interfaz. Referencias: Harvey AI, Casetext,
publicaciones jurídicas editoriales. Objetivo: autoridad, precisión, sobriedad. Nada que parezca
"app generada por IA".

## 1. Tokens (definidos en `resources/css/app.css` → `@theme`)

Usar SIEMPRE los tokens semánticos. Prohibido escribir hex sueltos en vistas (`text-[#...]`, `bg-[#...]`).

| Token Tailwind | Valor | Rol |
|---|---|---|
| `bg-canvas` | `#FAF9F6` | Lienzo de página (nunca blanco puro de fondo) |
| `bg-surface` | `#FFFFFF` | Tarjetas, tablas, modales, paneles |
| `border-line` | `#E5E2DC` | Único borde estándar (1px) |
| `bg-subtle` | `#F4F2EE` | Zonas hundidas: cabeceras de tabla, inputs deshabilitados, hover de filas |
| `text-ink` | `#1C1917` | Títulos y texto principal (nunca `#000`) |
| `text-ink-muted` | `#57534E` | Metadatos, texto secundario, labels |
| `text-ink-subtle` | `#78716C` | Placeholders, notas al pie (solo ≥ 13px) |
| `accent` | `#78350F` / hover `accent-hover` `#5C280B` | **Quirúrgico**: CTA primario, estado activo, marcador clave |
| `accent-soft` | `#F5EDE6` | Fondo de ítem activo en navegación |
| `risk` / `risk-soft` | `#B45309` / `#FEF3C7` | Cláusulas de riesgo, advertencias |
| `compliance` / `compliance-soft` | `#166534` / `#F0FDF4` | Cumplimiento, estados correctos |
| `critical` / `critical-soft` | `#991B1B` / `#FEF2F2` | Riesgo alto, errores, acciones destructivas |

Reglas de uso del acento:
- Máximo **un** CTA primario (`x-ui.button variant="primary"`) por bloque visual.
- El acento no se usa para decorar (iconos, títulos, fondos grandes).

## 2. Tipografía

- `font-serif` → **Newsreader** (variable). Solo `h1`, `h2`, cifras destacadas y citas del dictamen.
- `font-sans` → **Inter** (variable). Toda la interfaz, tablas, formularios y lectura de documentos.
- `font-mono` → **JetBrains Mono**. Solo artículos legales (`Art. 1545 CC`), RUT, IDs, hashes.
  Nunca para párrafos, botones ni labels.
- Fuentes autoalojadas vía `@fontsource` (Vite). Prohibido enlazar Google Fonts u otros CDNs.
- Escala: `text-xs` (12) metadatos · `text-sm` (14) UI · `text-base` (16) lectura · `text-xl`/`2xl` h3 ·
  `text-3xl`–`text-5xl` serif h2/h1. Lectura de documentos: `max-w-[68ch]`, `leading-relaxed`.
- Eyebrows/overlines: `text-xs font-medium text-ink-muted` (sin `uppercase tracking-widest` decorativo).

## 3. Geometría y elevación

- Radios: `rounded-md` (6px) controles · `rounded-lg` (8px) superficies. `rounded-full` solo avatares
  y puntos de estado. **Prohibido** `rounded-xl`, `rounded-2xl`, `rounded-3xl`.
- Bordes: `border border-line`. Sin bordes dobles (`border-2`) salvo foco.
- Sombras: ninguna por defecto. `shadow-hairline` solo en dropdowns, popovers y modales.
- Padding editorial generoso: tarjetas `p-6`–`p-10`, secciones `py-20`–`py-28`.

## 4. Prohibido

Gradientes (`bg-gradient-*`, `from-*`/`to-*`), glow/`drop-shadow` decorativo, `blur`/`backdrop-blur`,
fondos oscuros de página, `dark:` variants, `shadow-brutal*`, `animate-pulse`/`animate-bounce`
decorativos, emojis en UI, iconos dentro de círculos de colores, neón, `text-black`/`#000`.

## 5. Componentes canónicos (reutilizar antes de escribir clases)

- `<x-ui.button variant="primary|secondary|ghost|danger" size="sm|md|lg" href="...">`
- `<x-ui.card padding="md|lg">`
- `<x-ui.badge tone="neutral|accent|risk|compliance|critical">`

## 6. Accesibilidad y movimiento

- Contraste AA mínimo. Foco visible: `focus-visible:outline-2 outline-offset-2 outline-accent`.
- Respetar `prefers-reduced-motion` (sin autoplay ni transiciones largas).
- Transiciones ≤ 150ms, solo `colors`/`opacity`.

## 7. Guardrail

`tests/Feature/DesignSystemComplianceTest.php` escanea `resources/views` y falla ante patrones
prohibidos. No añadir vistas a su allowlist; corregir la vista.

## 8. Interactividad

Alpine.js (registrado en `resources/js/app.js`) para comportamiento nuevo. Componentes complejos van en
`resources/js/components/*.js` como `Alpine.data(...)`. Sin jQuery ni librerías de UI pesadas.

