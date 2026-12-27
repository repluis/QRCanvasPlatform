# 16 — Rediseño del editor (UX amigable, completo y escalable)

> Objetivo: que una persona sin conocimientos de diseño termine su invitación en < 10 minutos, que el editor
> soporte 25+ tipos de elementos sin saturarse, y que agregar herramientas nuevas no obligue a rediseñar la pantalla.
>
> **Nota**: la versión Node (`../QRCanvasPlatformLc`) ya implementó este layout como tarea F3-03a (2026-12-09:
> `EditorTopBar`, `ToolRail`, `ToolPanel`, `AddPanel`, `EditorInspector`, `CardStrip`, `FloatingToolbar`, `useEditorPage`).
> En este repo se **porta** en la tarea F3-03, adaptando imports de Inertia y los servicios HTTP.

## 1. Diagnóstico del editor actual de este repo

Archivos: `resources/js/Pages/Pages/Views/Editor.vue` (22 KB), `Components/EditorToolbar.vue`, `Components/Sidebar/*`,
`Components/*PropertiesPanel.vue`, `Composables/useCanvas.js`.

| # | Problema observado | Por qué molesta | Solución |
|---|--------------------|-----------------|----------|
| 1 | `EditorToolbar.vue`: botones de colores distintos por tipo (Texto, Imagen, Forma, QR, Nav…) | Compiten con el diseño del usuario; no escalan a 25 elementos | Riel lateral de herramientas monocromo con íconos + etiqueta corta; la barra superior solo tiene acciones de documento |
| 2 | Dos zonas para agregar cosas: barra superior **y** biblioteca lateral con pestañas (Imágenes, Formas, Frases, Animaciones, Carrusel, Fondos) | El usuario no sabe dónde buscar | **Un solo lugar para agregar**: riel izquierdo → panel "Agregar" |
| 3 | La biblioteca ocupa el lado derecho y se oculta al seleccionar un elemento para mostrar las propiedades | ¿Dónde se edita el color? El panel "salta" | Derecha = **Inspector** fijo; izquierda = **Agregar** |
| 4 | Lista de tarjetas con números y "800×600 · visible", sin miniaturas reales | Confuso; no se ve el contenido | Miniaturas reales, nombre editable ("Portada"), ojo para visibilidad |
| 5 | Tarjeta 1 **oculta** con el QR (convención de plantillas y de `addQR`, que siempre inserta en la tarjeta 0) | Concepto técnico que el usuario no entiende | El QR se gestiona en **Compartir** (F3-11, F4-05) |
| 6 | Tarjetas 800×600 horizontales | En el celular quedan al ~40 % (mínimo de `Show.vue`) | Tamaño móvil vertical por defecto ([ADR-0009](adr/0009-tarjetas-mobile-first.md)) y vista previa de dispositivo |
| 7 | "Guardar", "Imprimir", "Ver página" con el mismo peso; el título siempre se guarda como "My page" | No queda claro el paso final; títulos inútiles | Acción primaria única **Compartir**; título editable en línea; autoguardado con indicador |
| 8 | Sin deshacer/rehacer, zoom, alineación, capas | Miedo a equivocarse | Undo/redo visibles; zoom; barra flotante contextual |
| 9 | Lista "Mis páginas" dentro del editor (y `loadPage()` apunta a `/editor`, ruta rota, D4) | Mezcla navegación con edición | Se vuelve al dashboard con la flecha ← |
| 10 | Errores con `alert()`; paneles blancos con grises literales sobre una app oscura | Ruido visual, inconsistente | Toasts y sistema de diseño ([15](15-diseno-ui.md)) |
| 11 | QR del editor generado con `quickchart.io` | Depende de un tercero | QR en cliente; descargas desde el servidor ([ADR-0010](adr/0010-qr-dinamico-y-generacion-propia.md)) |

## 2. Principios del nuevo editor

1. **Izquierda agrega, centro muestra, derecha edita, abajo navega.** Siempre igual.
2. **El contenido del usuario es el protagonista**: la interfaz es neutra (grises, un solo color de acento).
3. **Revelación progresiva**: lo básico visible; lo avanzado dentro de secciones plegables o pestañas del inspector.
4. **Contextual**: las opciones aparecen donde está la atención (barra flotante junto al elemento seleccionado).
5. **Sin miedo**: deshacer siempre visible, autoguardado, confirmación solo para borrar tarjetas.
6. **Escalable por diseño**: un elemento nuevo aparece solo en el panel "Agregar" (desde el registro) y trae su
   propio panel de propiedades; no se toca el layout.
7. **Mobile-first**: vista previa de celular por defecto; el editor también funciona en el celular (bottom sheets).

## 3. Layout (escritorio ≥ 1024 px)

```
┌──────────────────────────────────────────────────────────────────────────────────────────────┐
│ ←  ¡Estás invitado a mi cumple! ✎   ·  Guardado ✓      ↶ ↷   [📱|🖥]  − 100% +   👁 Vista previa  [ Compartir ▸ ] │  ← Barra superior (56 px)
├────┬──────────────────────┬────────────────────────────────────────────┬───────────────────────┤
│ ✚  │ AGREGAR              │                                            │ INSPECTOR             │
│Agre│ 🔍 Buscar elemento…  │              ┌───────────────┐             │ Texto                 │
│gar │                      │      ┌──────┐│ ¿Vienes? 🥳   │             │ [Contenido][Estilo]   │
│    │ Básicos              │      │ ⧉ 🗑 ⋯││               │             │ [Acción][Animación]   │
│ Aa │  Aa Texto  ⬜ Forma  │      └──────┘│ Confirma tu   │             │                       │
│Text│  ▭ Botón   ─ Línea   │              │ asistencia…   │             │ Fuente  [Georgia   ▾] │
│    │ Multimedia           │              │      ❤        │             │ Tamaño  [ 56 ]──●──   │
│ 🖼 │  🖼 Imagen 🎞 Video   │              │ ¡Te espero! 💖│             │ Color   [■ #92400e]   │
│Medi│  🎵 Música ▦ Galería │              │  [Confirmar]  │             │ B  I  U   ≡ ≡ ≡        │
│    │ Evento               │              └───────────────┘             │ ▸ Sombra              │
│ 🎨 │  ⏱ Cuenta regresiva  │               Tarjeta 3 de 4               │ ▸ Espaciado           │
│Fond│  📍 Mapa  ✅ RSVP     │                                            │                       │
│    │ Decoración           │                                            │ Posición X 120 Y 80   │
│ ✨ │  ✨ Animados  😀 Íconos│                                            │ Rotación 0°  Opac 100%│
│Deco│                      │                                            │                       │
│ ☰  │                      │                                            │                       │
│Capa│                      │                                            │                       │
│ ⚙  │                      │                                            │                       │
│Pági│                      │                                            │                       │
├────┴──────────────────────┴────────────────────────────────────────────┴───────────────────────┤
│  [▣ Portada] [▣ Historia] [▣ ¿Vienes?] [▣ Ubicación]  [ + ]      ← tira de tarjetas (arrastrable) │
└──────────────────────────────────────────────────────────────────────────────────────────────┘
```

### 3.1 Barra superior (solo acciones de documento)
| Zona | Contenido |
|------|-----------|
| Izquierda | ← volver al dashboard (`router.visit('/')`) · título editable en línea · estado de guardado ("Guardando…", "Guardado ✓", "Sin conexión ⚠") |
| Centro | Deshacer / Rehacer · selector de dispositivo (📱 móvil / 🖥 escritorio) · zoom |
| Derecha | 👁 Vista previa (modal con marco de celular) · **Compartir** (botón primario: publicar + QR + enlace) · ⋯ (imprimir tarjeta/todas — hoy `?autoprint=1&card=N` —, duplicar página, historial de versiones, ajustes) |

### 3.2 Riel izquierdo (herramientas, 72 px) + panel contextual (280 px)
| Ícono | Panel | Contenido (y de dónde sale hoy) |
|-------|-------|---------------------------------|
| ✚ Agregar | Catálogo de elementos agrupado por categoría (desde el **registro**), buscador, candado 🔒 en los premium | Botones de `EditorToolbar.vue` |
| Aa Texto | Estilos prediseñados (Título, Subtítulo, Cuerpo, combinaciones de fuentes), frases por ocasión | `Sidebar/PhrasesTab.vue` |
| 🖼 Medios | **Mis archivos** (subir, arrastrar; F2-02), biblioteca de ilustraciones, fotos de stock | `Sidebar/ImagesTab.vue`, `CarouselTab.vue` |
| 🎨 Fondos | Colores, degradados, imágenes, transparente; aplica a la tarjeta o a todas | `Sidebar/BackgroundsTab.vue` |
| ✨ Decoración | Animados, formas, íconos, marcos, separadores | `Sidebar/AnimationsTab.vue`, `ShapesTab.vue` |
| ☰ Capas | Lista de elementos de la tarjeta: reordenar, ocultar, bloquear, renombrar | (nuevo, F3-07) |
| ⚙ Página | Ajustes globales: música, efectos, intro, tema, SEO, contraseña, expiración | (nuevo, F4-10) |

El panel se puede colapsar (solo riel). Clic en un ítem lo agrega centrado en la tarjeta visible; también se puede **arrastrar** al lienzo.

### 3.3 Lienzo central
- Fondo gris neutro, tarjeta centrada con sombra, "Tarjeta N de M" debajo.
- **Barra flotante contextual** sobre el elemento seleccionado: duplicar, borrar, capa ↑↓ (hoy `bringForward`/`sendBackward`), bloquear, ⋯ (copiar estilo, alinear).
- Guías rosadas al alinear con bordes/centros; medidas al redimensionar; manija de rotación.
- Doble clic en texto = editar en línea. Doble clic en imagen = reemplazar/recortar.
- Clic en zona vacía = selecciona la tarjeta → el inspector muestra fondo/tamaño/transición de la tarjeta.

### 3.4 Inspector derecho (300 px)
- Encabezado: ícono + tipo + nombre del elemento.
- **Pestañas estándar** (las mismas para todos los tipos; un tipo puede ocultar las que no aplican):
  `Contenido` · `Estilo` · `Acción` · `Animación`.
- Sección fija al final: posición, tamaño, rotación, opacidad (plegable "Avanzado").
- Sin selección → propiedades de la **tarjeta**.
- Controles del sistema de diseño: `ColorPicker` (paleta del tema + recientes + transparente), `Slider` con input numérico,
  `FontPicker` con vista previa. Reemplazan a `TextPropertiesPanel`, `QRPropertiesPanel` y `NavigationPropertiesPanel`.

### 3.5 Tira de tarjetas (abajo, 96 px)
- Miniaturas reales; nombre editable; arrastrar para reordenar; menú ⋯ (duplicar, ocultar, borrar, imprimir esta tarjeta).
- Ojo tachado + opacidad 50 % para tarjetas ocultas.
- `+` abre plantillas de tarjeta ("Portada", "Ubicación con mapa", "Cuenta regresiva", "Confirmar asistencia", "En blanco")
  y presets de tamaño (reemplaza el diálogo actual de ancho/alto y "crear como primera").

## 4. Editor en móvil (< 768 px)

```
┌──────────────────────────┐
│ ←  Mi cumple  ↶ ↷  [Compartir] │
├──────────────────────────┤
│                          │
│     (tarjeta escalada)   │
│                          │
├──────────────────────────┤
│ ◀ [▣][▣][▣][+] ▶         │  tarjetas
├──────────────────────────┤
│ ✚  Aa  🖼  🎨  ☰  ⚙        │  barra inferior de herramientas
└──────────────────────────┘
```
- Cada herramienta abre un **bottom sheet** (½ pantalla, arrastrable a pantalla completa).
- Al seleccionar un elemento, la barra inferior cambia a sus acciones: Editar · Estilo · Acción · Duplicar · Borrar.
- Gestos: pellizcar para zoom, arrastrar con un dedo para mover el elemento seleccionado.

## 5. Resto de pantallas

### 5.1 Dashboard ("Mis páginas", hoy `resources/js/Pages/Home.vue`)
```
┌ Hola, Luis 👋                                           [ + Crear página ] ┐
│ Uso del plan: 2/3 páginas · 40 MB/100 MB      Plan Free · Mejorar ✨          │
├─────────────────────────────────────────────────────────────────────────────┤
│ [Todas] [Publicadas] [Borradores] [Archivadas]        🔍 Buscar   ⇅ Recientes │
│ ┌────────┐ ┌────────┐ ┌────────┐                                              │
│ │miniatura│ │miniatura│ │miniatura│   Cada tarjeta: miniatura, título, estado   │
│ │        │ │        │ │        │   (●Publicada / ○Borrador), 👁 124 visitas,   │
│ └────────┘ └────────┘ └────────┘   ✅ 18 confirmados, acciones: Editar,         │
│  Mi cumple  Propuesta   Menú         Compartir, ⋯ (duplicar, archivar, borrar)  │
└─────────────────────────────────────────────────────────────────────────────┘
```
Hoy `Home.vue` mezcla la grilla de plantillas y la lista de páginas, usa `fetch` y `alert()`: pasa a componentes +
`Services/` + toasts. La grilla de plantillas se mueve al asistente.

### 5.2 Crear página (asistente de 3 pasos, F4-09)
1. **¿Qué quieres crear?** — tarjetas grandes: Cumpleaños · Boda · Propuesta · Noviazgo · Graduación · Baby shower · Restaurante · En blanco.
2. **Elige una plantilla** — galería filtrada por la categoría, vista previa en marco de celular, 🔒 premium.
3. **Datos rápidos** — formulario corto según categoría (nombre del festejado, fecha, lugar, foto principal).
   Rellena los marcadores (`{{name}}`, `{{date}}`, `{{place}}`) → abre el editor ya personalizado.

> Esto hace que el 80 % de los usuarios casi no necesite el editor libre: la plantilla + 4 datos = invitación lista.

### 5.3 Compartir (modal en 2 columnas, F4-05)
Izquierda: estado (Borrador → botón **Publicar**), enlace con copiar, compartir WhatsApp. Derecha: diseñador de QR con
vista previa y descargas (PNG/SVG desde el servidor, PDF imprimible). Ver [07 §8](07-editor-especificacion.md#8-compartir-y-qr).

### 5.4 Página pública (hoy `Show.vue`)
- Intro opcional (sobre que se abre), música con botón flotante 🔊, scroll por tarjetas con transición, efectos.
- Marca de agua discreta en Free: "Hecha con QRCanvas — crea la tuya".
- Usa los mismos `Render.vue` del registro de elementos (hoy duplica el render de `CanvasElement.vue` y las rutas SVG de las formas).

### 5.5 Precios / bloqueos
Al tocar algo 🔒: modal "Esta función es del Pase de diseño" con beneficios, precio ($1.00) y botón "Desbloquear este diseño"
→ flujo de pago manual ([09 §6.1](09-roles-suscripciones.md#61-flujo-de-pago-manual)); nunca un error seco.

## 6. Cómo se mantiene escalable

| Necesidad futura | Dónde entra | Cambios en layout |
|------------------|-------------|-------------------|
| Nuevo tipo de elemento | Carpeta en `Editor/Elements/` + validador PHP + registros → aparece en "Agregar" con su categoría | Ninguno |
| Nueva propiedad de un elemento | `Properties.vue` del tipo, en la pestaña correspondiente (+ validador PHP) | Ninguno |
| Nueva propiedad común (ej. borde) | Sección genérica del inspector | Ninguno |
| Nueva herramienta grande (ej. IA) | Un ícono más en el riel + su panel | Mínimo |
| Nuevo ajuste global | Panel ⚙ Página, nueva sección plegable | Ninguno |

## 7. Componentes a construir (orden)

1. `resources/js/Components/ui/`: `IconButton`, `Tooltip`, `BaseTabs`, `Collapsible`, `ColorPicker`, `Slider`, `NumberInput`,
   `BaseSelect`, `BaseSheet` (bottom sheet), `BaseModal`, `Toast`, `Dropdown` ([15 §4](15-diseno-ui.md#4-componentes-base-resourcesjscomponentsui)).
2. `resources/js/Pages/Editor/Layout/`: `EditorShell.vue` (grid de 5 zonas), `TopBar.vue`, `ToolRail.vue`, `ToolPanel.vue`,
   `Inspector.vue`, `CardStrip.vue` (portables desde la versión Node).
3. `resources/js/Pages/Editor/Canvas/`: `Stage.vue` (zoom/pan), `ElementFrame.vue` (selección, manijas, rotación),
   `SnapGuides.vue`, `FloatingToolbar.vue`.
4. `resources/js/Pages/Editor/Panels/`: `AddPanel.vue` (lee el registro), `TextPanel`, `MediaPanel`, `BackgroundsPanel`,
   `DecorPanel`, `LayersPanel`, `PageSettingsPanel`.
5. `resources/js/Pages/Editor/Elements/`: un directorio por tipo + `registry.ts` ([07 §6](07-editor-especificacion.md#6-patrón-de-registro-de-elementos-f3-01)).

Tareas en [02-roadmap F3](02-roadmap.md#f3--rediseño-del-editor-y-mejoras-de-ux).
