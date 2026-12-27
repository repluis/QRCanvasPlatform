# QRCanvas

Plataforma web para crear páginas para compartir por QR: invitaciones de cumpleaños, propuestas de matrimonio o
noviazgo, graduaciones o menús de restaurante. El usuario elige una **plantilla**, la personaliza en un **editor visual**
(texto, imágenes, formas, carrusel, botones de navegación…), la **publica** y obtiene un **código QR**. Quien escanea
el QR ve la página en su celular, sin instalar nada.

**Stack**: Laravel 13 (PHP 8.3+) con arquitectura limpia por módulos en `src/` · Inertia 3 + Vue 3 + Vite 8 + Tailwind 4
(`resources/js/`) · PostgreSQL 16 · `spatie/laravel-permission`, `spatie/laravel-medialibrary`, `endroid/qr-code`.

> Si eres una IA o vas a trabajar en el código, lee primero **[AGENTS.md](AGENTS.md)**.
> Toda la documentación está en **[docs/](docs/README.md)**: el estado actual está en [docs/01](docs/01-estado-actual.md)
> y las tareas en el [roadmap](docs/02-roadmap.md).

## Requisitos

- PHP 8.3+ con las extensiones `pdo_pgsql`, `gd`, `mbstring`, `intl`, `zip`, `bcmath` y `exif`
- Composer 2
- Node.js 22 y npm 10
- PostgreSQL 16, nativo o con Docker (`docker-compose.yml` incluido)

En Windows, lo más simple es Laravel Herd o Laragon para PHP, más Docker Desktop para PostgreSQL. Detalle en
[docs/18](docs/18-herramientas-stack.md).

## Instalación local

```bash
git clone https://github.com/repluis/QRCanvasPlatform.git && cd QRCanvasPlatform

# 1. Base de datos: crea `qrcanvas` y `qrcanvas_test` (usuario y contraseña: postgres/postgres)
docker compose up -d                 # o crea las dos BD en tu PostgreSQL nativo

# 2. Copia .env.example a .env, instala dependencias, genera la APP_KEY, migra y compila el front
composer setup
```

Si tu PostgreSQL usa otras credenciales, ajusta `DB_*` en `.env` antes de `composer setup`, o edítalas después y corre
`php artisan migrate`.

## Comandos

| Comando | Qué hace |
|---------|----------|
| `composer dev` | Servidor (`:8000`), cola, logs (pail) y Vite, todo junto |
| `composer test` | Tests de PHPUnit |
| `./vendor/bin/pint` | Formatea el código PHP |
| `npm run build` | Compila el front para producción |
| `php artisan migrate` | Aplica migraciones nuevas |

## Estructura

```
src/<Modulo>/{Domain,Application,Infrastructure}   backend por módulos (Pages, Auth, QR, …)
resources/js/Pages/<Feature>/                      frontend por features (Inertia + Vue)
database/migrations/                               todas las migraciones
docs/                                              documentación, ADRs y bitácora
```

## Rutas públicas que no se pueden romper

Los QR ya impresos apuntan a `GET /page?uuid=<uuid>` (también existen `&card=N` y `&autoprint=1`). Esa ruta debe funcionar
siempre.

## Despliegue

El hosting decidido es **alwaysdata**. Hoy todavía existe el despliegue en Render con Docker, que se retirará.
Ver [docs/12-despliegue.md](docs/12-despliegue.md).
