# ADR-0011 — Hosting en alwaysdata

**Estado**: Aceptado · **Fecha**: 2026-12-26 · Decisión del dueño ([P13](../preguntas-abiertas.md))

## Contexto
Hoy el proyecto se despliega en **Render** con Docker (`Dockerfile`, `render.yaml`, `docker/entrypoint.sh`): disco efímero
(los archivos subidos y PNG de QR se pierden en cada deploy), `php artisan serve` como servidor web, worker de cola como
servicio aparte y arranques en frío en el plan gratuito. Con medialibrary ([ADR-0006](0006-medios-con-medialibrary.md)) se
necesita disco persistente.

## Decisión
Desplegar en **alwaysdata** y retirar Render tras el primer despliegue exitoso (F0-14):
- Sitio de tipo **PHP** (8.3+) con raíz en `public/` (servidor web real, no `artisan serve`).
- Base **PostgreSQL**: la de la versión Node ([ADR-0012](0012-bd-produccion-de-la-version-node.md)), en Supabase o mudada al
  PostgreSQL del panel ([P15b](../preguntas-abiertas.md)); credenciales en el `.env` del servidor.
- **Disco persistente**: `storage/` (medialibrary, comprobantes) sobrevive a los despliegues.
- **Servicio** (proceso permanente) para `php artisan queue:work`.
- **Tarea programada** cada minuto para `php artisan schedule:run`.
- **SMTP** del hosting para correos (reset de contraseña, verificación).
- Despliegue por SSH: `git pull`, `composer install --no-dev`, `npm ci && npm run build` (o subir `public/build`), `php artisan migrate --force`, cachés.

Pasos detallados en [12](../12-despliegue.md).

## Alternativas
- **Render** (actual): Docker reproducible y deploy por push, pero disco efímero (o Persistent Disk de pago) y frío en plan gratis.
- **VPS** (Hetzner, DigitalOcean) con Forge/Ploi: control total, más mantenimiento y costo.
- **Laravel Cloud**: integrado, costo mayor.

## Consecuencias
- (+) Disco persistente, Postgres, cola, cron y SMTP en un mismo plan; sin Docker.
- (−) Despliegue menos automatizado (script por SSH o GitHub Action con SSH); recursos limitados en el plan gratuito
  (compilar assets puede requerir hacerlo en local/CI).
- `Dockerfile`, `render.yaml`, `docker/entrypoint.sh` y `DEPLOY.md` se eliminan (o se mueven a `docs/archivo/`) en F0-14,
  después de respaldar la BD de Render.
