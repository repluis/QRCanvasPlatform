# 12 — Despliegue y configuración

> **Decisión 2026-12-26 (P13)**: el hosting es **alwaysdata** ([ADR-0011](adr/0011-hosting-alwaysdata.md)). El despliegue
> en **Render** (Docker, [`DEPLOY.md`](../DEPLOY.md), resumido en §5) se mantiene solo hasta el primer despliegue exitoso en
> alwaysdata y se retira en **F0-14**.
>
> **Decisión 2026-12-26 (P15)**: la BD de producción es la de la **versión Node** (Supabase), que Laravel adopta en **F0-13**
> ([ADR-0012](adr/0012-bd-produccion-de-la-version-node.md), procedimiento en [19 §6](19-migraciones.md)). Si sigue en Supabase
> o se muda al PostgreSQL de alwaysdata está pendiente ([P15b](preguntas-abiertas.md)). Si sigue en Supabase, conectar por el
> *pooler* en **modo sesión** (`*.pooler.supabase.com:5432`, usuario `postgres.<ref>`, `DB_SSLMODE=require`): el host directo
> `db.<ref>.supabase.co` es solo IPv6 y el modo transacción (6543) no es adecuado para PDO con sentencias preparadas.

## 1. Entornos

| Entorno | Servidor web | Base de datos | Archivos (`storage/`) | Rama |
|---------|--------------|---------------|------------------------|------|
| Local | `php artisan serve` (`composer dev`) o Herd/Laragon + Vite `:5173` | PostgreSQL 16 local (nativo o Docker) | Disco local | cualquiera |
| Staging *(opcional)* | Segundo sitio en alwaysdata (subdominio `*.alwaysdata.net`) | BD PostgreSQL separada (**nunca** la de producción) | Disco persistente propio | `main` o rama de release |
| Producción | Sitio PHP en alwaysdata (o Render mientras no se migre) | PostgreSQL del panel | Disco persistente | `main` (tags `vX.Y.Z`) |

> **Decisión 2026-12-09 (P3)**: aún **no hay dominio propio**. Los QR generados apuntan a una URL provisional
> (`*.alwaysdata.net` / `*.onrender.com`) → **no imprimir QR para eventos reales** hasta definir el dominio (P3b).
> Al definirlo: actualizar `APP_URL`, regenerar los QR de prueba y, mientras existan QR con el dominio viejo
> "horneado", usar `php artisan pages:fix-domain`. El QR dinámico (`/q/{code}`, [ADR-0010](adr/0010-qr-dinamico-y-generacion-propia.md))
> elimina este problema hacia adelante.

## 2. Local paso a paso (Windows)

Opciones para PHP: **Laravel Herd** (más simple, incluye PHP y Composer), **Laragon**, o PHP 8.3+ y Composer instalados a mano.
PostgreSQL 16: instalador nativo o Docker (`docker run -d --name qrcanvas-pg -p 5432:5432 -e POSTGRES_PASSWORD=postgres postgres:16`).

```bash
git clone https://github.com/repluis/QRCanvasPlatform.git && cd QRCanvasPlatform
cp .env.example .env              # DB_CONNECTION=pgsql, DB_DATABASE=qrcanvas, DB_USERNAME/PASSWORD (F0-05)
createdb qrcanvas                 # y qrcanvas_test para los tests (ver 14)
composer setup                    # composer install + key:generate + migrate + npm install + npm run build
composer dev                      # servidor :8000 + cola + logs (pail) + Vite
```

Extensiones PHP necesarias: `pdo_pgsql`, `gd`, `mbstring`, `intl`, `zip`, `bcmath`, `exif` (ver [18](18-herramientas-stack.md)).
Hoy `.env.example` trae SQLite y **no funciona** con las migraciones (usan `pgcrypto`): se corrige en F0-05 ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md)).

## 3. alwaysdata (hosting decidido)

### 3.1 Preparación en el panel (una vez)
1. **Bases de datos → PostgreSQL**: crear la BD `qrcanvas` y su usuario.
2. **Sitios → Añadir**: tipo **PHP**, versión **≥ 8.3**, *document root* = `<ruta-del-repo>/public` (nunca la raíz del proyecto).
3. **SSH**: habilitar el acceso y subir la llave pública.
4. **Correo**: crear la cuenta SMTP (alwaysdata incluye SMTP) para `MAIL_*`.
5. **Variables de entorno**: en el `.env` del servidor (fuera de git) con los valores de §4.

### 3.2 Primer despliegue (por SSH)
```bash
git clone https://github.com/repluis/QRCanvasPlatform.git ~/qrcanvas && cd ~/qrcanvas
cp .env.example .env && nano .env            # valores de producción (§4)
composer install --no-dev --optimize-autoloader
php artisan key:generate
npm ci && npm run build                      # si falta memoria: compilar en local y subir public/build por rsync/SFTP
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

### 3.3 Despliegues siguientes
```bash
cd ~/qrcanvas
php artisan down --retry=15
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```
Se propone automatizarlo en `scripts/deploy-alwaysdata.sh` (se crea en una tarea, no ahora).

### 3.4 Cola, tareas programadas y disco
| Necesidad | Cómo en alwaysdata |
|-----------|--------------------|
| **Cola** (`QUEUE_CONNECTION=database`) | **Servicio** (Advanced → Services) con el comando `php ~/qrcanvas/artisan queue:work --sleep=3 --tries=3 --max-time=3600`. Mientras no haya jobs reales se puede usar `QUEUE_CONNECTION=sync` y no crear el servicio |
| **Scheduler** (`schedule:run`) | **Tarea programada** cada minuto: `php ~/qrcanvas/artisan schedule:run` (vencimiento de pases F6-07, limpiezas) |
| **Archivos** (`storage/app/public`, medialibrary) | El disco de la cuenta es **persistente**: los archivos sobreviven a los despliegues (a diferencia de Render). Vigilar la cuota del plan |
| **Correo** | SMTP de alwaysdata (`MAIL_MAILER=smtp`) |
| **HTTPS** | Certificado Let's Encrypt automático del panel; `trustProxies('*')` ya está en `bootstrap/app.php` |

## 4. Variables de entorno

| Variable | Obligatoria | Valor en producción / descripción |
|----------|-------------|-----------------------------------|
| `APP_NAME` | Sí | `QRCanvas` |
| `APP_ENV` | Sí | `production` |
| `APP_KEY` | Sí | `php artisan key:generate`. **Secreta**; nunca en git |
| `APP_DEBUG` | Sí | `false` (crítico) |
| `APP_URL` | Sí | Origen público (se usa para construir las URLs de los QR) |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` / `APP_FAKER_LOCALE` | Sí | `es` / `es` / `es_ES` |
| `DB_CONNECTION` | Sí | `pgsql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Sí (o `DB_URL`/`DATABASE_URL`) | Datos de la BD del panel. **Secretos** |
| `SESSION_DRIVER` / `SESSION_LIFETIME` | Sí | `database` / `120` |
| `SESSION_SECURE_COOKIE` | Sí en prod | `true` (cookie solo por HTTPS) |
| `QUEUE_CONNECTION` | Sí | `database` (o `sync` sin worker) |
| `CACHE_STORE` | Sí | `database` (o `file`) |
| `FILESYSTEM_DISK` | Sí | `local` |
| `MEDIA_DISK` | F2-01 | `media` (disco público persistente de medialibrary, [ADR-0006](adr/0006-medios-con-medialibrary.md)) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | F5-02 | SMTP de alwaysdata |
| `LOG_CHANNEL` / `LOG_STACK` / `LOG_LEVEL` | Sí | `stack` / `daily` / `warning` (JSON en F1-07) |
| `BCRYPT_ROUNDS` | No | `12` |
| `PAYMENT_PROVIDER` | F6 | `manual` (único valor hoy, [ADR-0008](adr/0008-pagos-manuales-y-puerto-de-pasarela.md)) |
| `SENTRY_LARAVEL_DSN`, `VITE_SENTRY_DSN` | F9-05 | Monitoreo |

Variables expuestas al navegador **solo** con prefijo `VITE_` y nunca secretas. Mantener `.env.example` sincronizado con esta tabla.

## 5. Render (despliegue existente)

`render.yaml` crea un web service Docker, un worker (`queue:work`) y un Postgres administrado. El `Dockerfile` tiene 3 etapas
(assets con Node 22 Debian slim → vendor con Composer → runtime `php:8.3-cli-alpine`) y `docker/entrypoint.sh` corre
`package:discover`, `storage:link`, `migrate --force`, `pages:fix-domain`, cachés y `php artisan serve`. Detalle en [`DEPLOY.md`](../DEPLOY.md).

Limitaciones que motivan la recomendación de alwaysdata:
| Limitación | Consecuencia |
|------------|--------------|
| Disco **efímero** | `storage/app/public` (QR PNG, futuros medios) se pierde en cada deploy salvo disco persistente pago o S3 |
| `php artisan serve` en producción | Servidor de desarrollo de un solo proceso |
| Arranque en frío del plan gratuito (~30 s) | Mala primera impresión al escanear un QR |
| El worker es un servicio aparte (pago) | Costo extra para la cola |

> ⚠️ **S5**: `docker/entrypoint.sh` imprime `DATABASE_URL` (con contraseña) en los logs. Se elimina en **F0-03** y hay que
> **rotar la contraseña** de la BD de Render si esos logs existieron.

## 6. Migraciones en el despliegue

- Siempre `php artisan migrate --force` **después** de `composer install` y **antes** de cachear la configuración.
- Migraciones **aditivas** y compatibles hacia atrás ([19](19-migraciones.md)): una migración fallida deja la versión anterior
  funcionando si el código nuevo aún no se activó (`php artisan down` durante el despliegue).
- Antes de migraciones con datos: `pg_dump` manual ([19 §4](19-migraciones.md)).

## 7. Checklist de release a producción

- [ ] CI en verde en el PR (jobs `php` y `js`).
- [ ] Probado en local (y en staging si existe): login, editor, guardar, página pública desde el celular.
- [ ] Migraciones revisadas (aditivas; sin pérdida de datos) y backup reciente.
- [ ] Variables de entorno nuevas cargadas en el `.env` del servidor.
- [ ] Tag `vX.Y.Z` creado en `main`.
- [ ] Tras el deploy: `GET /up` responde 200; `/page?uuid=` de una página conocida se ve.
- [ ] `php artisan queue:restart` si cambió código de jobs.
- [ ] Entrada en la bitácora con el resultado.

## 8. Rollback

- Código: `git checkout vX.Y.(Z-1)` → `composer install --no-dev --optimize-autoloader` → `npm ci && npm run build`
  (o restaurar el `public/build` anterior) → `config:cache route:cache view:cache` → `queue:restart`.
- BD: las migraciones no se revierten en producción; por eso son aditivas. Si hace falta, se escribe una migración correctiva nueva.
- Render: "Rollback" al deploy anterior desde el panel.
