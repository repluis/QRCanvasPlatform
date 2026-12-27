# 01 — Estado actual del proyecto

> Fotografía al **2026-12-26** (rama `main`, commit `459e8fe` del 2026-09-25). Actualiza este documento cuando una fase
> del roadmap cambie algo de aquí.

## 1. Historia corta

1. **2026-07-29/31** — Nace en **Laravel 13 + Inertia + Vue**: auth, editor multi-tarjeta, QR, plantillas (4), impresión
   por tarjeta, carrusel, despliegue en **Render** con Docker (`Dockerfile`, `render.yaml`, `docker/entrypoint.sh`).
2. **2026-08-27** — Activar/desactivar página (`status`), plantilla de restaurante, elemento `navigation`, pestañas de biblioteca.
3. **2026-09-25** — Último commit: arreglos de entrypoint y formulario de registro.
4. **2026-10 → 2026-12** — Se reescribió en Node (`../QRCanvasPlatformLc`: Vue + Express + Prisma, Vercel + Supabase)
   y se documentó a fondo (`docs/`, roadmap F0–F9, ADRs).
5. **2026-12-26** — El dueño decide **volver a Laravel** como versión principal ([ADR-0001](adr/0001-monolito-laravel-inertia.md)).
   Se crea esta documentación. **El código de este repo no ha cambiado desde el 2026-09-25.**

## 2. Qué funciona hoy

### Backend (`src/`, `app/`, `routes/`, `bootstrap/`)
| Pieza | Archivo | Estado |
|-------|---------|--------|
| Rutas por módulo cargadas en `then:` | `bootstrap/app.php` | ✅ (`auth.php`, `qr.php`, `pages.php`) |
| Proveedores de módulo | `bootstrap/providers.php` | ✅ `AuthServiceProvider`, `PagesServiceProvider` |
| Middleware Inertia (comparte `auth.user`) | `src/Shared/Infrastructure/Middleware/HandleInertiaRequests.php` | ✅ |
| `trustProxies('*')` (proxy de Render) | `bootstrap/app.php` | ✅ |
| Kernel de dominio mínimo (`Entity`, `ValueObject`, `RepositoryInterface`, `HasUuid`) | `src/Shared/Domain/` | ✅ |
| Auth por sesión: login, registro, logout | `src/Auth/**` | ✅ (con fallos, ver §3) |
| Páginas: crear/actualizar (un solo `POST /pages`), ver pública, activar/desactivar | `src/Pages/**` | ✅ (con fallos de autorización, ver §3) |
| Editor (`GET /canvas?uuid=`) con lista de páginas del usuario | `PageController@editor` | ✅ |
| Página pública `GET /page?uuid=` (404 si `status=false`) | `PageController@show` | ✅ |
| Plantillas en código, autodescubiertas | `src/Pages/Domain/Templates/` | ✅ 5 plantillas |
| Crear página desde plantilla (inserta QR en la tarjeta 1 oculta, "baile de dos pasos") | `CreatePageFromTemplateAction` | ✅ |
| QR en servidor con `endroid/qr-code` (PNG en `storage/app/public/qr`) | `src/QR/Application/Services/QRService.php` | ✅ (inseguro, ver §3) |
| Página demo `/qr/love` | `QRController@love` | ✅ |
| Comando `pages:fix-domain` (reemplaza dominio viejo de Render en QR guardados) | `app/Console/Commands/FixLegacyDomainCommand.php` | ✅ |
| Health check `/up` | `bootstrap/app.php` | ✅ |

Plantillas: `birthday-invitation`, `dating-proposal`, `graduation-invitation`, `marriage-proposal`, `restaurant` (`RestaurantTemplate`, 35 KB).

Módulos de `src/` **solo con carpetas vacías** (`.gitkeep`): `Analytics`, `Campaigns`, `Domains`, `Media`, `Roles`, `Settings`, `Users`.

### Frontend (`resources/js/`)
| Pieza | Ubicación | Estado |
|-------|-----------|--------|
| Entrada Inertia, `MainLayout` por defecto | `resources/js/app.js` | ✅ (JS, sin Pinia ni TypeScript configurados) |
| Paleta oscura por config → variables CSS | `config/palette.php` → `resources/views/app.blade.php`, `resources/css/app.css` (`@theme`) | ✅ |
| Layout: `AppHeader`, `AppSidebar`, `AppFooter`; UI: `BaseButton`, `BaseCard` | `resources/js/Components/{layout,ui}/` | ✅ |
| Dashboard (plantillas + mis páginas + activar/desactivar) | `resources/js/Pages/Home.vue` | ✅ (usa `fetch` y `alert()`) |
| Login / Registro | `resources/js/Pages/Auth/Views/` | ✅ |
| Editor multi-tarjeta (22 KB en un solo archivo) | `resources/js/Pages/Pages/Views/Editor.vue` + `Composables/useCanvas.js` | ✅ |
| Biblioteca lateral: imágenes (SVG embebidos), formas, frases, animaciones, carrusel, fondos | `resources/js/Pages/Pages/Components/Sidebar/` | ✅ |
| Paneles de propiedades: texto/forma, QR, navegación | `resources/js/Pages/Pages/Components/*PropertiesPanel.vue` | ✅ parcial |
| Vista pública (escalado móvil, `?card=N`, `?autoprint=1`) | `resources/js/Pages/Pages/Views/Show.vue` | ✅ |
| Imprimir una tarjeta o todas las visibles | `Editor.vue` (`printCard`, `printAllVisible`) | ✅ |
| QR en el editor y en plantillas vía `https://quickchart.io/qr` (servicio externo) | `Editor.vue`, `QRPropertiesPanel.vue`, `CreatePageFromTemplateAction` | ✅ (dependencia externa, ver D12) |

### Elementos del editor existentes
`text`, `image`, `shape` (16 formas), `qr`, `animation`, `carousel`, `navigation` (definidos de facto en `useCanvas.js`;
`Types/canvas.ts` está desactualizado: solo declara `text | image`).

### Modelo de datos actual
`users` (+ `uuid`), `pages` (`title`, `elements` json legado, `canvases` json, `background`, `status` bool, `slug`, `uuid`,
`user_id`), `media` (de medialibrary, **sin uso**), y las tablas de Laravel (`sessions`, `cache`, `jobs`, `password_reset_tokens`…).
Detalle en [06](06-modelo-datos.md) y [19](19-migraciones.md).

### Calidad
- Tests: solo los `ExampleTest` de Laravel. `tests/Feature/ExampleTest` **falla** (`GET /` exige sesión → 302).
- `phpunit.xml` usa SQLite en memoria, pero las migraciones usan `pgcrypto`/`gen_random_uuid()` → **no corren en SQLite**.
- Sin CI, sin Larastan, sin ESLint/Prettier, sin Vitest. Pint está instalado pero sin configuración ni uso en CI.

## 3. Deuda técnica y problemas conocidos

### 3.1 Seguridad (urgente, fase F0)
| # | Problema | Impacto | Tarea |
|---|----------|---------|-------|
| S1 | `PageController@editor` carga **cualquier** página por `uuid` sin verificar que sea del usuario | Un usuario logueado puede abrir el editor con la página de otro | F0-01 |
| S2 | `POST /pages` con `id` actualiza **cualquier** página: `SavePageAction` no verifica dueño (IDOR) y además reasigna `user_id` al usuario actual | Robo/sobrescritura de páginas ajenas | F0-01 |
| S3 | `POST /qr/generate` es público, está exento de CSRF y acepta `logo_path` → el servidor lee **cualquier ruta de archivo** que le pasen | Lectura de archivos del servidor / abuso de CPU y disco | F0-02 |
| S4 | `QRService` guarda un PNG nuevo en `storage/app/public/qr` por cada llamada y nunca los borra | Disco lleno; cualquiera puede llenarlo (S3) | F0-02 |
| S5 | `docker/entrypoint.sh` imprime `DATABASE_URL` (con contraseña) en los logs | Credencial expuesta en los logs de Render | F0-03 |
| S6 | `login` y `register` exentos de CSRF (`bootstrap/app.php`) | Login CSRF; innecesario porque Inertia/axios envían `X-XSRF-TOKEN` | F0-04 |
| S7 | Sin rate limit en login/registro | Fuerza bruta | F1-03 |

### 3.2 Bugs y deuda
| # | Problema | Impacto | Tarea |
|---|----------|---------|-------|
| D1 | `README.md` es el de Laravel por defecto | Nadie sabe qué es el proyecto ni cómo levantarlo | F0-06 |
| D2 | `.env.example` usa SQLite, `APP_NAME=Laravel`, `APP_LOCALE=en`; las migraciones exigen PostgreSQL | La instalación local falla | F0-05 |
| D3 | Guardar una página la vuelve a activar: `SavePageAction` crea la entidad sin `status` (default `true`) | Una página desactivada se reactiva al editarla | F0-04 |
| D4 | `Editor.vue` → `loadPage()` visita `/editor`, ruta inexistente (la real es `/canvas`) | Cambiar de página desde el editor da 404 | F0-04 |
| D5 | `AuthServiceProvider` hace `bind(RegisterUserAction::class)` sin `use` (resuelve a un nombre de clase inexistente) | Ruido; funciona por autowiring | F0-04 |
| D6 | Controladores con lógica, `try/catch` genérico que devuelve `$e->getMessage()` al cliente, errores sin `code` estable | Fugas de información; el front no puede decidir por código | F1-01, F1-02 |
| D7 | Sin `FormRequest` ni `Resource`: el controlador lee `$request->input()` sin validar el documento de página | Se puede guardar cualquier JSON | F1-02, F1-06 |
| D8 | Un solo endpoint `POST /pages` para crear y actualizar; no existe **borrar página** | API ambigua; el usuario no puede borrar | F1-04 |
| D9 | `TemplateRegistry` (capa Domain) usa `Log::` y `app()`; `RegisterUserAction` usa `User::create` | El dominio depende de Laravel | F1-03, F1-05 |
| D10 | Inconsistencias de carpetas: `Auth/Application/DTO` y `DTOs`; `Auth/Infrastructure/Repositories` y `Persistence/Repositories`; `Components/layout` y `Components/Layouts` | Confunde a cualquier IA/dev | F0-11 |
| D11 | Imágenes subidas se guardan como **data URL dentro del JSON** (`FileReader.readAsDataURL`) | BD pesada; guardados lentos; sin cuotas | F2 |
| D12 | QR generados con `quickchart.io` (servicio externo) en editor y plantillas; URL de la página "horneada" dentro del JSON | Si el servicio cae o cambia, los QR se rompen; filtra URLs a un tercero; cambiar de dominio exige `pages:fix-domain` | F3-14, F4-05, F4-06 |
| D13 | Plantillas en código: crear una requiere deploy; sin categorías ni premium; dependen de la "tarjeta 1 oculta con QR" | Bloquea el admin de plantillas | F4-08, F3-11 |
| D14 | Sin roles, planes ni límites (spatie/permission instalado pero **sin migración ni uso**) | Bloquea monetización | F5, F6 |
| D15 | `status` booleano; no distingue borrador / publicado / archivado | Flujo de publicación pobre | F4-04 |
| D16 | `Editor.vue` de 22 KB; `alert()`, `console.log` de depuración y `Log::info` verbosos por todo el código | Difícil de mantener | F0-11, F3-02 |
| D17 | Sin undo/redo, duplicar, bloquear, rotación, opacidad, alinear, capas, autoguardado | UX del editor limitada | F3 |
| D18 | Tarjetas por defecto 800×600 (horizontales) | En el celular quedan diminutas | F3-10 |
| D19 | `Types/canvas.ts` desactualizado; sin TypeScript ni Pinia configurados | Tipos falsos | F0-09, F1-06 |
| D20 | Sin tests reales, sin CI, sin análisis estático | Regresiones silenciosas | F0-07…F0-10 |
| D21 | `welcome.blade.php` (72 KB) y `config/editor.php` (vacío) sin uso | Ruido | F0-11 |
| D22 | `DEPLOY.md` recomienda `php artisan serve` en producción y disco efímero en Render (los PNG de QR se pierden en cada deploy) | Rendimiento y archivos perdidos | F2-01, [12](12-despliegue.md) |

## 4. Rutas públicas que NO se pueden romper

- `GET /page?uuid=<uuid>` — URL codificada en QR ya impresos.
- `GET /page?uuid=<uuid>&card=N` y `&autoprint=1` — impresión de tarjeta (`N` = índice en el arreglo completo de tarjetas).
- `GET /qr/love` — página demo (puede estar compartida).

## 5. Diferencias con la versión Node (`../QRCanvasPlatformLc`)

| Tema | Laravel (este repo) | Node |
|------|---------------------|------|
| Esquema de BD | `users`, `pages` (mismas columnas) | Igual; Node hizo `created_at/updated_at` NOT NULL |
| Sesión | Sesión Laravel + CSRF | JWT en cookie `httpOnly` |
| Backend | Módulos DDD en `src/` (parcial) | Arquitectura limpia en `server/modules` (auth, pages, templates) |
| Editor | Layout antiguo (barra de colores + biblioteca a la derecha) | Nuevo layout F3-03a hecho (2026-12-09), portable a este repo en F3-03 |
| Tests / CI | No hay | Vitest + CI de GitHub Actions |
| Docs | Este `docs/` (nuevo) | `docs/` completo, origen de este |

Las dos versiones comparten el formato de `pages.canvases`, así que una página creada en una se ve en la otra si apuntan a la
misma BD.

**Decisiones del 2026-12-26**: la versión Node queda **archivada** (P14); su BD (Supabase) es la de producción y Laravel la
adopta en F0-13 ([ADR-0012](adr/0012-bd-produccion-de-la-version-node.md)); el hosting pasa a **alwaysdata** y Render se
retira en F0-14 ([ADR-0011](adr/0011-hosting-alwaysdata.md)).
