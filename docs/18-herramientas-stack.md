# 18 — Herramientas, paquetes, servicios y extensiones

> Estado: ✅ ya instalado · 🆕 agregar (en la fase indicada) · 💡 opcional · ❌ no usar / quitar.
> Regla: no agregar nada fuera de esta lista sin registrarlo aquí y en la bitácora ([13 §8](13-convenciones.md#8-dependencias)).

## 1. Requisitos de la máquina

| Herramienta | Versión | Para qué |
|-------------|---------|----------|
| PHP | 8.3+ con `pdo_pgsql`, `gd`, `mbstring`, `intl`, `zip`, `bcmath`, `exif` | Runtime de Laravel 13 (`gd` para QR y conversiones de imágenes) |
| Composer | 2.x | Dependencias PHP |
| Node.js | 22 LTS | Vite 8 / Tailwind 4 (el `Dockerfile` ya usa Node 22) |
| npm | 10+ | Hay `package-lock.json`; no mezclar con pnpm/yarn |
| PostgreSQL | 16 | BD en todos los entornos ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md)) |
| Git | 2.4x | Control de versiones |
| Laravel Herd **o** Laragon **o** Docker Desktop | reciente | PHP/Postgres locales en Windows ([12 §2](12-despliegue.md)) |
| GitHub CLI (`gh`) | | PRs desde terminal |
| OpenCode | v2.x | Agente implementador ([17](17-trabajo-con-ias.md)); el repo ya tiene `.opencode/` |
| Claude Code | | Orquestador/revisor |

## 2. Extensiones de VS Code

Guardar en `.vscode/extensions.json` (🆕; hoy `.vscode` está en `.gitignore` → quitar esa línea o forzar el archivo):

| Extensión | ID | Para qué |
|-----------|----|----------|
| Laravel (oficial) | `laravel.vscode-laravel` | Autocompletado de rutas, vistas, config, Inertia |
| PHP Intelephense | `bmewburn.vscode-intelephense-client` | Análisis y navegación PHP |
| Laravel Pint | `open-southeners.laravel-pint` | Formato PHP al guardar |
| PHPUnit Test Explorer | `recca0120.vscode-phpunit` | Correr tests PHP desde el editor |
| Vue - Official | `Vue.volar` | Vue 3 + TS |
| ESLint | `dbaeumer.vscode-eslint` | Lint JS/TS/Vue |
| Prettier | `esbenp.prettier-vscode` | Formato del front |
| Tailwind CSS IntelliSense | `bradlc.vscode-tailwindcss` | Clases y tokens (Tailwind 4) |
| Vitest | `vitest.explorer` | Tests de front |
| Playwright Test | `ms-playwright.playwright` | E2E |
| GitLens | `eamodio.gitlens` | Historial/blame |
| Error Lens | `usernamehw.errorlens` | Errores en línea |
| DotENV | `mikestead.dotenv` | Resaltado de `.env` |
| Markdown All in One | `yzhang.markdown-all-in-one` | Docs |
| Markdown Preview Mermaid 💡 | `bierner.markdown-mermaid` | Diagramas en docs |
| Thunder Client / REST Client 💡 | `rangav.vscode-thunder-client` / `humao.rest-client` | Probar endpoints JSON |
| Claude Code | | Agente |

## 3. Dependencias del proyecto

### 3.1 Backend (Composer)
| Paquete | Estado | Uso |
|---------|--------|-----|
| `laravel/framework` ^13.8 | ✅ | Framework |
| `inertiajs/inertia-laravel` ^3.1 | ✅ | Puente con Vue |
| `endroid/qr-code` ^6.0 | ✅ | QR en servidor (PNG/SVG, logo) — [ADR-0010](adr/0010-qr-dinamico-y-generacion-propia.md) |
| `spatie/laravel-medialibrary` ^11 | ✅ instalado, **sin uso** (tabla `media` creada) | Medios — F2-01, [ADR-0006](adr/0006-medios-con-medialibrary.md) |
| `spatie/laravel-permission` ^6.15 | ✅ instalado, **sin configurar** (sin migración) | Roles y permisos — F5-01, [ADR-0007](adr/0007-roles-spatie-y-entitlements-propios.md) |
| `laravel/tinker` | ✅ | Consola |
| `larastan/larastan` (dev) | 🆕 F0-07 | Análisis estático nivel 5 |
| `mews/purifier` o `ezyang/htmlpurifier` | 🆕 F4-03 | Sanear `rich-text` en el servidor |
| `setasign/fpdf` 💡 | F4-05 | `PdfWriter` de endroid para el PDF imprimible del QR |
| `sentry/sentry-laravel` | 🆕 F9-05 | Errores en servidor |
| `laravel/socialite` 💡 | F5 (P6) | Login con Google |
| `tightenco/ziggy` 💡 | F1 | `route()` en Vue (evita URLs a mano como `/editor`, bug D4) |

### 3.2 Desarrollo PHP
| Paquete | Estado | Uso |
|---------|--------|-----|
| `phpunit/phpunit` ^12.5, `mockery/mockery` | ✅ | Tests ([14](14-testing-calidad.md)) |
| `laravel/pint` | ✅ (sin `pint.json`) | Formato — `pint.json` en F0-07 |
| `laravel/pail` | ✅ | Logs en vivo (`composer dev`) |
| `nunomaduro/collision`, `fakerphp/faker`, `laravel/pao` | ✅ | Errores de consola, datos falsos |

### 3.3 Frontend (npm)
| Paquete | Estado | Uso |
|---------|--------|-----|
| `vue` 3.5, `@inertiajs/vue3` 3 | ✅ | Base |
| `axios` | ✅ | HTTP (solo en `Services/`) |
| `vite` 8, `laravel-vite-plugin` 3, `@vitejs/plugin-vue` | ✅ | Build |
| `tailwindcss` 4 + `@tailwindcss/vite` | ✅ | Estilos |
| `concurrently` | ✅ | `composer dev` |
| `pinia` | 🆕 F0-09 | Stores (editor, auth, entitlements) |
| `typescript` + `vue-tsc` | 🆕 F0-09 | Tipos en código nuevo |
| `@vueuse/core` | 🆕 F3 | Utilidades (`useEventListener`, `useDebounceFn`, `onClickOutside`, `useMagicKeys`) |
| `lucide-vue-next` | 🆕 F3 | Íconos de la UI |
| `vuedraggable` | 🆕 F3 | Reordenar tarjetas y capas |
| `qrcode` / `qr-code-styling` | 🆕 F3-14 / F4-05 | QR en cliente (reemplaza quickchart) y diseñador de QR |
| `jspdf` 💡 | F4-05 | PDF imprimible en cliente (alternativa a `setasign/fpdf`) |
| `canvas-confetti` | 🆕 F4-10 | Efectos de página |
| `dompurify` | 🆕 F4-03 | Sanear `rich-text` al renderizar |
| `browser-image-compression` | 🆕 F2-04 | Redimensionar/WebP antes de subir |
| `chart.js` + `vue-chartjs` | 🆕 F7-04 | Gráficas |
| `vue-i18n` | 🆕 F9-01 | Traducciones |
| `@sentry/vue` | 🆕 F9-05 | Errores en el navegador |

### 3.4 Desarrollo y calidad del front
| Paquete | Estado | Uso |
|---------|--------|-----|
| `eslint` 9, `eslint-plugin-vue`, `typescript-eslint`, `eslint-config-prettier` | 🆕 F0-09 | Lint (flat config) |
| `prettier`, `prettier-plugin-tailwindcss` | 🆕 F0-09 | Formato y orden de clases |
| `vitest`, `@vitest/coverage-v8` | 🆕 F0-09 | Tests |
| `@vue/test-utils`, `happy-dom`, `@pinia/testing` | 🆕 F0-09 | Tests de componentes |
| `playwright` | 🆕 F0-12 | E2E — instalado **solo** en `../QRCanvasPlatform-pruebas-e2e` |

### 3.5 Listados en `ARCHITECTURE.md` pero no instalados
| Paquete | Recomendación |
|---------|---------------|
| PrimeVue | ❌ Sistema de diseño propio con Tailwind ([15](15-diseno-ui.md)); PrimeVue impone su estética y pesa |
| Pest | ❌ Se eligió PHPUnit ([14 §2](14-testing-calidad.md#2-herramientas)) |
| Zod | 💡 Solo si la validación en el front lo requiere; la autoritativa es la de PHP ([ADR-0005](adr/0005-documento-de-pagina-versionado.md)) |
| Vue Sonner | 💡 Puede servir como `Toast` (alternativa a uno propio) |
| Floating UI | 💡 Para tooltips/dropdowns del editor si los propios no alcanzan |
| VueUse | 🆕 F3 (ver §3.3) |

## 4. Servicios externos

| Servicio | Uso | Plan inicial | Fase |
|----------|-----|--------------|------|
| **alwaysdata** | Hosting PHP + PostgreSQL + SMTP + servicios/tareas programadas | Gratuito → pago al crecer | Decidido (P13, [ADR-0011](adr/0011-hosting-alwaysdata.md)) |
| **Render** | Hosting actual con Docker (web + worker + Postgres) | Starter | ✅ existente ([12 §5](12-despliegue.md)) |
| **GitHub** | Repo, Actions (CI), Dependabot | Free | F0-10 |
| SMTP de alwaysdata | Emails (verificación, reset, avisos) | Incluido | F5-02 |
| **Sentry** | Monitoreo de errores | Free | F9-05 |
| Cloudflare Turnstile 💡 | Anti-bots en formularios públicos | Free | F7 |
| Bunny Fonts / Google Fonts | Tipografías (Vite ya carga Instrument Sans de Bunny) | Free | ✅ / F3 |
| YouTube / Vimeo / Spotify / Google Maps (embeds) | Video, audio, mapas sin costo de almacenamiento | Free | F4 |
| NVIDIA NIM | Modelos para OpenCode | Según cuenta | — |
| `quickchart.io` | QR externos en editor y plantillas | ❌ quitar (F3-14, F4-05) | — |

## 5. Archivos de configuración del repo

| Archivo | Estado | Contenido |
|---------|--------|-----------|
| `composer.json` | ✅ | Agregar scripts `lint`, `analyse` (F0-07) |
| `package.json` | ✅ | Agregar `lint`, `typecheck`, `test:js`, `test:js:coverage` (F0-09) |
| `vite.config.js` | ✅ | Agregar alias `@` → `resources/js` (F0-09) |
| `phpunit.xml` | ✅ | Cambiar a PostgreSQL `qrcanvas_test` (F0-08) |
| `pint.json` | 🆕 F0-07 | Preset `laravel` |
| `phpstan.neon` + `phpstan-baseline.neon` | 🆕 F0-07 | Larastan nivel 5, rutas `app/`, `src/` |
| `tsconfig.json` | 🆕 F0-09 | `strict`, alias `@/*` |
| `eslint.config.js`, `.prettierrc` | 🆕 F0-09 | |
| `vitest.config.ts` | 🆕 F0-09 | `happy-dom`, incluye `tests/Js/**` y `tests/Frontend/**` |
| `.env.example` | ✅ | PostgreSQL y valores en español (F0-05); sincronizado con [12 §4](12-despliegue.md#4-variables-de-entorno) |
| `Dockerfile`, `render.yaml`, `docker/entrypoint.sh` | ✅ | Solo para Render; quitar el DEBUG del entrypoint (F0-03) |
| `.github/workflows/ci.yml`, `.github/dependabot.yml`, `.github/pull_request_template.md` | 🆕 F0-10 | |
| `.vscode/extensions.json`, `.vscode/settings.json` | 🆕 | Ver §2 |
| `.opencode/` | ✅ | Configuración y skill `design-palette.md` de OpenCode |
| `config/palette.php` | ✅ | Paleta actual → tokens claros/oscuros en [15](15-diseno-ui.md) |
