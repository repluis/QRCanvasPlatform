# 19 — Plan de migraciones de base de datos

> Complementa a [06-modelo-datos](06-modelo-datos.md) (el "qué") con el **orden y el cómo** de cada migración.
> En el despliegue se aplican con `php artisan migrate --force` ([12](12-despliegue.md)).

## 1. Reglas

1. Crear siempre con `php artisan make:migration <verbo_objeto>` y probar contra la BD **local** (PostgreSQL);
   revisar el SQL con `php artisan migrate --pretend` antes de commitear.
2. Nombre en inglés, `snake_case`, verbo + objeto: `add_state_to_pages_table`, `create_qr_codes_table`.
3. **Expandir → migrar datos → contraer** (nunca en un solo paso si hay datos):
   - *Expandir*: columna/tabla nueva **nullable** o con default.
   - *Migrar datos*: backfill (SQL en la misma migración si es simple; comando artisan idempotente si es complejo).
   - *Contraer*: `NOT NULL`, borrar columna vieja → en una migración **posterior**, tras un release con el código nuevo funcionando.
4. Toda migración implementa `down()` cuando sea razonable; las de datos documentan por qué no son reversibles.
5. **Nunca** editar una migración ya aplicada en producción; corregir con una migración nueva.
6. **Nunca** `migrate:fresh`/`migrate:refresh` contra staging o producción.
7. Migraciones de datos sobre el JSON de la página (`document`) se hacen **en la aplicación** (`PageDocumentMigrator`, al
   leer/guardar), no en SQL.
8. PostgreSQL es requisito: se puede usar `jsonb`, índices parciales y `gen_random_uuid()` ([ADR-0002](adr/0002-postgresql-en-todos-los-entornos.md)).
9. Cada migración: commit propio `feat(db): …` + entrada en bitácora + actualizar §2/§3 de este documento.

## 2. Historial aplicado

| # | Migración | Fecha | Contenido |
|---|-----------|-------|-----------|
| 1 | `0001_01_01_000000_create_users_table` | (base Laravel) | `users`, `password_reset_tokens`, `sessions` |
| 2 | `0001_01_01_000001_create_cache_table` | (base Laravel) | `cache`, `cache_locks` |
| 3 | `0001_01_01_000002_create_jobs_table` | (base Laravel) | `jobs`, `job_batches`, `failed_jobs` |
| 4 | `2026_07_27_205412_create_media_table` | 2026-07-27 | Tabla `media` de medialibrary (sin uso aún) |
| 5 | `2026_07_27_211521_create_pages_table` | 2026-07-27 | `pages` (`title`, `elements` json, `slug` único) |
| 6 | `2026_07_27_213254_add_uuid_to_users_table` | 2026-07-27 | `CREATE EXTENSION pgcrypto`; `users.uuid` con `gen_random_uuid()` (**solo PostgreSQL**) |
| 7 | `2026_07_27_213610_add_user_id_to_pages_table` | 2026-07-27 | `pages.user_id` FK nullable, cascade |
| 8 | `2026_07_27_213745_add_uuid_to_pages_table` | 2026-07-27 | `pages.uuid` con `gen_random_uuid()` |
| 9 | `2026_07_29_000000_add_background_to_pages_table` | 2026-07-29 | `pages.background` |
| 10 | `2026_07_29_000001_add_canvases_to_pages_table` | 2026-07-29 | `pages.canvases` json nullable |
| 11 | `2026_08_27_160443_add_status_to_pages_table` | 2026-08-27 | `pages.status` bool default true |

> Este historial es el de la BD de **Render**. La BD de producción decidida es la de la **versión Node** (P15,
> [ADR-0012](adr/0012-bd-produccion-de-la-version-node.md)), creada por Prisma: no tiene tabla `migrations` y se adopta con el
> procedimiento de [§6](#6-adopción-de-la-bd-de-la-versión-node-f0-13). En esa BD los timestamps de `pages` ya son `NOT NULL`
> (la migración Prisma `1_backfill_page_timestamps`), así que la #1 de abajo no hace falta allí.

## 3. Migraciones planeadas (en orden)

| # | Nombre | Tarea | Tipo | Detalle |
|---|--------|-------|------|---------|
| 1 | `backfill_page_timestamps` | F0-08 (si hay NULL) | datos | `UPDATE pages SET created_at = COALESCE(created_at, now()), updated_at = COALESCE(updated_at, created_at, now())` |
| 2 | `add_document_to_pages_table` | F1-06 | expandir | `document jsonb NULL`, `schema_version smallint NOT NULL DEFAULT 0`. La app lee `document ?? migrate(canvases/elements/background)` y escribe `document` + `schema_version=1` |
| 3 | `add_state_to_pages_table` | F4-04 | expandir+datos | `state string NULL`; `UPDATE pages SET state = CASE WHEN status THEN 'PUBLISHED' ELSE 'DRAFT' END`; `published_at`; luego `state NOT NULL DEFAULT 'DRAFT'` + índice `(user_id, state)` |
| 4 | `drop_status_from_pages_table` | F4-04 (+1 release) | contraer | Quitar el booleano `status` cuando el código ya no lo use |
| 5 | `add_metadata_to_pages_table` | F4-07 / F4-10 | expandir | `category`, `template_id`, `thumbnail_url`, `password_hash`, `expires_at`, `deleted_at`; slug legible para páginas nuevas (las viejas conservan el suyo) |
| 6 | `create_page_versions_table` | F4-11 | nueva tabla | `UNIQUE(page_id, version)` |
| 7 | `create_templates_tables` | F4-08 | nuevas tablas + seeder | `template_categories`, `templates`; `TemplateSeeder` con las 5 plantillas actuales |
| 8 | `create_qr_codes_table` | F4-06 | nueva tabla | `code` UNIQUE |
| 9 | `create_permission_tables` | F5-01 | nuevas tablas (spatie) | Publicada con `vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`; `RolesAndPermissionsSeeder` |
| 10 | `add_status_and_profile_to_users_table` | F5-01 / F5-06 | expandir | `status` default `ACTIVE`, `locale`, `last_login_at`, `deleted_at` |
| 11 | `create_audit_logs_table` | F5-04 | nueva tabla | índices `(entity, entity_id)`, `(actor_id, created_at)` |
| 12 | `create_abuse_reports_table` | F5-05 | nueva tabla | `page_id`, `reason`, `status`, `resolved_by` |
| 13 | `create_billing_tables` | F6-01 | nuevas tablas + seeder | `plans`, `subscriptions`, `payment_requests` (índice único parcial `page_id WHERE status='PENDING'` con `DB::statement`, `reference_code` UNIQUE), `app_settings`; `PlanSeeder`: FREE, DESIGN_PASS (100 centavos USD, activo), PRO/BUSINESS (inactivos) |
| 13b | `create_payment_events_table` | F6-08 (futuro) | nueva tabla | `UNIQUE(provider, provider_event_id)`, solo al activar una pasarela |
| 14 | `create_scan_events_table` | F7-03 | nueva tabla | índice `(page_id, occurred_at)`; particionar por mes si > 10 M filas |
| 15 | `create_rsvp_responses_table` | F7-01 | nueva tabla | índice `(page_id, created_at)` |
| 16 | `create_guestbook_entries_table` | F7-05 | nueva tabla | con `is_approved` |
| 17 | `create_menus_tables` | F8-01 | nuevas tablas | `menus`, `menu_categories`, `menu_items` |
| 18 | `create_organizations_tables` | F8-05 | nuevas tablas | `organizations`, `memberships`; `pages.organization_id` nullable |
| 19 | `drop_legacy_columns_from_pages_table` | después de F1-06 y F2-03 estables | contraer | Borrar `canvases`, `elements`, `background` cuando todas las filas tengan `document` (`SELECT count(*) FROM pages WHERE document IS NULL` = 0) |

Medios: **no** hay tabla nueva; se usa `media` (migración #4 del historial). Reset de contraseña y verificación de email
usan tablas/columnas existentes.

## 4. Procedimiento para una migración con datos

1. **Respaldo**: `pg_dump -Fc` de la BD de producción (o snapshot del hosting) antes de la migración.
2. **Probar contra una copia**: restaurar el dump en local y correr `php artisan migrate`.
3. **Medir**: migraciones que bloqueen tablas grandes → en lotes (`chunkById`) o en horario de bajo tráfico.
4. Desplegar → el despliegue ejecuta `php artisan migrate --force` → verificar.
5. Verificar `/up` y una consulta de control (ej. `SELECT state, count(*) FROM pages GROUP BY 1`).
6. Registrar en la bitácora: migración, resultado, filas afectadas.

## 5. Seeders

`database/seeders/DatabaseSeeder.php` llama solo a seeders de **catálogo**, todos idempotentes (`updateOrCreate`):
- `RolesAndPermissionsSeeder` (F5-01) — roles y permisos por nombre.
- `PlanSeeder` (F6-01) — planes por `code`.
- `TemplateCategorySeeder`, `TemplateSeeder` (F4-08) — por `slug`; no sobrescribir plantillas modificadas por un admin (comparar `updated_by`).

Se ejecutan en el despliegue con `php artisan db:seed --class=… --force` cuando cambian. **Nunca** sembrar usuarios en producción.
Para desarrollo: `DevSeeder` con usuario demo y páginas de ejemplo (`php artisan db:seed --class=DevSeeder`).

## 6. Adopción de la BD de la versión Node (F0-13)

La BD de producción decidida (P15, [ADR-0012](adr/0012-bd-produccion-de-la-version-node.md)) fue creada por Prisma con
`users`, `pages` y `_prisma_migrations` (más RLS activado). Laravel no puede correr sus migraciones desde cero sobre ella
(`create_users_table` fallaría porque `users` ya existe). Procedimiento, **primero sobre una copia local** y luego en producción:

1. **Respaldos**: `pg_dump -Fc` de Supabase (la que se conserva) y de Render (se archiva).
2. **Restaurar** el dump de Supabase en una BD local `qrcanvas_adopt` y apuntar `.env` a ella.
3. **Completar lo que falta** con una migración de adopción idempotente (`adopt_node_database`, todo con `Schema::hasTable`/`hasColumn`):
   - `users.remember_token` (nullable);
   - `password_reset_tokens` y `sessions` (las crea `create_users_table` en una BD nativa de Laravel).
4. **Registrar como aplicadas** (insertar en `migrations`, batch 1) las migraciones cuyo resultado ya existe:
   `0001_01_01_000000_create_users_table`, `2026_07_27_211521_create_pages_table`, `2026_07_27_213254_add_uuid_to_users_table`,
   `2026_07_27_213610_add_user_id_to_pages_table`, `2026_07_27_213745_add_uuid_to_pages_table`,
   `2026_07_29_000000_add_background_to_pages_table`, `2026_07_29_000001_add_canvases_to_pages_table`,
   `2026_08_27_160443_add_status_to_pages_table`.
5. `php artisan migrate`: crea lo que no existe (`cache`, `jobs`, `media`) y aplica la migración de adopción.
6. **Contraseñas**: verificar con un test que `Hash::check` acepta un hash de `bcryptjs` (`$2a$`/`$2b$`). Si Laravel lo rechaza
   por su verificación de algoritmo, reescribir el prefijo a `$2y$` (equivalente) dentro de la migración de adopción.
7. **Comprobar**: login con un usuario creado en la versión Node; `/page?uuid=` de páginas existentes; crear y guardar una página.
8. Repetir 3–7 en producción con respaldo reciente y la app en `php artisan down`; registrar filas y resultado en la bitácora.
9. Tras un release estable: borrar `_prisma_migrations`. Si la BD sigue en Supabase, activar RLS en las tablas nuevas.

> Las diferencias de tipo (`uuid` como `TEXT`, `TIMESTAMP(3)`) son compatibles con Laravel y no se cambian.
