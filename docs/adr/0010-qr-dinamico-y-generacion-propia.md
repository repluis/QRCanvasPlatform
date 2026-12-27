# ADR-0010 — QR dinámico `/q/{code}` y generación propia (sin quickchart.io)

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
- El editor y las plantillas generan la imagen del QR con `https://quickchart.io/qr` (servicio externo): si cae o cambia,
  los QR se rompen, y se filtran las URLs de las páginas a un tercero.
- La URL de la página (`https://<dominio>/page?uuid=…`) queda "horneada" dentro del JSON; ya hubo que escribir
  `pages:fix-domain` al cambiar de dominio en Render.
- `POST /qr/generate` (endroid) es público y lee rutas de archivo arbitrarias (`logo_path`).
- Restaurantes necesitan un QR por mesa y medir escaneos.

## Decisión
- **En el editor**, el QR se dibuja en el cliente (`qrcode` / `qr-code-styling`) a partir de la URL actual; no se guarda
  ninguna imagen de terceros en el documento.
- **Descargas** (PNG/SVG con colores, logo y marco) generadas en el servidor con `endroid/qr-code` desde una Action con
  sesión, entradas validadas y logo tomado solo de la biblioteca del usuario (medialibrary); se responde el binario, sin
  acumular archivos.
- **QR dinámico**: tabla `qr_codes` con `code` de 7 caracteres base62; `GET /q/{code}` responde **302** a `/p/{slug}` y
  registra el escaneo con un Job (`afterResponse`), sin bloquear.
- `/page?uuid=` se mantiene **para siempre** (QR ya impresos).
- QR dinámico es función de plan ([09](../09-roles-suscripciones.md)).

## Alternativas
- Seguir con quickchart.io: cero código, pero dependencia y fuga de datos.
- Guardar el PNG generado en el documento: vuelve a hornear el dominio.

## Consecuencias
- (+) QR sin dependencias externas, más simples de escanear (URL corta), estadísticas, destino editable, varios QR por página.
- (−) Una redirección adicional (~50–100 ms). El dominio pasa a ser crítico: cambiarlo rompe los QR estáticos → definir dominio
  estable antes de imprimir QR reales ([P3b](../preguntas-abiertas.md)).
- Tareas F0-02, F3-14, F4-05, F4-06.
