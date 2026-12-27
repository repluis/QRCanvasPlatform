# 04 — Guía backend (arquitectura limpia por módulos en `src/`)

> Lee primero [03 §3](03-arquitectura.md#3-backend-arquitectura-limpia-por-módulos). Este documento es la **receta**:
> cualquier funcionalidad nueva del backend se hace siguiendo estos pasos y estos ejemplos.

## 1. Kernel compartido (`src/Shared/`)

| Archivo | Responsabilidad | Estado |
|---------|-----------------|--------|
| `Domain/Entity.php`, `Domain/ValueObject.php`, `Domain/RepositoryInterface.php` | Bases del dominio | ✅ |
| `Domain/Concerns/HasUuid.php` | Trait Eloquent que asigna `uuid` al crear (⚠ vive en Domain pero es de Eloquent → mover a `Infrastructure/Persistence/Concerns` en F1-09) | ✅ |
| `Domain/Exceptions/DomainException.php` | `abstract class DomainException extends \RuntimeException { errorCode(): string; httpStatus(): int; details(): array }` | 🆕 F1-01 |
| `Domain/Exceptions/{NotFound,Forbidden,Conflict,PlanLimitReached,FeatureNotInPlan}Exception.php` | Subclases comunes (404, 403, 409, 402, 403) | 🆕 F1-01 |
| `Domain/Contracts/Clock.php` | `interface Clock { public function now(): \DateTimeImmutable; }` | 🆕 F1-01 |
| `Infrastructure/Clock/SystemClock.php` | Implementación real (tests usan `tests/Support/Fakes/FakeClock`) | 🆕 F1-01 |
| `Infrastructure/Controllers/BaseController.php` | Base de controladores | ✅ |
| `Infrastructure/Middleware/HandleInertiaRequests.php` | Props compartidas (`auth.user`, roles, permisos, entitlements, flash) | ✅ (amplía F5/F6) |
| `Infrastructure/Middleware/AssignRequestId.php` | `X-Request-Id` + contexto de log | 🆕 F1-07 |
| `Infrastructure/Http/ErrorResponse.php` | Formato `{ error, code, errors?, details? }` usado por el renderer | 🆕 F1-01 |

### Renderer de excepciones (`bootstrap/app.php`)

```php
->withExceptions(function (Exceptions $exceptions): void {
    $wantsJson = fn (Request $r) => $r->is('api/*') || $r->expectsJson();

    $exceptions->render(function (DomainException $e, Request $request) use ($wantsJson) {
        if (! $wantsJson($request)) {
            return null; // Inertia: Laravel muestra su página de error / back()->withErrors
        }
        return response()->json(array_filter([
            'error'   => $e->getMessage(),
            'code'    => $e->errorCode(),
            'details' => $e->details() ?: null,
        ]), $e->httpStatus());
    });

    $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
        if (! $wantsJson($request)) return null;
        return response()->json([
            'error'  => 'The given data was invalid.',
            'code'   => 'VALIDATION_ERROR',
            'errors' => $e->errors(),
        ], 422);
    });
    // Cualquier otra excepción en api/* → 500 { error: 'Internal error', code: 'INTERNAL_ERROR' } (sin traza).
})
```

Catálogo de códigos en [10-rutas-api.md](10-rutas-api.md).

## 2. Receta: agregar una funcionalidad

Ejemplo real: **"Publicar una página"** (`POST /api/pages/{uuid}/publish`, tarea F4-04).

### Paso 1 — Dominio: entidad (`src/Pages/Domain/Entities/Page.php`)
Reglas de negocio en la entidad. PHP puro.

```php
namespace Src\Pages\Domain\Entities;

use Src\Pages\Domain\Exceptions\PageArchivedException;
use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Pages\Domain\ValueObjects\PageStatus;
use Src\Shared\Domain\Entity;

final class Page extends Entity
{
    public function __construct(
        ?int $id,
        private readonly string $uuid,
        private readonly int $userId,
        private string $title,
        private PageStatus $status,
        private ?\DateTimeImmutable $publishedAt = null,
        // document, slug, timestamps…
    ) {
        parent::__construct($id);
    }

    public function assertOwnedBy(int $userId): void
    {
        if ($this->userId !== $userId) {
            throw new PageNotFoundException(); // 404, no 403: no revelar que existe
        }
    }

    public function publish(\DateTimeImmutable $now): void
    {
        if ($this->status === PageStatus::Archived) {
            throw new PageArchivedException();
        }
        $this->status = PageStatus::Published;
        $this->publishedAt ??= $now;
    }

    public function uuid(): string { return $this->uuid; }
    public function status(): PageStatus { return $this->status; }
    public function publishedAt(): ?\DateTimeImmutable { return $this->publishedAt; }
}
```

```php
namespace Src\Pages\Domain\ValueObjects;

enum PageStatus: string
{
    case Draft = 'DRAFT';
    case Published = 'PUBLISHED';
    case Archived = 'ARCHIVED';
}
```

```php
namespace Src\Pages\Domain\Exceptions;

use Src\Shared\Domain\Exceptions\ConflictException;

final class PageArchivedException extends ConflictException
{
    public function __construct() { parent::__construct('Archived pages cannot be published'); }
    public function errorCode(): string { return 'PAGE_ARCHIVED'; }
}
```

### Paso 2 — Puerto (`src/Pages/Domain/Repositories/PageRepositoryInterface.php`)
```php
interface PageRepositoryInterface
{
    public function findByUuid(string $uuid): ?Page;
    public function findBySlug(string $slug): ?Page;
    public function countPublishedByUser(int $userId): int;
    public function save(Page $page): Page;
    public function delete(Page $page): void;
}
```

### Paso 3 — DTO y Action (`src/Pages/Application/`)
Una clase por caso de uso, método `execute()`, dependencias por constructor (las resuelve el contenedor).

```php
namespace Src\Pages\Application\DTO;

final readonly class PublishPageDTO
{
    public function __construct(public int $userId, public string $pageUuid) {}
}
```

```php
namespace Src\Pages\Application\Actions;

final class PublishPageAction
{
    public function __construct(
        private readonly PageRepositoryInterface $pages,
        private readonly EntitlementChecker $entitlements, // contrato de Billing (F6-02)
        private readonly Clock $clock,
    ) {}

    public function execute(PublishPageDTO $dto): Page
    {
        $page = $this->pages->findByUuid($dto->pageUuid) ?? throw new PageNotFoundException();
        $page->assertOwnedBy($dto->userId);
        $this->entitlements->assertLimit(
            $dto->userId, 'publishedPages', $this->pages->countPublishedByUser($dto->userId) + 1,
        );
        $page->publish($this->clock->now());

        return $this->pages->save($page);
    }
}
```

### Paso 4 — Infraestructura: Eloquent (`src/Pages/Infrastructure/Persistence/`)
```php
final class PageRepository implements PageRepositoryInterface
{
    public function findByUuid(string $uuid): ?Page
    {
        return PageModel::query()->where('uuid', $uuid)->first()?->toEntity();
    }

    public function save(Page $page): Page
    {
        $model = PageModel::fromEntity($page); // busca por id o crea
        $model->save();

        return $model->toEntity();
    }
    // …
}
```
`PageModel` tiene `$casts` (`document` → `array`, `status` → `PageStatus::class`, `published_at` → `immutable_datetime`)
y los métodos `toEntity()` / `fromEntity()` (o un `PageMapper` si la conversión crece).

### Paso 5 — HTTP (`src/Pages/Infrastructure/`)
El `FormRequest` valida la **forma**; el controlador **solo** llama a la Action y presenta.

```php
final class PublishPageRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array { return []; } // el uuid viene de la ruta
}
```

```php
final class PageController extends BaseController
{
    public function publish(PublishPageRequest $request, string $uuid, PublishPageAction $action): PageResource
    {
        $page = $action->execute(new PublishPageDTO($request->user()->id, $uuid));

        return new PageResource($page);   // → 200 { "data": { … } }
    }
}
```

```php
final class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Page $page */
        $page = $this->resource;
        return [
            'uuid'        => $page->uuid(),
            'title'       => $page->title(),
            'status'      => $page->status()->value,
            'publishedAt' => $page->publishedAt()?->format(DATE_ATOM),
        ];
    }
}
```

### Paso 6 — Ruta (`src/Pages/Infrastructure/Routes/pages.php`)
```php
Route::middleware(['web', 'auth'])->prefix('api/pages')->group(function () {
    Route::post('/{uuid}/publish', [PageController::class, 'publish'])->whereUuid('uuid')->name('api.pages.publish');
});
```
El archivo ya se carga desde `bootstrap/app.php` (`then:`). Un módulo nuevo agrega su `require` ahí.

### Paso 7 — Composición (`src/Pages/Infrastructure/Providers/PagesServiceProvider.php`)
```php
public function register(): void
{
    $this->app->bind(PageRepositoryInterface::class, PageRepository::class);
}

public function boot(): void
{
    Gate::policy(PageModel::class, PagePolicy::class);
}
```
Un módulo nuevo registra su provider en `bootstrap/providers.php`. `Clock` se enlaza una vez en el provider de `Shared`.

### Paso 8 — Tests
- **Unitario** de la Action con `InMemoryPageRepository`, `FakeClock` y un `FakeEntitlementChecker` →
  `tests/Unit/Pages/Application/PublishPageActionTest.php`.
- **Unitario** de la entidad → `tests/Unit/Pages/Domain/PageTest.php`.
- **Feature** HTTP con BD de test y docblock de IDs de regresión → `tests/Feature/Pages/PublishPageTest.php`.
- Ver [14-testing-calidad.md](14-testing-calidad.md).

### Paso 9 — Documentar
Endpoint en [10-rutas-api.md](10-rutas-api.md); si cambió el esquema → [06](06-modelo-datos.md) y [19](19-migraciones.md);
entrada en la bitácora; tarea marcada en el roadmap.

## 3. Reglas del backend

1. **Validación en dos niveles**: forma HTTP en `FormRequest`; invariantes de negocio en `Domain` (entidad, value objects, `PageDocument`).
2. **Autorización**: la autenticación la hace el middleware `auth`; la autorización sobre recursos la hace **la Action**
   (`$page->assertOwnedBy`) y, para la UI y el `Gate`, la `Policy`. Recurso ajeno → **404**.
3. **Límites de plan** siempre en la Action vía `EntitlementChecker` ([09](09-roles-suscripciones.md)).
4. **Transacciones**: si una Action escribe en más de una tabla, usa el contrato `Shared\Domain\Contracts\TransactionManager`
   (implementado con `DB::transaction`) — nunca `DB::` dentro de `Application`.
5. **Nada de Eloquent, `DB`, `Log`, `Auth`, `Storage` ni `config()` fuera de `Infrastructure`.** Si el dominio necesita algo de
   eso, se define un contrato en `Domain/Contracts` y se implementa en `Infrastructure`.
6. **Fechas** desde `Clock`; IDs públicos con `uuid`; los `id` numéricos nunca aparecen en URLs públicas.
7. **Errores**: lanza subclases de `DomainException` con `errorCode()` del catálogo. Nunca `response()->json(...)` dentro de
   una Action ni `catch (\Throwable)` genérico en controladores.
8. **Respuestas JSON** siempre `{ data }` (vía `JsonResource`) o 204. Listas paginadas: `{ data, meta: { page, pageSize, total } }`.
9. **Efectos secundarios no críticos** (registrar escaneo, enviar email, generar conversiones) → `Job` en cola
   (`Infrastructure/Jobs`) o `dispatch(...)->afterResponse()`. Nunca bloquean la respuesta.
10. **Tareas programadas** en `routes/console.php` con `Schedule::command(...)->daily()`; el hosting ejecuta `schedule:run`
    cada minuto ([12](12-despliegue.md)).
11. **Logs**: `Log::` solo en `Infrastructure`, con contexto mínimo (ids, nunca contraseñas, tokens, emails ni el documento entero).

## 4. Módulos previstos y su responsabilidad

| Módulo | Responsabilidad | Tablas propias | Estado |
|--------|-----------------|----------------|--------|
| `Shared` | Kernel: excepciones, Clock, middleware, base de controladores | — | ✅ parcial |
| `Auth` | Registro, login, logout, reset de contraseña, verificación de email | `password_reset_tokens`, `sessions` | ✅ parcial |
| `Users` | Perfil, preferencias, suspender, borrar cuenta, `UserRepositoryInterface` | `users` | vacío |
| `Roles` | Integración con spatie/permission, catálogo de permisos, seeders | tablas de spatie | vacío (F5-01) |
| `Pages` | CRUD, publicación, slug, versiones, documento de página | `pages`, `page_versions` | ✅ parcial |
| `Templates` | Catálogo, categorías, instanciar plantilla | `templates`, `template_categories` | dentro de `Pages` (F1-05) |
| `QR` | Generar PNG/SVG con endroid, QR dinámicos, `/q/{code}` | `qr_codes` | ✅ parcial |
| `Media` | Subidas (medialibrary), biblioteca, cuotas | `media` | vacío (F2) |
| `Analytics` | Eventos de escaneo/visita, agregados | `scan_events` | vacío (F7-03) |
| `Rsvp` | Formularios de confirmación, respuestas, export CSV | `rsvp_responses`, `guestbook_entries` | 🆕 F7 |
| `Menus` | Menús de restaurante | `menus`, `menu_categories`, `menu_items` | 🆕 F8 |
| `Billing` | Planes, suscripciones, entitlements, pagos manuales | `plans`, `subscriptions`, `payment_requests`, `payment_events` | 🆕 F6 |
| `Settings` | `app_settings` (datos de cobro, ajustes globales) | `app_settings` | vacío (F6-06) |
| `Admin` | Pantallas de administración (compone Actions de otros módulos), auditoría, reportes | `audit_logs`, `abuse_reports` | 🆕 F5 |
| `Domains` | Dominios personalizados | — | vacío (F9-07) |
| `Campaigns` | Sin definir ([P16](preguntas-abiertas.md)) | — | vacío |

## 5. Migración desde el código actual (F1)

| Hoy | Destino |
|-----|---------|
| `PageController@save` + `SavePageAction` (crear y actualizar en uno) | `CreatePageAction`, `UpdatePageAction` + `StorePageRequest`, `UpdatePageRequest` (F1-04) |
| `PageController@editor` (carga cualquier página) | `EditorController@show` → `GetOwnedPageAction` (F0-01, F1-04) |
| `PageController@toggleStatus` (`id` numérico en el body) | `POST /api/pages/{uuid}/toggle-status` → luego `publish`/`unpublish` (F4-04) |
| `try { … } catch (\Throwable $e) { return json($e->getMessage(), 500) }` | Excepciones de dominio + renderer (F1-01) |
| `src/Pages/Domain/Templates/*` | `src/Templates/**`; `TemplateRegistry` sin `Log`/`app()` (F1-05) |
| `CreatePageFromTemplateAction` (dos guardados) | Un solo guardado con UUID generado antes (F1-05) |
| `RegisterUserAction` con `User::create` | `UserRepositoryInterface` en `Users` (F1-03) |
| `LaravelAuthenticationRepository` en `Infrastructure/Repositories` | `Infrastructure/Persistence/Repositories` o `Infrastructure/Auth` (F0-11) |
| `QRController@generate` (público, `logo_path`) | `GenerateQrAction` + `GenerateQrRequest`, solo con sesión (F0-02) |
| `routes/web.php` closure de `/` | `DashboardController` (F1-08) |
| `Shared/Domain/Concerns/HasUuid` (Eloquent en Domain) | `Shared/Infrastructure/Persistence/Concerns/HasUuid` (F1-09) |
