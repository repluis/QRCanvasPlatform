# ADR-0012 — Base de datos de producción: la de la versión Node

**Estado**: Aceptado, con cambio de procedimiento · **Fecha**: 2026-12-26 · Decisión del dueño ([P15](../preguntas-abiertas.md))

> **Actualización 2026-12-27 (P15b)**: se conservan los **datos** de la versión Node, pero no su esquema. La BD de
> producción es una PostgreSQL nueva en alwaysdata, creada con `php artisan migrate`, a la que se copian `users` y `pages`
> desde Supabase con un script (`\copy` CSV en una transacción, hashes `$2a$/$2b$` → `$2y$`). Motivo: el plan gratuito
> tiene 200 MB y los datos pesan unos 15 MB; un esquema nativo de Laravel evita la adopción de §"Diferencias de esquema".
> Esa sección queda como referencia histórica.

## Contexto
Existen dos bases PostgreSQL con datos:
- **Render** (de esta app Laravel, julio–septiembre 2026).
- **Supabase** (de la versión Node, `../QRCanvasPlatformLc`, octubre–diciembre 2026), creada por Prisma.

Las dos tienen `users` y `pages` con las mismas columnas de negocio (`pages.canvases` tiene el mismo formato), pero el
esquema de Supabase **no** lo creó Laravel. El dueño decidió conservar la de la versión Node.

## Decisión
- La BD de producción de QRCanvas pasa a ser la de la **versión Node** (Supabase).
- Laravel la **adopta** sin recrear tablas: se completan las tablas y columnas que faltan y se registran como aplicadas las
  migraciones de Laravel cuyo resultado ya existe (procedimiento en [19 §6](../19-migraciones.md#6-adopción-de-la-bd-de-la-versión-node-f0-13)).
- La BD de Render se respalda (`pg_dump`) y se archiva; no se fusiona salvo que aparezcan datos reales que no estén en Supabase.
- Dónde vive la BD después (seguir en Supabase o mudarla al PostgreSQL de alwaysdata) queda en [P15b](../preguntas-abiertas.md).

## Diferencias de esquema que hay que resolver (F0-13)
| Diferencia (Supabase/Prisma vs. migraciones Laravel) | Qué hacer |
|------------------------------------------------------|-----------|
| No existen `migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `media` | Crearlas (las de cache/jobs/media corriendo sus migraciones normales) |
| `users` sin `remember_token` | Agregar la columna |
| `uuid` es `TEXT` sin default en BD (Prisma lo genera en la app) | Compatible: `HasUuid` lo genera al crear. No correr las migraciones `add_uuid_*` (fallarían) |
| Existe `_prisma_migrations` | Dejarla hasta estabilizar; borrarla después |
| RLS activado en `users` y `pages` (bloquea la API REST pública de Supabase) | Laravel conecta como dueño y no le afecta. Si la BD sigue en Supabase, activar RLS también en las tablas nuevas |
| Contraseñas con hash de `bcryptjs` (`$2a$`/`$2b$`) | Verificar con un test que `Hash::check` las acepta; si no, reescribir el prefijo a `$2y$` (equivalente) en la adopción |
| `pages.created_at/updated_at` ya son NOT NULL; `pages.user_id` NOT NULL | Compatible |

## Alternativas
- **Conservar la de Render**: esquema nativo de Laravel, pero se perderían los datos creados con la versión Node.
- **Fusionar ambas**: más trabajo y riesgo de colisiones de `id`/`slug`; solo si hay datos reales en las dos.

## Consecuencias
- (+) Se conservan los usuarios y páginas más recientes.
- (−) Hace falta una tarea de adopción cuidadosa (F0-13) con respaldo previo y prueba sobre una copia.
- Los QR que apunten a dominios que se apaguen (`*.onrender.com`, `*.vercel.app`) dejarán de funcionar; por P3 no debería
  haber QR reales impresos.
