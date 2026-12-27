# 14 — Testing y calidad

## 1. Pirámide

```
              ▲  E2E (Playwright)              ~10 flujos críticos, en local contra la app levantada
             ╱ ╲ Feature (HTTP de Laravel)       cada ruta: auth, validación, autorización, formato
            ╱   ╲ Componentes (Vue Test Utils)   componentes con lógica, paneles, stores
           ╱_____╲ Unitarios (PHPUnit / Vitest)   dominio, Actions, documento de página, utils
```

Objetivo de cobertura: `src/*/Domain` y `src/*/Application` **≥ 90 %**; `src/Pages/Domain/Document` **≥ 95 %**;
global ≥ 70 %. La cobertura no reemplaza pensar casos borde.

## 2. Herramientas

| Herramienta | Uso |
|-------------|-----|
| **PHPUnit 12** + **Mockery** | Runner del backend (ya instalados) |
| HTTP testing de Laravel (`$this->get/postJson`, `actingAs`) | Tests Feature sin levantar servidor |
| `RefreshDatabase` sobre **PostgreSQL `qrcanvas_test`** | Tests con BD ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md): las migraciones no corren en SQLite) |
| `Storage::fake`, `Queue::fake`, `Mail::fake`, `Http::fake`, `Event::fake` | Nunca servicios reales |
| **Vitest** + `@vitest/coverage-v8` | Runner del frontend |
| **@vue/test-utils** + **happy-dom** + **@pinia/testing** | Montar componentes y stores |
| **Playwright** | E2E en navegador (Chrome + WebKit móvil), en la carpeta externa (§7) |
| **Larastan** / **Pint** / **ESLint** / **vue-tsc** | Calidad estática |

> **Decisión**: `ARCHITECTURE.md` menciona **Pest**, pero se usa **PHPUnit** (ya instalado y es el patrón de
> `habitanto-laravel/tests`, el proyecto de referencia del equipo). No mezclar los dos.

## 3. Organización y configuración

> **Patrón replicado de `habitanto-laravel/tests`**: carpeta `tests/` central, separada por **tipo** y luego por
> **módulo** (mismo nombre que en `src/`), con `Support/` (fakes y helpers) y `Fixtures/` (datos de archivo).
> Los tests de front viven en `tests/Js/<Feature>` y `tests/Frontend`. El E2E vive **fuera del repo** (§7).

```
tests/
├── TestCase.php                       # base: guarda de BD desechable, helpers
├── Unit/<Modulo>/                     # sin BD ni red. Mismo árbol que src/<Modulo>/
│   ├── Domain/PageTest.php                        # entidades, value objects, reglas, migrador del documento
│   └── Application/PublishPageActionTest.php      # Actions con repos en memoria o Mockery
├── Feature/<Modulo>/                  # HTTP de punta a punta + BD de test
│   └── PageControllerTest.php                     # status, formato {data}/{error,code}, auth, dueño, plan
├── Integration/<Modulo>/              # cosas propias de Postgres/Eloquent/librerías
│   ├── PageRepositoryTest.php                     # contrato del repositorio (jsonb, índices)
│   └── QRServiceTest.php                          # salida de endroid (PNG/SVG válidos)
├── Architecture/
│   └── LayerDependenciesTest.php      # Domain no importa Illuminate\*, App\Models\*, facades; Application no importa Infrastructure
├── Support/                           # NO son tests
│   ├── Fakes/InMemoryPageRepository.php
│   ├── Fakes/FakeClock.php
│   ├── Contracts/PageRepositoryContract.php       # trait con la suite de contrato (Unit + Integration)
│   └── Concerns/{ActsAsUser.php, CreatesPages.php}
├── Fixtures/
│   └── page-documents/{v0,v1}/*.json  # compartidas con Vitest
├── Js/<Feature>/                      # una carpeta por pantalla/feature (= tests/Js/<Modulo> de habitanto)
│   ├── editorHarness.ts               # harness (NO es test): monta la vista con props de Inertia y HTTP falso
│   ├── editorStore.test.ts            # store/comandos
│   ├── EditorView.test.ts             # pantalla montada: lo que ve y hace el usuario
│   └── editorSource.test.ts           # chequeos estáticos del código ("no usa alert()", "no usa quickchart")
├── Js/Support/
│   ├── harness.ts                     # mount(), click(), type(), byRole(), textOf(), flush()
│   └── fakes.ts                       # FakeHttp (mock de axios), FakeClock, memoryStorage, fakeInertiaPage
└── Frontend/                          # utilidades puras y componentes de Components/ui (= tests/Frontend de habitanto)
    ├── color.test.ts
    └── BaseButton.test.ts
```

Las factories de Eloquent siguen en `database/factories/` (convención de Laravel).

### 3.1 `phpunit.xml` (entorno de test)

| Variable | Valor en test | Por qué |
|----------|---------------|---------|
| `APP_ENV` | `testing` | |
| `DB_CONNECTION` / `DB_DATABASE` | `pgsql` / `qrcanvas_test` | Misma BD que producción; ver guarda abajo |
| `BCRYPT_ROUNDS` | `4` | Hash rápido |
| `QUEUE_CONNECTION` | `sync` | Jobs inmediatos (o `Queue::fake`) |
| `MAIL_MAILER` | `array` | Nunca correos reales |
| `CACHE_STORE` / `SESSION_DRIVER` | `array` / `array` | Aislamiento |
| `FILESYSTEM_DISK` / `MEDIA_DISK` | `local` + `Storage::fake()` en cada test | Nunca escribir en `storage/` real |
| `PAYMENT_PROVIDER` | `manual` | Único modo activo |

Hoy `phpunit.xml` usa SQLite en memoria → se cambia en **F0-08**.

### 3.2 Reglas
- **Guarda de BD desechable** (`TestCase::blockDestructiveSqlOutsideDisposableDatabase`): aborta si el nombre de la BD no
  termina en `_test`/`-test` o si el host no es local. Nunca se corre contra producción ni staging.
- **Aislamiento**: `RefreshDatabase` (transacción revertida por test).
- **Docblock de regresión** al inicio de cada archivo Feature/Integration que cubra un bug o tarea:
  ```php
  /**
   * Regresión F0-01 — autorización de páginas
   * AUTHZ-1  abrir el editor con página ajena      → 404
   * AUTHZ-2  guardar con id de página ajena         → 404, la página no cambia
   * AUTHZ-3  guardar página propia                  → 200, user_id se conserva
   */
  ```
  y cada test empieza con su ID: `#[Test] public function authz_2_rechaza_guardar_una_pagina_ajena(): void` con `#[TestDox('AUTHZ-2 …')]`.
- **Front: ninguna petición llega a un servidor.** Cada harness responde las llamadas con `FakeHttp` (mock de axios) y los
  tests verifican **qué se envió** (método, URL, cuerpo) además de lo que se ve. El harness reutiliza `tests/Js/Support` sin modificarlo.
- **Repos en memoria** (`InMemoryPageRepository`) cumplen la misma interface que el Eloquent; ambos pasan la misma suite de
  contrato (`PageRepositoryContract`), una vez en Unit y otra en Integration.
- **Deterministas**: `FakeClock`, `Str::createUuidsUsing()`, `Carbon::setTestNow()`, sin `sleep`.
- Un archivo por clase/pantalla/Action. Nombres que describen comportamiento, **en español**.
- Las fixtures de `tests/Fixtures/page-documents` las leen PHPUnit **y** Vitest: así el validador PHP y los tipos/render
  del front se prueban contra los mismos documentos ([ADR-0005](adr/0005-documento-de-pagina-versionado.md)).

### 3.3 Scripts
```
composer test                          # PHPUnit completo
composer test -- --filter=PageController
php artisan test --parallel            # opcional, requiere paratest
npm run test:js                        # Vitest (tests/Js + tests/Frontend)
npm run test:js:coverage               # cobertura del front
npx vitest tests/Js/Editor             # una feature
```

## 4. Catálogo de tests por fase

> Al terminar cada tarea, sus tests listados aquí deben existir y pasar. Marca `[x]`.

### F0 — Saneamiento y seguridad
**Back**
- [ ] AUTHZ (S1/S2, F0-01): editor con página ajena → 404; `POST /pages` con `id` ajeno → 404 y la página no cambia; propia → 200 y `user_id` intacto.
- [ ] QR (S3/S4, F0-02): `/qr/generate` sin sesión → redirect/401; `logo_path` ignorado; parámetros inválidos → 422; no crea archivos nuevos en `storage/app/public/qr` por llamada; throttle → 429.
- [ ] D3 (F0-04): guardar una página desactivada la mantiene desactivada.
- [ ] CSRF (F0-04): login y registro sin token → 419; con token → OK.
- [ ] `ExampleTest`: `GET /` sin sesión → redirect a `/login`; con sesión → 200.
- [ ] `GET /up` → 200.
- [ ] Guarda de BD: `TestCase` aborta con una BD sin sufijo `_test`.
**Front**
- [ ] D4 (F0-04): `loadPage()` del editor navega a `/canvas?uuid=…`.
- [ ] Smoke: `Home.vue` monta con props de Inertia falsas.

### F1 — Arquitectura limpia
**Back — unitarios**
- [ ] Renderer de excepciones: excepción de dominio → su status/`code`; `ValidationException` → 422 con `errors`; error inesperado → 500 `INTERNAL_ERROR` sin traza ni mensaje interno.
- [ ] `RegisterUserAction`: crea usuario con hash; email duplicado → `EMAIL_TAKEN`; normaliza email.
- [ ] `LoginUserAction`: credenciales malas o email inexistente → `INVALID_CREDENTIALS` (mismo mensaje).
- [ ] `CreatePageAction`, `UpdatePageAction`, `DeletePageAction`, `TogglePageStatusAction`: solo dueño; ajena → `PAGE_NOT_FOUND`.
- [ ] `GetPublicPageAction`: página desactivada → 404; uuid mal formado → 404 (no 500).
- [ ] `CreatePageFromTemplateAction`: plantilla inexistente → 404; un solo INSERT; QR con la URL de la página nueva.
**Back — Feature**
- [ ] Auth: registro, login (sesión regenerada), logout; rate limit de login → 429.
- [ ] Pages: CRUD completo con sesión; sin sesión → 401/redirect; otro usuario → 404.
- [ ] Compatibilidad: `POST /pages`, `GET /page?uuid=` responden igual que antes de F1 (snapshot del JSON/props).
- [ ] Cada `FormRequest` rechaza su entrada inválida con 422 y mensajes en español.
**Documento de página**
- [ ] Cada validador de elemento acepta su ejemplo válido y rechaza: tipo desconocido, números fuera de rango, URL `javascript:`.
- [ ] Migrador v0→v1 con fixtures reales: página sin `canvases` (solo `elements`/`background`), multi-tarjeta, `navigation.targetCard` por índice → `cardId`, tarjeta 1 oculta con QR → `role: 'qr-card'`.
- [ ] `migrate()` es idempotente.
- [ ] Las 5 plantillas actuales pasan la validación v1.
- [ ] `LayerDependenciesTest` en verde (F1-09).

### F2 — Medios
**Back**
- [ ] `POST /api/media`: MIME no permitido (incluido SVG) → 415; tamaño > máximo → `FILE_TOO_LARGE`; OK → 201 con URL; conversiones encoladas (`Queue::fake`).
- [ ] `DELETE /api/media/{uuid}`: solo dueño; borra archivo (`Storage::fake`) y fila.
- [ ] `media:migrate-data-urls --dry-run` no escribe; sin `--dry-run` reemplaza data URLs y es idempotente.
**Front**
- [ ] Subida: progreso, error de red → estado `error` y reintento.
- [ ] Redimensionado: entrada 4000 px → salida ≤ 2000 px WebP.
- [ ] Render de imagen soporta URL y data URL legada.

### F3 — Editor
**Front — store del editor (lo más importante)**
- [ ] Cada comando (`addElement`, `updateElement`, `moveElements`, `deleteElements`, `reorder`, `addCard`, `duplicateCard`, `removeCard`, `updateSettings`) aplica el cambio **y** su undo lo revierte exactamente (N comandos aleatorios + N undo → documento original).
- [ ] Redo tras undo; nuevo comando tras undo vacía `future`; historial limitado a 100.
- [ ] Arrastre: muchos `pointermove` → **un** comando al soltar.
- [ ] Autosave: tras 3 s sin cambios; no dispara sin cambios; `offline` si falla la red; reintenta.
- [ ] Elemento `locked` no se mueve ni se borra; duplicar asigna IDs nuevos.
- [ ] Borrar tarjeta referenciada por un botón → advertencia.
**Front — registro de elementos**
- [ ] Todo tipo del validador PHP tiene definición en el registro front (test que compara la lista con las fixtures).
- [ ] Cada `definition.create()` produce un elemento válido según las fixtures v1.
- [ ] Cada `Render.vue` monta en modo `edit` y `public` sin errores.
- [ ] `editorSource.test.ts`: sin `alert(`, `console.log`, `quickchart`, `v-html`.
**Front — componentes**
- [ ] Inspector, ColorPicker, Slider, NumberInput, atajos, `CardStrip` (reordenar emite comando).

### F4 — Elementos, publicación, QR, plantillas
**Back**
- [ ] Transiciones `DRAFT`/`PUBLISHED`/`ARCHIVED` válidas e inválidas.
- [ ] Regresión QR impresos: `/page?uuid=` sigue funcionando para páginas publicadas.
- [ ] Slug: formato, reservados (`admin`, `api`, `q`, `p`, `page`, `canvas`, `login`), duplicado → `SLUG_TAKEN`.
- [ ] `/q/{code}`: activo → 302 + `RecordScanJob` encolado; inactivo/inexistente → 404 amigable.
- [ ] Descarga de QR PNG/SVG: contenido válido; con logo fuerza nivel H.
- [ ] Página con contraseña / expirada (410).
- [ ] Meta OG en el HTML de `/p/{slug}` (título, descripción, imagen) sin JS.
- [ ] Seeder de plantillas idempotente; premium en Free → `FEATURE_NOT_IN_PLAN`; reemplazo de marcadores.
- [ ] Versiones: publicar crea snapshot; restaurar recupera.
**Front**
- [ ] `button`: href correcto por acción (`wa.me`, `tel:`, `mailto:`, Maps, `.ics`).
- [ ] `video`/`audio`: extracción de IDs; URL inválida → error en el panel.
- [ ] `countdown` con `FakeClock`; música no reproduce sin interacción; asistente valida campos requeridos.

### F5 — Roles
- [ ] Tabla rol × permiso completa (test tabular); `Gate::before` para SUPER_ADMIN.
- [ ] `/admin/*`: USER → 403, ADMIN → 200; cambio de rol solo SUPER_ADMIN.
- [ ] Usuario suspendido → sesión bloqueada; sus páginas públicas → 404.
- [ ] Reset de contraseña (token expira, un solo uso; no revela si el email existe); verificación de email.
- [ ] Toda acción admin escribe `audit_logs`.
- [ ] Front: menú admin visible solo con rol.

### F6 — Planes y pagos
- [ ] `EntitlementService`: sin suscripción → FREE; ACTIVE → su plan; Pase de diseño solo afecta su página.
- [ ] Cada Action de la tabla de [09 §4](09-roles-suscripciones.md) rechaza al superar el límite (tabular).
- [ ] `RequestManualPaymentAction`: PENDING con 100 centavos USD y `reference_code` único; si ya hay una PENDING la devuelve; diseño ajeno → 404.
- [ ] `AttachPaymentProofAction`: solo dueño; imagen/PDF ≤ 5 MB; disco privado; no PENDING → 409.
- [ ] `ApprovePaymentAction` idempotente, crea `subscriptions` DESIGN_PASS `provider=MANUAL`; USER → 403; `audit_logs`.
- [ ] `RejectPaymentAction` exige motivo; `RegisterCashPaymentAction` crea y aprueba.
- [ ] Crear una solicitud **nunca** activa beneficios; el comprobante solo lo ven dueño y ADMIN.
- [ ] Front: flujo de pago, bandeja admin, candados, modal de mejora ante `PLAN_LIMIT_REACHED`.

### F7 — RSVP y analíticas
- [ ] RSVP: validación, honeypot → 204 sin guardar, throttle, formulario cerrado → 403.
- [ ] CSV: escapado correcto (comas, comillas, fórmulas `=` → prefijo `'`).
- [ ] Analíticas: agregación por día en la zona horaria del usuario; no se guarda IP.

### F8 — Restaurantes
- [ ] CRUD de menú solo dueño; ítem no disponible no se muestra; centavos → formato de moneda.
- [ ] Front: `menu-list` y `hours` ("Abierto ahora" con `FakeClock`).

### E2E (Playwright, carpeta externa)
- [ ] Registro → crear desde plantilla → editar texto → publicar → abrir la página pública en viewport de iPhone.
- [ ] Editor: subir imagen, mover, deshacer, autosave, recargar y ver el cambio.
- [ ] Compartir: descargar QR PNG; `/q/{code}` redirige.
- [ ] Página antigua por `/page?uuid=` se ve; `?card=N&autoprint=1` abre una sola tarjeta.
- [ ] RSVP desde la página pública aparece en el dashboard.
- [ ] Usuario Free intenta función premium → modal de mejora.
- [ ] Admin desactiva una página → la pública muestra 404.

## 5. CI (GitHub Actions) — `.github/workflows/ci.yml`

```
on: [pull_request, push a main]
jobs:
  php:  services: postgres:16 (BD qrcanvas_test)
        setup-php 8.3 (pdo_pgsql, gd, intl, zip, bcmath, exif) → composer install
        → vendor/bin/pint --test → vendor/bin/phpstan analyse → php artisan test
  js:   node 22 → npm ci → npm run lint → npm run typecheck → npm run test:js → npm run build
```
Branch protection en `main`: requiere `php` y `js` en verde. El E2E **no** corre en CI: se corre en local (§7).

## 6. Calidad continua
- Pint + Larastan (nivel 5, subir con el tiempo); ESLint + Prettier + `vue-tsc`.
- Test de arquitectura de capas (F1-09).
- Dependabot semanal para Composer y npm.
- Lighthouse de la página pública en PRs que la toquen (Performance ≥ 90 móvil, Accesibilidad ≥ 95).

## 7. E2E fuera del repositorio

Las pruebas E2E viven en **`../QRCanvasPlatform-pruebas-e2e/`** (carpeta hermana, **no versionada**), con el patrón de
`pruebas-e2e` de Habitanto: `INICIO-AQUI.md`, `MAPA.md` + `mapa.json` (pantallas → archivos fuente → flujos),
`flujos/NN-nombre.mjs`, `lib/` (sesión reutilizable, guarda de solo-local, consultas a la BD local), `correr.mjs`
(`NN`, `afectados`, `fallidos`, `todos`, `movil`), `cambios.mjs`, `nuevo.mjs`, `capturas/` y `docs/RESULTADOS.md`.
Cada flujo valida **pantalla y BD**. Se crea en F0-12.

Regla: cuando una tarea cambia una pantalla con flujo E2E, correr `node correr.mjs afectados` en esa carpeta antes de
cerrar la tarea y anotar el resultado en la bitácora.
