# ADR-0001 — Monolito Laravel + Inertia + Vue (volver desde la versión Node)

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
El proyecto nació en julio de 2026 en **Laravel 13 + Inertia + Vue** (este repo) y se desplegó en Render. Entre octubre y
diciembre se reescribió en **Vue + Express + Prisma** (`../QRCanvasPlatformLc`) para desplegar gratis en Vercel como función
serverless. Al planificar el producto completo (subidas de archivos, roles, planes, pagos manuales con comprobante, colas,
compartir con vista previa, QR con logo) la versión serverless obligaba a montar a mano lo que Laravel ya trae, y a esquivar
límites de Vercel (4.5 MB por request, sin disco, sin procesos de fondo).

## Decisión
La versión **Laravel** vuelve a ser la principal. Un solo monolito: Laravel sirve el HTML (Blade raíz + Inertia), los
assets de Vite y los endpoints JSON del editor. Frontend Vue 3 dentro de `resources/js` con Inertia como puente.
La versión Node queda como referencia (ver [P14](../preguntas-abiertas.md)).

## Alternativas
- **Seguir en Node/Vercel**: mejor si algún día hay edición colaborativa en tiempo real o render del lienzo en servidor
  con el mismo código del editor; peor para archivos, roles, colas y meta OG.
- **Laravel como API + SPA separada**: dos despliegues y CORS/tokens sin necesidad; Inertia evita duplicar rutas.
- **Laravel + Livewire**: reescribir todo el editor (que es intensamente cliente) en otro paradigma.

## Consecuencias
- (+) Paquetes maduros para lo que falta: `spatie/laravel-medialibrary` (subidas y conversiones), `spatie/laravel-permission`
  (roles), colas y scheduler nativos, broker de reset de contraseña, `endroid/qr-code` (QR con logo en PNG/SVG).
- (+) Meta Open Graph renderizadas en el servidor para que la vista previa en WhatsApp funcione (F4-10).
- (+) Hosting PHP clásico con disco persistente ([ADR-0011](0011-hosting-alwaysdata.md)).
- (−) Se pierde lo hecho solo en Node: el nuevo layout del editor (F3-03a) se **porta** en F3-03; los tests y CI se rehacen (F0).
- (−) Front y back en lenguajes distintos: el documento de página no puede compartir código → se comparten fixtures ([ADR-0005](0005-documento-de-pagina-versionado.md)).
- Si en el futuro se necesita colaboración en tiempo real, evaluar Laravel Reverb o un servicio Node aparte solo para eso.
