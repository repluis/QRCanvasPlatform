# 07 — Especificación del editor y del documento de página

## 1. Conceptos

- **Página**: lo que se publica y se abre con el QR. Tiene ajustes globales y **tarjetas**.
- **Tarjeta (card)**: un lienzo de tamaño fijo con fondo y elementos posicionados (x, y, ancho, alto). En la página
  pública las tarjetas visibles se muestran una debajo de otra (scroll vertical), escaladas al ancho del celular.
  En el código actual se llama **canvas** (`pages.canvases`, `useCanvas.js`).
- **Elemento**: texto, imagen, botón, video, etc. Cada tipo tiene un validador (PHP), un renderer y un panel de propiedades (Vue).

## 2. El documento hoy (versión 0)

Columna `pages.canvases` (JSON). Si es `NULL`, la página es anterior al soporte multi-tarjeta y se arma una tarjeta con
`pages.elements` + `pages.background` (800×600) — lo hace `PageController::buildPageResponse()`.

```php
// v0 — un arreglo de tarjetas
[
  [
    'background' => '#ffffff',        // color, gradiente o 'transparent' (string, máx. 500)
    'width' => 800, 'height' => 600,  // por defecto 800×600
    'visible' => true,                // false = no se muestra en la página pública (pero sí se imprime con ?card=N)
    'elements' => [ /* ver abajo */ ],
  ],
  // …
]
```

Formas de elementos v0 (de `TEMPLATES.md` y `resources/js/Pages/Pages/Composables/useCanvas.js`). Todos tienen
`id` (string numérico incremental, **solo único dentro de la página**), `type`, `x`, `y`, `width`, `height`:

| `type` | Campos propios |
|--------|----------------|
| `text` | `content`, `fontSize`, `fontWeight` (`normal`/`bold`), `fontStyle`, `textDecoration`, `textAlign`, `fontFamily`, `color` |
| `image` | `content` (URL **o data URL base64**, deuda D11) |
| `shape` | `shape` (16: `heart`, `star`, `circle`, `moon`, `diamond`, `triangle`, `hexagon`, `cloud`, `arrow-right`, `arrow-left`, `arrow-up`, `arrow-down`, `cross`, `plus`, `check`, `lightning`), `color` |
| `qr` | `content` (URL codificada), `qrImageUrl` (URL de `quickchart.io`, deuda D12), `foregroundColor`, `backgroundColor`, `errorCorrectionLevel` |
| `animation` | `animation` (`float-heart`, `spin-star`, `pulse-heart`, `bounce-circle`, `twinkle-star`, `drift-cloud`, `float-flower`, `spin-moon`), `content` (emoji), `color`, `fontSize` |
| `carousel` | `images[] { id, url }` |
| `navigation` | `items[] { label, targetCard }` (**índice entre las tarjetas visibles**), `buttonColor`, `buttonTextColor`, `borderRadius`, `gap` |

Convención v0 de las plantillas: la **tarjeta 1 es oculta** (`visible: false`, ~400×600) y contiene un `qr` que apunta a
`APP_URL/page?uuid=<uuid>` para imprimir. Las rutas de SVG de las formas están **duplicadas** en `useCanvas.js` y `Show.vue`.

## 3. `PageDocument` (versión 1, objetivo F1-06)

Forma en TypeScript (tipos del front en `resources/js/Types/page-document.ts`). La **validación autoritativa vive en PHP**
([ADR-0005](adr/0005-documento-de-pagina-versionado.md)): `src/Pages/Domain/Document/`.

```ts
interface PageDocument {
  schemaVersion: 1
  settings: PageSettings
  cards: Card[]
}

interface PageSettings {
  theme: { fontHeading: string; fontBody: string; palette: string[] }   // colores sugeridos en el editor
  music?: { assetUrl?: string; embedUrl?: string; autoplay: 'tap-to-start' | 'off'; loop: boolean; volume: number }
  effects?: { type: 'confetti' | 'petals' | 'hearts' | 'snow' | 'none'; trigger: 'load' | 'never' }
  intro?: { type: 'envelope' | 'curtain' | 'fade' | 'none'; text?: string }
  seo: { title?: string; description?: string; ogImageUrl?: string }
  layout: { cardGap: number; pageBackground: string; maxWidth: number }
  watermark: boolean          // lo fuerza el backend según plan
}

interface Card {
  id: string                  // estable (ULID/uuid corto); ya no se referencia por índice
  name: string                // "Portada", "Ubicación"…
  width: number; height: number
  background: Background      // { kind: 'color'|'gradient'|'image', value, fit?, overlay? }
  visible: boolean
  role?: 'qr-card'            // tarjetas legadas con el QR para imprimir
  transition?: 'none' | 'fade' | 'slide-up' | 'zoom'
  elements: Element[]
}

interface BaseElement {
  id: string
  type: ElementType
  x: number; y: number; width: number; height: number
  rotation: number            // grados
  opacity: number             // 0..1
  locked: boolean
  hidden: boolean
  name?: string               // nombre en el panel de capas
  animation?: { entrance: 'none'|'fade'|'slide-up'|'zoom'|'bounce'; delayMs: number; loop?: string }
  action?: Action             // cualquier elemento puede ser clicable
}

type Action =
  | { kind: 'url'; url: string; newTab: boolean }
  | { kind: 'card'; cardId: string }          // por ID, ya no por índice visible
  | { kind: 'whatsapp'; phone: string; message?: string }
  | { kind: 'phone'; phone: string }
  | { kind: 'email'; email: string; subject?: string }
  | { kind: 'map'; query: string }
  | { kind: 'calendar'; title: string; start: string; end?: string; location?: string }  // descarga .ics
  | { kind: 'download'; assetUrl: string }
```

Del lado PHP:

```
src/Pages/Domain/Document/
├── PageDocument.php                  # value object inmutable: fromArray() valida, toArray()
├── PageDocumentValidator.php         # valida settings, cards y delega cada elemento a su validador
├── PageDocumentMigrator.php          # migrate(array $raw): array → aplica v0→v1→v2… en cadena
├── Migrations/V0ToV1.php
├── Elements/
│   ├── ElementValidator.php          # interface: type(), validate(array $el): array (normalizado) | lanza InvalidDocumentException
│   ├── ElementValidatorRegistry.php  # tipo → validador; tipo desconocido → INVALID_DOCUMENT
│   ├── TextElementValidator.php
│   ├── ImageElementValidator.php
│   └── …
├── ActionValidator.php               # URLs permitidas (https, http, mailto, tel, wa.me); bloquea javascript:/data:
└── Exceptions/InvalidDocumentException.php   # 422 INVALID_DOCUMENT con la ruta del campo (cards.2.elements.5.url)
```

Sin `Illuminate\*` dentro de `Domain/` (regla de [ADR-0004](adr/0004-arquitectura-limpia-modulos-src.md)): los validadores son PHP puro.
El `FormRequest` de guardar solo comprueba la forma HTTP (`document` es arreglo, tamaño máximo); el documento lo valida
`UpdatePageAction` con `PageDocument::fromArray()`.

## 4. Ajustes de página (panel "Página")

Música de fondo, efectos, intro animada, SEO/imagen al compartir (renderizada en el `<head>` por Blade, F4-10),
contraseña (Pro), expiración, separación entre tarjetas, fondo general. Todo con vista previa inmediata.

## 5. Catálogo de elementos

Columna **Plan**: mínimo plan requerido (ver [09](09-roles-suscripciones.md)). **Estado**: ✅ existe · 🆕 nuevo.

| Tipo | Descripción | Propiedades clave | Plan | Estado |
|------|-------------|-------------------|------|--------|
| `text` | Texto con estilo | content, fontSize, fontFamily, fontWeight, fontStyle, decoration, align, color, lineHeight, letterSpacing, shadow, background | Free | ✅ (+ props nuevas) |
| `rich-text` | Párrafo con formato parcial y enlaces | html saneado (b, i, u, a, br, span color) | Free | 🆕 |
| `image` | Imagen | src (URL de medialibrary), fit, borderRadius, border, shadow, filter, crop, alt | Free | ✅ |
| `shape` | Forma vectorial (16 formas) | shape, fill, stroke | Free | ✅ |
| `icon` | Ícono de librería (Lucide/emoji) | icon, color, size | Free | 🆕 |
| `divider` | Línea / separador decorativo | style, color, thickness | Free | 🆕 |
| `button` | Botón con acción | label, icon, variant, colors, radius, action (obligatoria) | Free | 🆕 (F4-01) |
| `navigation` | Grupo de botones a tarjetas | items[{label, cardId}] | Free | ✅ (legado → usar `button`) |
| `qr` | QR dentro de la tarjeta | content, colores, nivel, logo | Free | ✅ |
| `animation` | Emoji/ícono animado | preset, color, size | Free | ✅ |
| `carousel` | Carrusel de fotos | images[], autoplay, interval, dots | Free (3 fotos) / Pro | ✅ |
| `gallery` | Galería en grilla con lightbox | images[], columns, gap | Pro | 🆕 |
| `video` | Video | source (youtube/vimeo/asset), autoplay(muted), loop, controls, poster | Pro | 🆕 (F4-02) |
| `audio` | Reproductor de audio / canción | source (asset/spotify/youtube), title, artist, style | Pro | 🆕 (F4-02) |
| `countdown` | Cuenta regresiva | targetDate, timezone, labels, style, endMessage | Free | 🆕 (F4-03) |
| `map` | Mapa embebido | query/address, zoom, botón "Cómo llegar" | Free | 🆕 (F4-03) |
| `social-links` | Íconos de redes | links[{network, url}], style | Free | 🆕 (F4-03) |
| `rsvp-form` | Confirmación de asistencia | fields, deadline, successMessage | Pro | 🆕 (F7-01) |
| `guestbook` | Muro de mensajes | moderation | Pro | 🆕 (F7-05) |
| `yes-no` | Botones "Sí / No" de propuesta (el "No" huye 😄) | question, yesAction, playfulNo | Free | 🆕 |
| `scratch-card` | Raspa para revelar | coverColor, revealContent | Pro | 🆕 |
| `timeline` | Línea de tiempo | items[{time, title, text, icon}] | Free | 🆕 |
| `menu-list` | Menú de restaurante por referencia | menuId, categoryIds, style, showPrices, showImages | Negocio | 🆕 (F8-02) |
| `hours` | Horarios con "Abierto ahora" | schedule, timezone | Negocio | 🆕 (F8-04) |
| `gift-list` | Lista de regalos / datos bancarios | items, copyButton | Pro | 🆕 |

## 6. Patrón de registro de elementos (F3-01)

**Agregar un tipo de elemento = una carpeta en el front + un validador en el back + una línea en cada registro.**

```
src/Pages/Domain/Document/Elements/CountdownElementValidator.php   # reglas + defaults (back, autoritativo)
resources/js/Pages/Editor/Elements/countdown/
├── definition.ts     # metadatos para el editor
├── Render.vue        # cómo se ve (editor Y página pública). Props: { element, mode: 'edit'|'public' }
└── Properties.vue    # panel del inspector. Emite 'update' con un patch
resources/js/Pages/Editor/Elements/registry.ts                       # import y alta en el mapa
tests/Fixtures/page-documents/v1/elements/countdown.valid.json       # ejemplo válido (lo usan PHPUnit y Vitest)
```

```ts
// definition.ts
export const countdownDefinition: ElementDefinition<CountdownElement> = {
  type: 'countdown',
  label: 'Cuenta regresiva',
  icon: 'timer',
  category: 'interactive',          // basic | media | interactive | event | business | decorative
  minPlan: 'FREE',
  create: (ctx) => ({ ...COUNTDOWN_DEFAULTS, id: ctx.newId(), x: ctx.x, y: ctx.y }),
  render: () => import('./Render.vue'),
  properties: () => import('./Properties.vue'),
  inspectorTabs: ['content', 'style', 'action', 'animation'],
}
```

```php
// CountdownElementValidator.php (PHP puro)
final class CountdownElementValidator implements ElementValidator
{
    public function type(): string { return 'countdown'; }
    public function minPlan(): string { return 'FREE'; }

    public function validate(array $el, string $path): array
    {
        // base común (x, y, width, height, rotation, opacity…) + campos propios con rangos
        // devuelve el elemento normalizado (defaults aplicados) o lanza InvalidDocumentException($path.'.targetDate', …)
    }
}
```

**Cómo se mantienen de acuerdo front y back** (no comparten código porque son PHP y TS):
- Un mismo set de fixtures JSON en `tests/Fixtures/page-documents/` (válidos e inválidos, por versión).
- PHPUnit verifica que el validador PHP acepta los válidos y rechaza los inválidos; Vitest verifica que cada
  `definition.create()` produce un elemento con la forma de su fixture y que todo tipo del registro TS tiene fixture.
- Un test compara la lista de tipos del registro TS con la del registro PHP (lee un JSON generado por
  `php artisan document:types --json`, o la lista de fixtures). Ver [14](14-testing-calidad.md).

El backend calcula `featuresUsedIn(document)` (tipos con `minPlan`) para verificar el plan en `UpdatePageAction`.
Los paneles comunes (posición/tamaño, rotación, opacidad, acción, animación) son **genéricos** del inspector;
`Properties.vue` solo contiene lo propio del tipo.

## 7. Versionado del documento

- `schemaVersion` dentro del documento y en la columna `pages.schema_version` (migración `add_document_to_pages`, [19](19-migraciones.md)).
- `PageDocumentMigrator::migrate(array $raw): array` aplica en cadena `v0→v1→v2…`.
- **v0** = formato actual (`canvases`, o `elements`+`background` si `canvases` es `NULL`).
  El migrador v0→v1: `canvases → cards` (con `id` y `name` "Tarjeta N"), agrega campos por defecto (`rotation:0`,
  `opacity:1`, `locked:false`, `hidden:false`), convierte `navigation.items[].targetCard` (índice entre visibles) → `cardId`,
  marca la tarjeta 1 oculta con QR como `role: 'qr-card'`, conserva las data URL de imágenes (las mueve F2-03).
- Se migra **al leer** (la Action antes de devolver al editor o a la vista pública) y se guarda migrado en la siguiente escritura.
- Las URLs públicas con `?card=N` (índice del arreglo completo) siguen funcionando: `N` se resuelve contra el orden de `cards`.
- Plantillas y fixtures cubren cada versión en tests.

## 8. Compartir y QR

Diálogo **Compartir** (F4-05; reemplaza a la tarjeta oculta con QR, F3-11):
- Enlace (`/p/{slug}` cuando exista F4-07; si no, `/page?uuid=`), copiar, compartir por WhatsApp/Facebook/email.
- Diseñador de QR con vista previa **en el cliente** (`qr-code-styling`): color de puntos y fondo, estilo de puntos,
  logo central, marco con texto ("¡Escanéame!"), nivel de corrección (auto *H* si hay logo).
- Descargas **generadas en el servidor** con `endroid/qr-code` (misma salida siempre, sin servicios externos,
  [ADR-0010](adr/0010-qr-dinamico-y-generacion-propia.md)):
  `GET /api/pages/{uuid}/qr.png` y `qr.svg` con parámetros de estilo validados (`size` 256–2048, `fg`, `bg`, `level`, `logo` = uuid de un archivo propio de medialibrary, nunca una ruta), y PDF imprimible tamaño tarjeta (A6/10×15) con texto opcional.
- Si el plan lo permite: QR dinámico (`/q/{code}`) y múltiples QR etiquetados (F4-06, F8-03).
- El QR nunca se "hornea" como URL de imagen externa dentro del documento (hoy `qrImageUrl` de quickchart; deuda D12).

## 9. Arquitectura interna del editor

```
useEditorStore (Pinia, resources/js/Pages/Editor/Stores/editor.store.ts)
├── document: PageDocument           (estado fuente)
├── activeCardId, selection: string[]
├── history: { past: Command[], future: Command[] }   ← comandos (no snapshots enteros)
├── viewport: { zoom, panX, panY, device: 'mobile'|'desktop' }
├── save: { status: 'idle'|'saving'|'saved'|'error'|'offline', dirty, lastSavedAt }
└── acciones = COMANDOS: addElement, updateElement, moveElements, deleteElements, reorder,
                          addCard, duplicateCard, removeCard, updateSettings …  (cada uno registra su inverso)
```

- Todas las mutaciones pasan por **comandos** → undo/redo gratis y autoguardado confiable.
- Arrastrar: se previsualiza en estado local y se confirma **un** comando al soltar.
- Autoguardado: debounce 3 s tras el último comando → `PUT /api/pages/{uuid}` (axios, sesión + CSRF) vía
  `Pages/Editor/Services/editor.service.ts`; `beforeunload` avisa si hay cambios sin guardar.
- La carga inicial llega como **props de Inertia** (`Inertia::render('Editor/Views/Edit', ['page' => PageResource])`);
  los guardados posteriores son JSON (no recargan la página).
- El canvas del editor y la página pública usan **los mismos** `Render.vue` → lo que ves es lo que se publica
  (hoy están duplicados entre `CanvasElement.vue` y `Show.vue`).

## 10. Criterios de UX

Ver el rediseño completo en [16-rediseno-editor.md](16-rediseno-editor.md).
