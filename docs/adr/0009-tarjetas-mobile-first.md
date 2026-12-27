# ADR-0009 — Tarjetas mobile-first por defecto

**Estado**: Aceptado · **Fecha**: 2026-12-26 (misma decisión que la versión Node, 2026-12-08)

## Contexto
Las tarjetas nuevas son 800×600 (horizontales) en `useCanvas.js` y en el diálogo "Nueva tarjeta". Casi todas las visitas
llegan escaneando con el celular, donde `Show.vue` las escala hasta un 40 % y los textos quedan diminutos.

## Decisión
- Tamaño por defecto de tarjeta nueva y de plantillas nuevas: **390×844** (vertical, proporción de celular).
- Presets en "Nueva tarjeta": Móvil (390×844), Cuadrado (600×600), Horizontal (800×600), Personalizado.
- Las páginas existentes no cambian de tamaño.
- El editor muestra por defecto la vista previa móvil.

## Consecuencias
- (+) Legibilidad en celular, experiencia tipo "historia".
- (−) Las 5 plantillas actuales (800×600) deberían rediseñarse en versión móvil (dentro de F4-08). Tarea F3-10.
