# 15 — Diseño visual (UI/UX)

## 1. Dos mundos visuales

| Zona | Estilo | Por qué |
|------|--------|---------|
| **App** (dashboard, editor, admin, ajustes) | Neutro, claro por defecto con modo oscuro, un solo color de acento | El protagonista es el diseño del usuario |
| **Página pública** | Lo que el usuario diseñó; la plataforma solo aporta controles mínimos (botón de música, marca de agua) | Es la experiencia emocional |

## 2. Estado actual

- Paleta **oscura** "Deep Blue Night" definida **dos veces**:
  1. `config/palette.php` → inyectada como variables CSS (`--bg`, `--surface`, `--primary`…) en un `<style>` de
     `resources/views/app.blade.php`;
  2. duplicada a mano en `resources/css/app.css` dentro de `@theme` de Tailwind 4 (`--color-bg`, `--color-primary`…).
  Si se cambia una sin la otra, la app queda con dos colores distintos. La skill `.opencode/skills/design-palette.md`
  documenta ese esquema.
- Los paneles del editor (`TextPropertiesPanel`, `QRPropertiesPanel`, diálogos) usan grises y blancos literales
  (`bg-white`, `text-gray-*`, `border-gray-200`) que chocan con la paleta oscura (hubo commits solo para hacer legibles inputs).
- `EditorToolbar.vue` usa botones de colores distintos por tipo de elemento (ver [16 §1](16-rediseno-editor.md)).
- Tipografía en conflicto: Vite carga **Instrument Sans** (Bunny Fonts) y `app.css` la pone en `--font-sans`, pero
  `palette.php` declara `Inter` y `app.blade.php` la aplica al `body`.
- Íconos: SVG sueltos copiados en cada componente; emojis como íconos en algunos lugares.
- Animaciones de elementos (`float-heart`, `spin-star`…) como `@keyframes` en `app.css`; no hay soporte de `prefers-reduced-motion`.

## 3. Tokens (objetivo)

**Una sola fuente**: CSS. Variables en `resources/css/tokens.css` (importado por `app.css`) con valores para claro y oscuro,
expuestas a Tailwind 4 con `@theme inline` para usar clases (`bg-surface`, `text-muted`). Se retiran `config/palette.php`
y el `<style>` de `app.blade.php` (tarea dentro de F3-03; actualizar también la skill de `.opencode`).

```css
/* resources/css/tokens.css (forma) */
:root { --bg: #f8fafc; --surface: #ffffff; /* … */ }
:root[data-theme="dark"] { --bg: #0f172a; --surface: #1e293b; /* … */ }
@theme inline { --color-bg: var(--bg); --color-surface: var(--surface); /* … */ }
```

| Token | Claro | Oscuro | Uso |
|-------|-------|--------|-----|
| `--bg` | `#f8fafc` | `#0f172a` | Fondo de la app |
| `--surface` | `#ffffff` | `#1e293b` | Paneles, tarjetas |
| `--surface-2` | `#f1f5f9` | `#334155` | Hover, inputs, lienzo de fondo del editor |
| `--border` | `#e2e8f0` | `#334155` | Bordes |
| `--text` | `#0f172a` | `#f8fafc` | Texto principal |
| `--text-muted` | `#64748b` | `#94a3b8` | Secundario, etiquetas |
| `--primary` | `#4f46e5` (índigo 600) | `#818cf8` | Acción primaria, selección, foco |
| `--primary-contrast` | `#ffffff` | `#0f172a` | Texto sobre primario |
| `--success` / `--warning` / `--danger` / `--info` | `#16a34a` / `#d97706` / `#dc2626` / `#0891b2` | versiones 400 | Estados |
| `--selection` | `#ec4899` | `#f472b6` | Guías de alineación del editor |

Radio: `sm 6px`, `md 8px`, `lg 12px`, `xl 16px`. Sombras: `sm`, `md` (paneles flotantes), `lg` (modales).
Espaciado: escala de Tailwind (múltiplos de 4 px). Tipografía de la app: **Instrument Sans** (ya cargada por Vite);
se elimina la referencia a Inter. Tamaños 12 / 14 (base) / 16 / 20 / 24 / 32.

El modo (claro/oscuro/sistema) se guarda por usuario (preferencia en `localStorage` + `prefers-color-scheme`); el
composable existente `useTheme.js` se reescribe para leer/cambiar `data-theme`.

**Regla**: en componentes nuevos **no** usar colores literales de Tailwind (`bg-indigo-500`, `text-gray-400`, `bg-white`);
solo tokens (`bg-primary`, `text-muted`, `bg-surface`). Las excepciones (colores del usuario) vienen del documento de página.

## 4. Componentes base (`resources/js/Components/ui`)

Hoy existen `BaseButton.vue` y `BaseCard.vue` (y `BaseInput` documentado en la skill pero no presente). Objetivo:

| Componente | Variantes / notas |
|------------|-------------------|
| `BaseButton` | `primary`, `secondary`, `ghost`, `danger`; tamaños `sm/md/lg`; `loading`; `icon`; `type="button"` por defecto |
| `IconButton` | Siempre con `aria-label` + `Tooltip` |
| `BaseInput`, `BaseTextarea`, `BaseSelect`, `BaseCheckbox`, `BaseSwitch` | Con `label`, `hint`, `error` (compatibles con `form.errors` de Inertia `useForm`) |
| `NumberInput`, `Slider`, `ColorPicker`, `FontPicker` | Controles del inspector |
| `BaseTabs`, `Collapsible`, `Dropdown`, `Tooltip` | |
| `BaseModal`, `BaseSheet` (bottom sheet móvil), `BaseConfirm` | Foco atrapado, Esc cierra |
| `Toast` (`useToast`) | success / error / info; 4 s; también muestra los flash de Laravel |
| `EmptyState`, `Skeleton`, `Spinner` | Estados de carga y vacío **siempre** diseñados |
| `PlanBadge`, `LockedOverlay`, `UpgradeModal` | Funciones premium ([09](09-roles-suscripciones.md)) |

Las carpetas vacías `Components/{Alerts,Buttons,Cards,…}` de `ARCHITECTURE.md` no se usan para el sistema de diseño:
los componentes base viven en `Components/ui/` y los de estructura en `Components/layout/` (unificación en F0-11).

Íconos: **lucide-vue-next** (consistentes, tree-shakeable). Emojis solo como contenido del usuario o decoración de plantillas,
no como íconos de la UI. No se adopta PrimeVue (listado en `ARCHITECTURE.md` pero no instalado): el sistema de diseño es propio
sobre Tailwind (ver [18](18-herramientas-stack.md)).

## 5. Tono y textos

- Español neutro, cercano, tuteo: "Crea tu invitación", "¡Listo! Tu página está publicada 🎉".
- Botones con verbo: "Publicar", "Descargar QR", "Confirmar asistencia".
- Errores que dicen qué hacer: "La imagen pesa más de 5 MB. Prueba con una más liviana o mejora a Pro."
- Celebrar los hitos (publicar, primera confirmación recibida) con microanimaciones discretas.
- Hoy hay textos en inglés en la UI ("Page Editor", "Shape properties", "My page") → se traducen al tocar cada pantalla.

## 6. Accesibilidad

- Contraste AA (4.5:1 texto normal) en la app; el editor avisa si un texto del usuario tiene bajo contraste con su fondo.
- Foco visible (`ring-2 ring-primary`), navegación por teclado completa en la app.
- `prefers-reduced-motion`: desactivar las animaciones de elementos y efectos (agregar en `app.css`).
- Página pública: los textos son texto real (no imágenes) → lectores de pantalla; `alt` editable en imágenes;
  `<html lang="es">` (hoy toma `APP_LOCALE=en`, D2).

## 7. Responsive

Breakpoints Tailwind: `sm 640`, `md 768`, `lg 1024`, `xl 1280`. App: dashboard fluido; editor completo ≥ 1024, modo
móvil < 768 ([16 §4](16-rediseno-editor.md#4-editor-en-móvil--768-px)). Página pública: diseñada para 360–430 px
(hoy `Show.vue` escala tarjetas de 800 px con un mínimo de 40 %), se ve bien hasta escritorio (ancho máx. configurable).
