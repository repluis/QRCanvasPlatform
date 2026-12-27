# 06 — Modelo de datos

> Base de datos: **PostgreSQL** en todos los entornos ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md)).
> Orden y forma de las migraciones en [19-migraciones](19-migraciones.md).

## 1. Hoy

| Tabla | Columnas relevantes | Notas |
|-------|---------------------|-------|
| `users` | `id`, `uuid` (default `gen_random_uuid()`), `name`, `email` (único), `email_verified_at`, `password`, `remember_token`, timestamps | `App\Models\User` con `HasUuid` |
| `pages` | `id`, `uuid`, `user_id` (FK nullable, cascade), `title`, `elements` (json, legado), `canvases` (json, nullable), `background` (string 500), `status` (bool, default true), `slug` (único), timestamps | `PageModel`; `canvases` = arreglo de tarjetas (documento v0) |
| `media` | esquema estándar de medialibrary (`model_type/model_id`, `uuid`, `collection_name`, `disk`, `size`, `custom_properties`…) | Migrada, **sin uso** |
| `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | estándar de Laravel | `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database` |

## 2. Diagrama objetivo

```
users ─┬─< pages ─┬─< page_versions
       │          ├─< qr_codes ─< scan_events
       │          ├─< rsvp_responses / guestbook_entries
       │          ├─< abuse_reports
       │          └── template_id ──> templates >── template_categories
       ├─< media (morph: biblioteca del usuario, miniaturas, comprobantes de pago)
       ├─< subscriptions >── plans
       ├─< payment_requests ──> subscriptions
       ├─< menus ─< menu_categories ─< menu_items
       ├─< model_has_roles >── roles ─< role_has_permissions >── permissions   (spatie)
       ├─< password_reset_tokens (por email) / sessions
       └─< audit_logs (actor)
payment_events (webhooks de una pasarela futura) · app_settings (datos bancarios, ajustes globales)
organizations ─< memberships >─ users          (F8-05)
```

## 3. Entidades (esquema objetivo)

> Convenciones: tablas `snake_case` plural, columnas `snake_case`, modelos Eloquent `XxxModel` en
> `src/<Modulo>/Infrastructure/Persistence/Models/` (salvo `App\Models\User`). Todas las tablas tienen `id` (bigint interno)
> y `created_at`/`updated_at`; las expuestas por URL tienen `uuid`. Enums = columna `string` + enum respaldado de PHP
> (sin `CREATE TYPE`, más fácil de evolucionar). Montos en **centavos** (`integer`). Borrado lógico (`deleted_at`,
> `SoftDeletes`) solo donde se indique.

### 3.1 users
```
id, uuid, name, email (unique), email_verified_at?, password, remember_token,
status        string  default 'ACTIVE'      -- UserStatus: ACTIVE | SUSPENDED (F5-06)
locale        string  default 'es'
last_login_at timestamp?
deleted_at    timestamp?                    -- SoftDeletes (borrar cuenta)
timestamps
```
- **Sin columna `role`**: los roles viven en las tablas de spatie ([3.12](#312-roles-y-permisos-spatie)).
- Verificación de email con `MustVerifyEmail` (la columna ya existe). Reset de contraseña con la tabla estándar.

### 3.2 pages
```
id, uuid, user_id (FK, index)
title          string(120)
slug           string unique               -- /p/{slug}: [a-z0-9-], 3..60, palabras reservadas prohibidas
category       string default 'OTHER'      -- PageCategory: BIRTHDAY WEDDING PROPOSAL DATING GRADUATION BABY_SHOWER RESTAURANT BUSINESS OTHER
state          string default 'DRAFT'      -- PageStatus: DRAFT | PUBLISHED | ARCHIVED (F4-04; reemplaza a status bool)
document       jsonb                       -- PageDocument v1 (ver 07), reemplaza a canvases (F1-06)
schema_version smallint default 0
template_id    FK? → templates
thumbnail_url  string?
password_hash  string?                     -- página protegida (F4-10)
expires_at     timestamp?
published_at   timestamp?
deleted_at     timestamp?
-- legado (se conservan hasta la migración de contracción, ver 19):
canvases json?, elements json, background string, status bool
timestamps
index (user_id, state)
```
**Migración de `status`**: `true → PUBLISHED`, `false → DRAFT` (F4-04). `canvases/elements/background → document` vía
`PageDocumentMigrator` v0→v1, al leer y guardar (F1-06), no en SQL.

### 3.3 page_versions
`id, page_id, version (int), document (jsonb), schema_version, created_by (user_id), label?, created_at` — `UNIQUE(page_id, version)`.
Snapshot al **publicar** y bajo demanda. Límite por plan ([09](09-roles-suscripciones.md)).

### 3.4 templates / template_categories
```
template_categories: id, slug (unique), name, icon, sort_order
templates: id, uuid, slug (unique), name, description, category_id, document (jsonb), schema_version,
           placeholders (jsonb), thumbnail_url?, is_premium (bool), status (DRAFT|PUBLISHED), sort_order,
           created_by?, updated_by?, timestamps
```
Seeder desde las clases actuales de `src/Pages/Domain/Templates/Presets` (F4-08). Ver [08](08-plantillas.md).

### 3.5 media (medialibrary, ya existe)
Reemplaza a la tabla `assets` de la versión Node ([ADR-0006](adr/0006-medios-con-medialibrary.md)):

| Uso | `model_type` | `collection_name` | Disco |
|-----|--------------|-------------------|-------|
| Biblioteca del usuario (imágenes, audio, video) | `App\Models\User` | `library` | `media` (público) |
| Miniatura de plantilla | `TemplateModel` | `thumbnail` | `media` |
| Miniatura de página / imagen OG | `PageModel` | `thumbnail`, `og-image` | `media` |
| Comprobante de pago | `PaymentRequestModel` | `proof` | `private` |

Cuota por usuario = `SUM(size)` de su colección `library` vs. límite del plan. Conversiones `web`/`thumb` en `generated_conversions`.

### 3.6 qr_codes / scan_events
```
qr_codes: id, code (unique, 7 chars base62), page_id, label? ("Mesa 4"), style (jsonb: colores, logo, marco),
          is_active (bool), timestamps
scan_events: id, qr_code_id?, page_id, source (QR|LINK), occurred_at, device (mobile|tablet|desktop),
             os?, browser?, country?, referrer?
             index (page_id, occurred_at)
```
**Privacidad**: no se guarda IP ni user-agent completo. `country` solo si un proxy lo provee (p. ej. cabecera
`CF-IPCountry` si se pone Cloudflare delante); si no, `null`.

### 3.7 rsvp_responses / guestbook_entries
```
rsvp_responses: id, page_id, element_id, name, attending (YES|NO|MAYBE), guests (int), message?, contact?, created_at
guestbook_entries: id, page_id, element_id, name, message, is_approved (bool), created_at
```

### 3.8 plans / subscriptions / payment_requests / payment_events / app_settings
```
plans: id, code (FREE|DESIGN_PASS|PRO|BUSINESS, unique), name, price_cents (DESIGN_PASS = 100), currency ('USD'),
       interval (MONTH|YEAR|ONE_TIME), limits (jsonb), features (jsonb array), is_active, provider_price_id?
subscriptions: id, user_id, plan_id, status (ACTIVE|TRIALING|PAST_DUE|CANCELED|EXPIRED), provider ('MANUAL' hoy),
               payment_request_id?, page_id? (solo DESIGN_PASS), provider_customer_id?, provider_subscription_id?,
               current_period_end?, cancel_at_period_end (bool), timestamps
payment_requests: id, uuid, user_id, plan_id, page_id?, amount_cents, currency, method (TRANSFER|CASH),
                  reference_code (unique, 'QRC-XXXXX'), status (PENDING|APPROVED|REJECTED|CANCELED),
                  reviewed_by?, reviewed_at?, rejection_reason?, admin_notes?, timestamps
                  -- comprobante: media colección 'proof' (disco privado)
                  -- índice único parcial: (page_id) WHERE status = 'PENDING'  → una solicitud pendiente por diseño
payment_events: id, provider, provider_event_id, type, payload (jsonb), processed_at?   UNIQUE(provider, provider_event_id)
                (solo cuando exista una pasarela, F6-08)
app_settings: key (pk string), value (jsonb), updated_by?, updated_at   -- p. ej. 'payment.instructions'
```
Usuario sin suscripción activa = plan `FREE` (no se crea fila). `limits`/`features` y `app_settings.value` se validan en
el dominio al leer/escribir.

### 3.9 menus
```
menus: id, uuid, user_id, name, currency, timestamps
menu_categories: id, menu_id, name, sort_order
menu_items: id, category_id, name, description?, price_cents, image_media_id?, tags (jsonb: vegan, spicy…),
            is_available (bool), sort_order
```

### 3.10 audit_logs / abuse_reports
```
audit_logs: id, actor_id?, action ('user.role_changed', 'payment.approved'…), entity, entity_id, meta (jsonb), ip_hash?, created_at
            index (entity, entity_id), (actor_id, created_at)
abuse_reports: id, page_id, reason, details?, status (OPEN|RESOLVED|DISMISSED), resolved_by?, timestamps
```

### 3.11 organizations / memberships (F8-05)
`organizations: id, uuid, name, owner_id, timestamps` · `memberships: id, organization_id, user_id, role (OWNER|EDITOR|VIEWER)`;
`pages.organization_id` nullable.

### 3.12 Roles y permisos (spatie)
Tablas estándar de `spatie/laravel-permission` publicadas en F5-01: `roles`, `permissions`, `model_has_roles`,
`model_has_permissions`, `role_has_permissions`. Roles `USER`, `ADMIN`, `SUPER_ADMIN`; permisos `recurso:accion`
(catálogo en [09 §2](09-roles-suscripciones.md)). Se siembran con un seeder idempotente.

## 4. Reglas de base de datos

1. Toda modificación: `php artisan make:migration <verbo_objeto>` (ej.: `add_state_to_pages_table`). Revisar el SQL con
   `php artisan migrate --pretend` antes de commitear.
2. Migraciones **aditivas** y compatibles hacia atrás: agregar columna nullable → backfill → NOT NULL en otra migración ([19 §1](19-migraciones.md)).
3. Índices para cada FK y para cada filtro frecuente.
4. JSON (`document`, `limits`, `style`, `value`) siempre como `jsonb` y validado en el dominio al leer/escribir.
5. Nunca borrar columnas en la misma versión que deja de usarlas; esperar un release.
6. Seeders idempotentes (`updateOrCreate` por clave natural: `code`, `slug`, `name`). Nunca sembrar usuarios en producción.
7. Las Actions nunca hacen consultas directas: todo pasa por repositorios (`Infrastructure/Persistence`). Evitar N+1 con `with()`.
