# 05 — Guía frontend (Inertia + Vue 3)

## 1. Estructura

```
resources/js/
├── app.js → app.ts (F0-09)        # createInertiaApp + Pinia + layout por defecto (MainLayout)
├── Layouts/                       # MainLayout (app), AuthLayout, AdminLayout, PublicLayout (sin chrome)
├── Components/
│   ├── ui/                        # SISTEMA DE DISEÑO: BaseButton, BaseInput, BaseModal, BaseSheet, BaseTabs,
│   │                              #   Tooltip, Toast, Dropdown, ColorPicker, Slider, EmptyState… (ver 15)
│   └── layout/                    # AppHeader, AppSidebar, AppFooter
├── Composables/                   # useTheme, useToast, useHotkeys, useEntitlements, usePermissions…
├── Stores/                        # stores globales Pinia: auth?, toast
├── Services/http.ts               # axios configurado + getErrorCode()/getFieldErrors()
├── Utils/                         # color, format, date…
├── Types/                         # page-document.ts, user.ts, api.ts (tipos globales)
├── Constants/                     # errores (code → mensaje en español), rutas públicas…
└── Pages/<Feature>/               # lo que Inertia resuelve: Inertia::render('<Feature>/Views/<Vista>')
    ├── Views/                     # componentes de pantalla (reciben props del controlador)
    ├── Components/
    ├── Composables/
    ├── Services/                  # llamadas HTTP de la feature (xxx.service.ts)
    ├── Stores/                    # Pinia (setup store) si hay estado compartido
    └── Types/
```

Features: `Auth`, `Dashboard`, `Editor` (se separa de `Pages` en F3-02), `PublicPage` (hoy `Pages/Views/Show.vue`),
`Templates`, `Sharing`, `Billing`, `Rsvp`, `Menus`, `Admin`, `Settings`. Hoy existen `Auth`, `Pages` (editor + vista pública),
`QR` y `Home.vue` suelto; el resto son carpetas vacías.

> `ARCHITECTURE.md` lista PrimeVue, Zod, Vue Sonner y Floating UI, pero **no están instalados**. Recomendación: no usar
> PrimeVue; sistema de diseño propio con Tailwind 4 y tokens ([15](15-diseno-ui.md)). Cualquier paquete nuevo se registra
> en [18](18-herramientas-stack.md).

## 2. Inertia: qué va por dónde

| Necesidad | Cómo |
|-----------|------|
| Mostrar una pantalla | Ruta GET en Laravel → `Inertia::render('Feature/Views/X', $props)`; la vista recibe props con `defineProps` |
| Navegar | `<Link href="…">` o `router.visit()` de `@inertiajs/vue3` (nunca `window.location` salvo enlaces externos) |
| Formularios de pantalla (login, registro, ajustes) | `useForm()` de Inertia: errores de validación llegan solos a `form.errors` |
| Editor, autosave, subir archivos, acciones rápidas | Endpoint JSON `/api/*` desde `Services/*.service.ts` con axios |
| Datos globales (usuario, roles, permisos, plan) | `usePage().props.auth` / `entitlements` (compartidos por `HandleInertiaRequests`) |
| Recargar parte de las props | `router.reload({ only: ['pages'] })` |
| Título/meta en el navegador | `<Head>`; **las meta Open Graph de la página pública se renderizan en el servidor** (Blade raíz, F4-10) porque los bots de WhatsApp/Facebook no ejecutan JS |

CSRF: Laravel pone la cookie `XSRF-TOKEN` y axios la reenvía como `X-XSRF-TOKEN` automáticamente (misma origen). No hay tokens en `localStorage`.

## 3. Reglas

1. **Vistas delgadas**: una vista compone componentes y llama a stores/composables. Objetivo < 150 líneas; ningún `.vue` > 250 líneas.
2. **Lógica fuera de los `.vue`**: estado y reglas en `Stores/` o `Composables/`; formateo en `Utils/`.
3. **HTTP solo en `Services/`** (feature o global), usando `Services/http.ts`. Nunca `fetch`/`axios` dentro de un componente
   (hoy `Home.vue` lo hace → se corrige al tocarlo).
4. **Componentes base primero**: antes de escribir un botón/input/modal, usa `Components/ui`. Si falta, se crea ahí.
5. **Tipos del documento de página** se importan de `@/Types/page-document`, nunca se redefinen.
6. **Código nuevo en TypeScript**: `<script setup lang="ts">`, `defineProps<…>()`, `defineEmits<…>()` tipados (TS y `vue-tsc` desde F0-09).
   El código JS existente se migra cuando se toca.
7. **Textos de UI en español** (literales en la plantilla hasta F9-01).
8. **Permisos/planes en UI**: `usePermissions().can('pages:moderate')` y `useEntitlements().has('rsvp')` para mostrar candados;
   la verificación real es del backend.
9. `BaseButton` debe tener `type="button"` por defecto; dentro de `<form>` usar `type="submit"` explícito.
10. **No** usar `alert()`/`confirm()` nativos: `useToast()` y `BaseConfirm`. **No** `console.log` de depuración.
11. **Accesibilidad**: todo botón de solo ícono lleva `aria-label` y tooltip.
12. **Prohibido `v-html`** salvo en el elemento `rich-text` con HTML saneado ([11](11-seguridad.md)).

## 4. Estado (Pinia)

Pinia **no está instalado todavía** (F0-09). Stores previstos (setup stores):

| Store | Ubicación | Contenido |
|-------|-----------|-----------|
| `toast` | `Stores/toast.store.ts` | Cola de notificaciones |
| `editor` | `Pages/Editor/Stores/editor.store.ts` | documento, tarjeta activa, selección, historial (undo/redo), zoom, estado de guardado |
| `media` | `Pages/Editor/Stores/media.store.ts` | biblioteca del usuario, subidas en curso |

El usuario y el plan **no** van en un store: vienen en las props compartidas de Inertia (siempre frescas en cada visita).
El store del editor es el más importante; su diseño está en [07 §8](07-editor-especificacion.md).

## 5. Ejemplo de servicio y uso

```ts
// resources/js/Pages/Editor/Services/pages.service.ts
import { http } from '@/Services/http'
import type { PageDocument } from '@/Types/page-document'

export async function updatePage(uuid: string, payload: { title: string; document: PageDocument }) {
  const { data } = await http.put(`/api/pages/${uuid}`, payload)
  return data.data as { uuid: string; title: string; updatedAt: string }
}
```

```ts
// resources/js/Services/http.ts
import axios, { AxiosError } from 'axios'
export const http = axios.create({ headers: { Accept: 'application/json' } })
export function getErrorCode(e: unknown): string | null {
  return (e as AxiosError<{ code?: string }>)?.response?.data?.code ?? null
}
```

El código de error se traduce a texto en `Constants/errors.ts` (`PLAN_LIMIT_REACHED` → "Llegaste al límite de tu plan…").

## 6. Alias e importaciones

| Alias | Ruta |
|-------|------|
| `@` | `resources/js/` (configurar en `vite.config.js` y `tsconfig.json` en F0-09) |

Hoy los imports son relativos (`../../Components/ui/BaseButton.vue`); el código nuevo usa `@/Components/ui/BaseButton.vue`.
Ojo con mayúsculas: en Linux (producción) `components/` ≠ `Components/` (ya rompió un deploy, commit `fa9203f`).

## 7. Rendimiento

- `import.meta.glob('./Pages/**/*.vue')` ya divide por página: el editor solo se descarga en `/canvas`.
- La página pública debe cargar lo mínimo: solo los `Render.vue` de los elementos (sin paneles de propiedades). Por eso
  cada elemento separa `Render.vue` de `Properties.vue` ([07 §5](07-editor-especificacion.md)).
- Imágenes con `loading="lazy"` y `decoding="async"` en la página pública; servir la conversión `web` de medialibrary.
- Fuentes de Google cargadas bajo demanda según las usadas en el documento.
