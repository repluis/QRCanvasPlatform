# Bitácora del proyecto

> Registro cronológico **inverso** (lo más nuevo arriba). Una entrada por sesión de trabajo o tarea.
> Formato en [PLANTILLA.md](PLANTILLA.md). Quien escribe: humano o IA (indicar agente y modelo).

---

## 2026-12-27 — Preparación del despliegue en alwaysdata (F0-13 / F0-14)
- **Autor**: Claude Code (Opus 5.5), a pedido del dueño
- **Decisiones del dueño**: QRCanvas va como **segundo sitio** en la cuenta de alwaysdata de FestiFondo (`itsluisforyour`,
  plan gratuito: 200 MB de disco, 3 GB de RAM, 79.59 MB ya usados). **P15b**: BD nueva en alwaysdata + copia de datos desde
  Supabase (no se adopta el esquema de Prisma). Push de `main` autorizado.
- **Qué se hizo**: `pages:fix-domain` acepta `--from=` con uno o varios dominios viejos (`fbc8e3f`). Fuera del repo, en
  `Escritorio\desplegar proyecto\qrcanvas\`: `vendor.tar.gz` sin dependencias de desarrollo (4.9 MB → ~25 MB),
  `build.tar.gz`, `copiar-datos.ps1` y la guía `alwaysdata - QRCanvas pasos.txt` (mismo método que FestiFondo: vendor y
  front armados en la PC porque `composer install`/`npm` en el servidor llenan el disco).
- **Hallazgo**: el `DATABASE_URL` del `.env` de la versión Node apunta a una BD **local** (16 users, 40 pages, 15 MB), no a
  Supabase. La URI de Supabase la pone el dueño en su terminal al correr el script (las claves no pasan por el chat).
- **Pruebas**: `copiar-datos.ps1` probado de punta a punta contra una BD temporal local con las migraciones de Laravel:
  16/40 filas copiadas, hashes convertidos a `$2y$`, la segunda corrida se niega a duplicar. BD temporal borrada.
- **Siguiente paso**: el dueño ejecuta los pasos 1–8 de la guía; luego F0-14 se marca `[x]` y se retira Render.

## 2026-12-27 — F0-05 y F0-06: entorno local y README
- **Autor**: Claude Code (Opus 5.5)
- **Tarea**: F0-05, F0-06 · directo en `main` (a pedido del dueño, ya no se usan ramas por tarea)
- **Qué se hizo**: `.env.example` con PostgreSQL (`qrcanvas`, postgres/postgres), `APP_NAME=QRCanvas`, `APP_LOCALE=es`,
  `APP_FAKER_LOCALE=es_ES`, `SESSION_SECURE_COOKIE`; se quitaron Redis/Memcached/AWS que no se usan. `docker-compose.yml`
  opcional con `postgres:16` que crea `qrcanvas` y `qrcanvas_test` (`docker/postgres-init/`). README real del proyecto (D1, D2).
- **Migraciones / dependencias nuevas**: ninguna
- **Pruebas**: no se corrieron (pedido del dueño). Tu `.env` local no se tocó: si usa SQLite, cámbialo a `pgsql`.
- **Siguiente paso**: F0-07 (Pint + Larastan) o el adelanto del layout del editor.

## 2026-12-27 — F0-01 a F0-04: seguridad urgente y bugs
- **Autor**: Claude Code (Opus 5.5)
- **Tarea**: F0-01, F0-02, F0-03 (parcial), F0-04
- **Rama / commits**: `feat/f0-security-fixes` · `4db451c`, `a4ed9b2`, `8f98b24`, `fceabda`
- **Qué se hizo**:
  - F0-01: `Page::assertOwnedBy()`, `PageNotFoundException` (→ 404 en `bootstrap/app.php`), `GetOwnedPageAction` en el editor;
    `SavePageAction` y `TogglePageStatusAction` verifican dueño; al actualizar se conservan dueño, uuid y `status` (D3).
  - F0-02: `/qr/generate` exige sesión, CSRF, `GenerateQrRequest` y `throttle:30,1`; sin `logo_path` ni subida de logo;
    `QRService` ya no escribe PNG en disco (devuelve el binario o un data URI; también `/qr/love`).
  - F0-03: el entrypoint ya no imprime `DATABASE_URL`.
  - F0-04: `loadPage()` → `/canvas` (D4), `use` de `RegisterUserAction` (D5), sin excepciones de CSRF (S6).
- **Decisiones**: el registro ahora **redirige a `/`** en vez de devolver JSON (el formulario usa `useForm` de Inertia y con JSON
  fallaba). Las llamadas de `Home.vue` pasan a `canvas.service.js` con axios: usaban un `<meta name="csrf-token">` que no existe
  en `app.blade.php` (daban 419). `/qr/generate` responde `image/png` (ningún componente lo usaba; se borró el código muerto del front).
- **Migraciones**: ninguna · **Dependencias nuevas**: ninguna
- **Pruebas**: por pedido del dueño **no se escribieron ni corrieron tests** en esta etapa (catálogo de 14 §4 pendiente).
  Verificado: `php -l`, `route:list`, Pint en los archivos tocados, `npm run build` OK.
- **Pendiente (manual, del dueño)**: **rotar la contraseña de la BD de Render** (o borrarla en F0-14) → F0-03 queda `[~]`.
- **Siguiente paso**: F0-05 (entorno local con PostgreSQL) y F0-06 (README).

## 2026-12-26 — Decisiones del dueño: hosting, versión Node y base de datos
- **Autor**: Claude Code (Opus 5.5), a pedido del dueño
- **Decisiones**:
  - P13: hosting en **alwaysdata**; Render se retira tras el primer despliegue exitoso → [ADR-0011](../adr/0011-hosting-alwaysdata.md) pasa a *Aceptado*.
  - P14: la versión Node (`../QRCanvasPlatformLc`) se **archiva**; se porta el **layout nuevo del editor** (F3-03a de esa versión) en F3-03.
  - P15: se conserva la **BD de la versión Node** (Supabase) → [ADR-0012](../adr/0012-bd-produccion-de-la-version-node.md).
    Diferencias de esquema detectadas (sin tabla `migrations` ni tablas de Laravel, sin `remember_token`, hashes de `bcryptjs`)
    → procedimiento de adopción en [19 §6](../19-migraciones.md).
- **Nueva pregunta**: P15b — ¿la BD sigue en Supabase o se muda al PostgreSQL de alwaysdata? (recomendado: mudarla).
- **Roadmap**: nuevas tareas F0-13 (adoptar la BD) y F0-14 (primer despliegue en alwaysdata y retiro de Render).
- **Docs actualizados**: preguntas-abiertas, 02, 12, 19, ADR-0011, ADR-0012 (nuevo), adr/README, 01, AGENTS.md.
- **No se modificó código.**

## 2026-12-26 — Documentación integral de la versión Laravel
- **Autor**: Claude Code (Opus 5.5), a pedido del dueño
- **Tarea**: — (preparación previa al roadmap)
- **Decisiones**:
  - **P0: volver a Laravel** como versión principal; la versión Node (`../QRCanvasPlatformLc`) deja de serlo → [ADR-0001](../adr/0001-monolito-laravel-inertia.md).
  - Se conservan las decisiones de producto de la versión Node (P1 pagos manuales, P2 $1.00 USD por diseño, P3 sin dominio).
  - Se proponen alwaysdata como hosting ([ADR-0011](../adr/0011-hosting-alwaysdata.md), P13) y PostgreSQL en todos los entornos (ADR-0002).
- **Qué se hizo**: se crearon `AGENTS.md`, `CLAUDE.md` y la carpeta `docs/` completa, adaptada de `../QRCanvasPlatformLc/docs`
  a Laravel + Inertia: visión, estado actual, roadmap F0–F9, arquitectura por módulos en `src/`, guías back/front, modelo de
  datos, editor, plantillas, roles y planes (spatie/permission + entitlements propios), rutas, seguridad, despliegue
  (alwaysdata y Render), convenciones, testing (PHPUnit + Vitest con el patrón de `habitanto-laravel/tests`), diseño UI,
  rediseño del editor, trabajo con IAs, herramientas, migraciones, ADRs 0001–0011, glosario y preguntas abiertas.
- **Hallazgos al revisar el código** (registrados como deuda en [01 §3](../01-estado-actual.md)):
  S1/S2 páginas ajenas editables (IDOR) → F0-01; S3/S4 `/qr/generate` público con `logo_path` y PNG acumulados → F0-02;
  S5 el entrypoint imprime `DATABASE_URL` → F0-03; S6 login/registro sin CSRF y bugs D3/D4/D5 → F0-04.
  Además: `.env.example`/`phpunit.xml` con SQLite incompatible con las migraciones (D2), `ExampleTest` falla.
- **No se modificó código.** `ARCHITECTURE.md`, `TEMPLATES.md` y `DEPLOY.md` se mantienen.
- **Siguiente paso**: responder P13 (hosting), P14 (qué hacer con la versión Node) y P15 (qué BD se conserva); empezar F0-01.

## 2026-10 → 2026-12 — Trabajo en la versión Node
- La plataforma se reescribió en `../QRCanvasPlatformLc` (Vue + Express + Prisma, Vercel + Supabase): arquitectura limpia del
  backend, documentación completa y nuevo layout del editor (F3-03a). Ver su `docs/bitacora/BITACORA.md`.
- Este repo no recibió commits en ese periodo.

## 2026-09-25 — Arreglos de despliegue y registro (`2747faf`, `edfc681`, `459e8fe`)
- Migraciones antes de `config:cache` en el entrypoint (para que `DATABASE_URL` se resuelva).
- `edfc681` agregó un "debug" que imprime variables de entorno, **incluida `DATABASE_URL`** → origen del problema S5 (F0-03).
- Formulario de registro con `GET /register` y enlace desde login.

## 2026-08-27 — Estado de página, restaurante y navegación (`dd52103`, `b0fbac9`, `4180d55`, `bedb95f`, `b882969`, `27f5aa7`)
- Activar/desactivar página sin borrarla (columna `status`); la pública da 404 si está desactivada.
- Plantilla profesional de restaurante + imágenes SVG de gastronomía.
- Elemento `navigation` (botones que saltan a tarjetas por índice).
- Pestañas de la biblioteca en vertical, un componente por categoría; arreglos de legibilidad del panel de texto.

## 2026-07-31 — Ajustes del despliegue en Render (`d2a30e7`, `fa9203f`, `5d23901`, `7abbae8`, `9c68938`, `07118c1`)
- Etapa de assets en Debian slim (bindings nativos de rolldown/oxide fallaban en Alpine); rutas de imports sensibles a mayúsculas.
- Permisos del entrypoint y de `public/` para el usuario 1000; `DATABASE_URL` de Render.
- `trustProxies('*')` para generar URLs HTTPS detrás del proxy.
- Comando `pages:fix-domain` para reemplazar el dominio viejo de Render horneado en los QR guardados.

## 2026-07-30 — QR, impresión, plantillas y carrusel (`00fe328`, `e9d4717`, `39e36e7`, `b3036e1`, `f01ca5a`, `6b496ae`, `efe2fa6`)
- QR siempre en la primera tarjeta con la URL fija de la página (solo color editable); apunta a `/page` (pública).
- Imprimir por tarjeta y todas las visibles (`?card=N&autoprint=1`).
- `Show.vue` responsive en móvil escalando con `transform`.
- Sistema de plantillas con 4 presets (noviazgo, cumpleaños, matrimonio, graduación) y sección en el Home.
- Pestaña de animaciones (corazones flotantes, estrellas…); elemento carrusel; fondo transparente.
- Archivos de despliegue en Render (`Dockerfile`, `render.yaml`, `DEPLOY.md`).

## 2026-07-29 — Inicio del proyecto (`573997d`, `f4453d4`, `5d380e2`, `89fc7c2`)
- Proyecto Laravel 13 + Inertia + Vue con estructura DDD en `src/` (`ARCHITECTURE.md`).
- Módulo de auth y editor de páginas con UUID.
- Sistema de paleta (`config/palette.php`) y componentes de layout reutilizables.
- Formas, fondos de color, biblioteca de frases de amor y sistema multi-tarjeta.
