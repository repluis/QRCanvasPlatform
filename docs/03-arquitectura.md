# 03 — Arquitectura

> Amplía la regla original de [`ARCHITECTURE.md`](../ARCHITECTURE.md). Si algo se contradice, manda este documento.

## 1. Vista general

```
                    ┌──────────────────────── Hosting PHP (alwaysdata recomendado, ADR-0011) ────────────────────────┐
  Navegador         │                                                                                                 │
 ┌──────────────┐   │  public/index.php ──► Laravel 13                                                                │
 │ Vue 3 +      │HTML│    ├── middleware web (sesión, CSRF, HandleInertiaRequests)                                    │
 │ Inertia      │◄──┤    ├── Pantallas: Inertia::render('Feature/Views/X', props)   ← GET                            │
 │ - Dashboard  │JSON│    ├── /api/*  : endpoints JSON (mismo grupo web: sesión + CSRF) ← editor, autosave, uploads   │
 │ - Editor     │◄──►│    ├── Públicas: /page?uuid · /p/{slug} · /q/{code} (302)                                      │
 │ - Pública    │   │    └── src/<Modulo>/Infrastructure/Controllers ─► Application/Actions ─► Domain                │
 └──────────────┘   │                                                                                                 │
   cookie de sesión │  Cola (Service: php artisan queue:work)   Tareas (cron: php artisan schedule:run)               │
   + XSRF-TOKEN     │  Disco persistente: storage/app/{public,private} (medialibrary, QR)                             │
                    └──────────────────────────────────────┬──────────────────────────────────────────────────────────┘
                                                           │ PDO pgsql
                                                           ▼
                                                 ┌──────────────────┐
                                                 │ PostgreSQL 16    │  users, pages, media, roles, plans, …
                                                 └──────────────────┘
        Servicios externos (detrás de contratos): SMTP (alwaysdata) · pasarela de pagos (futuro) · Sentry (F9)
```

- **Un solo repositorio, un solo deploy, un solo proceso web.** Laravel sirve el HTML inicial (Blade `app.blade.php`),
  los assets compilados por Vite (`public/build`) y los datos. No hay SPA separada ni API pública de terceros.
- **Inertia** reemplaza al router del cliente: cada pantalla es una ruta Laravel que devuelve un componente Vue con props.
  Para lo que no es navegación (guardar el documento del editor, autosave, subir archivos) se usan endpoints JSON bajo `/api/*`.
- **Base de datos**: PostgreSQL en todos los entornos ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md)).
- **Archivos**: disco persistente del servidor vía `spatie/laravel-medialibrary` ([ADR-0006](adr/0006-medios-con-medialibrary.md)).
  Las subidas pasan por Laravel (no hay límite de 4.5 MB como en Vercel); el límite lo ponen `upload_max_filesize` y el plan.
- **Trabajo en segundo plano**: cola `database` con un worker permanente; tareas programadas con `routes/console.php`.

## 2. Estructura de carpetas objetivo

```
/
├── AGENTS.md / CLAUDE.md / ARCHITECTURE.md
├── docs/                          # esta documentación
├── app/                           # solo lo que Laravel espera aquí: Models\User, Console\Commands, Providers\AppServiceProvider
├── bootstrap/
│   ├── app.php                    # rutas de módulos (then:), middleware, renderer de excepciones
│   └── providers.php              # ServiceProvider de cada módulo
├── config/                        # palette.php, media-library.php, permission.php (F5-01)…
├── database/
│   ├── migrations/                # TODAS las migraciones (no por módulo)
│   ├── seeders/                   # planes, categorías, plantillas, roles (idempotentes)
│   └── factories/
├── routes/
│   ├── web.php                    # casi vacío (F1-08)
│   └── console.php                # Schedule (tareas programadas) y comandos de closure
├── resources/
│   ├── views/app.blade.php        # raíz de Inertia (+ meta Open Graph de la página pública, F4-10)
│   ├── css/app.css
│   └── js/                        # frontend (ver §4 y 05)
├── src/                           # BACKEND por módulos (namespace Src\)
│   ├── Shared/                    # kernel transversal
│   ├── Auth/  Users/  Roles/
│   ├── Pages/                     # páginas + documento de página
│   ├── Templates/                 # 🆕 F1-05 (hoy dentro de Pages/Domain/Templates)
│   ├── QR/                        # generación de QR + QR dinámicos (/q/{code})
│   ├── Media/                     # medialibrary, biblioteca del usuario, cuotas
│   ├── Analytics/                 # scan_events, agregados
│   ├── Billing/                   # 🆕 planes, suscripciones, entitlements, pagos
│   ├── Rsvp/                      # 🆕
│   ├── Menus/                     # 🆕
│   ├── Admin/                     # 🆕 panel admin + audit_logs
│   ├── Settings/                  # app_settings (datos de cobro), preferencias
│   ├── Domains/                   # dominios personalizados (F9-07, vacío)
│   └── Campaigns/                 # sin definir (P16, vacío)
└── tests/                         # ver 14
```

## 3. Backend: arquitectura limpia por módulos

Cada módulo es una "rebanada vertical" con 3 capas (las carpetas de `ARCHITECTURE.md` más `Requests`, `Providers`, `Policies` y `Jobs`):

```
src/Pages/
├── Domain/                    # QUÉ es el negocio. PHP puro: sin Illuminate\*, facades, Eloquent ni App\Models.
│   ├── Entities/Page.php              # entidad con reglas (publish, archive, assertOwnedBy…)
│   ├── ValueObjects/PageStatus.php    # enum respaldado / value objects
│   ├── Repositories/PageRepositoryInterface.php   # PUERTO
│   ├── Contracts/                     # otros puertos (EntitlementChecker, Clock vienen de Shared/Billing)
│   ├── Document/                      # documento de página: PageDocument, validadores, migrador (ADR-0005)
│   ├── Exceptions/PageNotFound.php    # extienden Shared\Domain\Exceptions\DomainException
│   ├── Events/PagePublished.php
│   └── Policies/                      # reglas puras de autorización (sin Gate)
├── Application/               # QUÉ hace el sistema. Casos de uso que orquestan dominio + puertos.
│   ├── Actions/PublishPageAction.php  # una clase por caso de uso, método execute()
│   ├── DTO/PublishPageDTO.php         # entrada inmutable (readonly)
│   ├── Queries/                       # lecturas para pantallas (listados paginados)
│   └── Services/                      # lógica compartida entre Actions del módulo
└── Infrastructure/            # CÓMO. Laravel vive aquí.
    ├── Controllers/PageController.php # FormRequest → Action → Resource / Inertia::render
    ├── Requests/PublishPageRequest.php
    ├── Resources/PageResource.php     # entidad → JSON / props
    ├── Persistence/Models/PageModel.php           # Eloquent (toEntity/fromEntity)
    ├── Persistence/Repositories/PageRepository.php # implementa el puerto
    ├── Mappers/                       # si la conversión fila⇄entidad es grande
    ├── Policies/PagePolicy.php        # Policy de Laravel, registrada en el Gate
    ├── Jobs/                          # trabajos en cola del módulo
    ├── Routes/pages.php               # cargado desde bootstrap/app.php (then:)
    └── Providers/PagesServiceProvider.php   # bind de puertos, Gate::policy, singletons
```

**Regla de dependencias** (verificada por el test de arquitectura, F0-08/F1-09):

```
Infrastructure ──► Application ──► Domain
      │                               ▲
      └───────── implementa puertos ──┘
```

- `Domain` solo importa `Domain` del mismo módulo y `Src\Shared\Domain`. Excepción tolerada: ninguna.
- `Application` importa `Domain` (propio y contratos públicos de otros módulos). Nunca `Infrastructure`.
- `Infrastructure` puede importar todo lo anterior, Laravel, Eloquent y SDKs.
- **Inyección de dependencias** con el contenedor de Laravel: el `ServiceProvider` del módulo hace
  `bind(PageRepositoryInterface::class, PageRepository::class)`; las Actions reciben sus dependencias por constructor.
- **Módulos entre sí**: solo a través de contratos (`Billing\Domain\Contracts\EntitlementChecker`) o Actions públicas;
  **nunca** leyendo modelos/tablas de otro módulo. `App\Models\User` es el único modelo compartido (lo exige el auth de Laravel);
  el dominio lo ve como `int $userId`.
- **Autorización** en dos niveles: regla pura en la entidad (`$page->assertOwnedBy($userId)`) y `PagePolicy` para el
  `Gate`/`can()` de Laravel y las props de Inertia. Recurso ajeno → 404.

Receta completa con código en [04-backend-guia.md](04-backend-guia.md).

## 4. Frontend: Inertia + Vue por features

- Cada feature vive en `resources/js/Pages/<Feature>/` con `Views/`, `Components/`, `Composables/`, `Services/`, `Stores/`, `Types/`.
- Inertia resuelve `Inertia::render('Editor/Views/Editor')` → `resources/js/Pages/Editor/Views/Editor.vue`.
- Lo global: `resources/js/Components/ui` (sistema de diseño), `Components/layout`, `Layouts/`, `Composables/`, `Stores/`, `Services/`, `Utils/`, `Types/`, `Constants/`.
- Props compartidas (`auth.user`, `auth.roles`, `auth.permissions`, `entitlements`, `flash`) desde `HandleInertiaRequests`.
- El editor usa un **registro de elementos** extensible ([07 §5](07-editor-especificacion.md)).

Guía en [05-frontend-guia.md](05-frontend-guia.md).

## 5. El documento de página (corazón del sistema)

Una página es un **documento JSON versionado** (`PageDocument`) con ajustes globales y una lista de tarjetas, cada tarjeta
con elementos posicionados de forma absoluta. Lo usan:

- el **editor** (crear/editar) — tipos TS escritos a mano en `resources/js/Types/page-document.ts`,
- el **backend** (validar al guardar y migrar versiones) — `src/Pages/Domain/Document/`, **fuente de verdad**,
- la **página pública** (renderizar con los mismos `Render.vue` del editor),
- las **plantillas** (documentos con marcadores).

Front y back no comparten código (PHP vs TS); comparten **fixtures JSON** (`tests/Fixtures/page-documents/`) que ambas
suites validan ([ADR-0005](adr/0005-documento-de-pagina-versionado.md)). Especificación completa en [07](07-editor-especificacion.md).

## 6. Flujos clave

### 6.1 Guardar una página (autosave del editor)
```
Editor ─PUT /api/pages/{uuid} {title, document}  (cookie de sesión + X-XSRF-TOKEN)─► PageController@update
  → UpdatePageRequest                      (forma HTTP: title string ≤ 120, document array)
  → UpdatePageAction::execute(UpdatePageDTO)
      → repo->findByUuid → $page->assertOwnedBy($userId)        (ajena → PageNotFound 404)
      → PageDocument::fromArray($document)  (valida por tipo de elemento y migra a la versión actual)
      → entitlements->assertCanUse($userId, $document->featuresUsed())
      → repo->save($page)
  → PageResource → 200 { data }
```

### 6.2 Escanear un QR dinámico
```
Celular ─GET /q/abc123─► QrRedirectController → ResolveQrCodeAction
        → RecordScanJob::dispatch(...)->afterResponse()   (no bloquea)
        ◄── 302 Location: /p/mi-cumple
        ─GET /p/mi-cumple─► PublicPageController → Inertia::render('PublicPage/Views/Show', props)
                            (+ meta Open Graph en el Blade raíz)
```

### 6.3 Subir una imagen
```
Editor ─POST /api/media (multipart: file)─► MediaController@store
  → StoreMediaRequest (MIME en lista blanca, tamaño máx.)
  → UploadMediaAction (cuota del plan vía EntitlementChecker) → medialibrary addMedia()->toMediaCollection('library')
  → conversiones 'web' y 'thumb' en cola
  ◄── 201 { data: { uuid, url, thumbUrl, mime, size } }
```

### 6.4 Pantalla con Inertia
```
GET /dashboard ─► DashboardController → ListUserPagesAction → PageSummaryResource::collection
               ◄── Inertia::render('Dashboard/Views/Index', ['pages' => …])
```

## 7. Decisiones de arquitectura

Registradas como ADR en [`docs/adr/`](adr/README.md):

| ADR | Decisión |
|-----|----------|
| 0001 | Monolito Laravel + Inertia + Vue (volver desde la versión Node) |
| 0002 | PostgreSQL en todos los entornos |
| 0003 | Sesión de Laravel con cookie + CSRF (sin JWT) |
| 0004 | Arquitectura limpia por módulos en `src/` con el contenedor de Laravel |
| 0005 | Documento de página JSON versionado; validación autoritativa en PHP; fixtures compartidas |
| 0006 | Archivos con `spatie/laravel-medialibrary` en disco persistente |
| 0007 | Roles con `spatie/laravel-permission`; entitlements propios |
| 0008 | Pagos manuales detrás de un puerto `PaymentGateway` |
| 0009 | Tarjetas mobile-first por defecto |
| 0010 | QR dinámico `/q/{code}` y generación propia (sin quickchart.io) |
| 0011 | Hosting en alwaysdata |
| 0012 | BD de producción: la de la versión Node, adoptada por Laravel |
