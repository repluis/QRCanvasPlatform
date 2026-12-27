# ADR-0006 — Archivos con `spatie/laravel-medialibrary` en disco persistente

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
Las imágenes subidas se guardan como data URL dentro del JSON de la página (BD pesada, guardados lentos, sin cuotas, sin
audio/video). `spatie/laravel-medialibrary` ya está instalado y su tabla `media` migrada, pero no se usa. En Render el disco
es efímero (los PNG de QR se pierden en cada deploy).

## Decisión
- Subidas vía Laravel (`POST /api/media`, multipart) validadas con `FormRequest`: MIME en lista blanca
  (`image/jpeg|png|webp|gif`, `audio/mpeg|mp4|ogg`, `video/mp4|webm`), tamaño máximo por plan. **SVG prohibido**.
- Biblioteca del usuario = colección `library` sobre `App\Models\User`. Miniaturas/imagen OG sobre `PageModel`/`TemplateModel`.
- Disco `media` (público) en el **disco persistente** del hosting (`storage/app/public/media`, servido vía `storage:link`).
  Disco `private` (no público) para comprobantes de pago, servidos por un controlador que autoriza (dueño o ADMIN) o con
  URL firmada temporal.
- Conversiones `web` (máx. 2000 px, WebP) y `thumb` **en cola** (`queue_conversions_by_default`).
- El módulo `Media` expone un contrato propio (`MediaLibrary`) a los demás módulos; nadie llama a medialibrary fuera de `Media/Infrastructure`.
- Futuro: cambiar a un disco S3-compatible (Cloudflare R2, alwaysdata no lo ofrece) es solo configuración de `filesystems.php`.

## Alternativas
- Supabase Storage con URL firmada (versión Node): necesario solo por los límites de Vercel.
- Tabla `assets` propia: reinventar lo que medialibrary ya hace (conversiones, colecciones, borrado en cascada).
- Cloudinary: transformaciones excelentes, más costo y dependencia.

## Consecuencias
- (+) Sin base64 en el JSON; conversiones y limpieza automáticas; cuota = `SUM(size)`.
- (−) Requiere disco persistente y la extensión GD/Imagick en el servidor; el worker de cola debe estar corriendo.
- Migrar data URLs viejas con `media:migrate-data-urls` (F2-03).
