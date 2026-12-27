# 02 — Roadmap y plan de trabajo

> **Cómo usar este documento (IA o humano):**
> 1. Toma la **primera tarea `[ ]` de la fase activa** cuyas dependencias (`Dep`) estén hechas.
> 2. Lee los docs indicados en `Ref`.
> 3. Al terminar: marca `[x]`, agrega el hash del commit y escribe la entrada en la [bitácora](bitacora/BITACORA.md).
> 4. No empieces una fase si la anterior tiene tareas `[ ]` marcadas como **bloqueantes (🔒)**.
>
> Estados: `[ ]` pendiente · `[~]` en progreso · `[x]` hecha · `[-]` descartada (explicar en bitácora)

**Fase activa: F0**

---

## F0 — Saneamiento, seguridad urgente y herramientas 🔒

Ref: [01 §3](01-estado-actual.md#3-deuda-técnica-y-problemas-conocidos), [11](11-seguridad.md), [14](14-testing-calidad.md).

| ID | Tarea | Dep | Ref | Criterio de aceptación |
|----|-------|-----|-----|------------------------|
| [x] F0-01 🔒 `4db451c` | **Autorización de páginas (S1, S2)**: `editor` y `save` verifican que la página sea del usuario; ajena → 404. `SavePageAction` no reasigna `user_id` de una página existente | — | 11 §2 | Tests Feature: abrir/guardar página ajena → 404; propia → 200 |
| [x] F0-02 🔒 `a4ed9b2` | **`/qr/generate` (S3, S4)**: exige sesión, sale de la excepción CSRF, elimina `logo_path`, valida con `FormRequest` (texto ≤ 2000, `size` 100–1000, colores hex, nivel), `throttle`; responde el PNG/SVG directamente (o cachea por hash) en vez de acumular archivos | — | 11 §4, ADR-0010 | Tests: sin sesión → 401/redirect; `logo_path` ignorado; no crea archivos nuevos por llamada |
| [~] F0-03 🔒 `8f98b24` (falta rotar la contraseña de Render) | **Entrypoint (S5)**: quitar las líneas `DEBUG` que imprimen `DATABASE_URL`; **rotar la contraseña** de la BD de Render (o borrarla al retirar Render en F0-14) | — | 12 | `grep DATABASE_URL docker/entrypoint.sh` no imprime valores |
| [x] F0-04 `4db451c` `fceabda` | **Bugs**: conservar `status` al guardar (D3); `loadPage()` → `/canvas` (D4); `use` faltante en `AuthServiceProvider` (D5); quitar `login`/`register` de la excepción CSRF (S6) | — | 01 §3 | Tests Feature de cada bug; login y registro siguen funcionando desde el navegador |
| [x] F0-05 `aa5f434` | **Entorno local**: `.env.example` con PostgreSQL, `APP_NAME=QRCanvas`, `APP_LOCALE=es`, `APP_FAKER_LOCALE=es_ES`; `docker-compose.yml` opcional con Postgres 16 | — | 12 §2, ADR-0002 | `composer setup` funciona en una máquina limpia con Postgres |
| [x] F0-06 `ec39bd7` | **README.md** real: qué es, requisitos, instalación, comandos, enlace a `docs/` y `AGENTS.md` | F0-05 | 12 | README sin texto genérico de Laravel |
| [ ] F0-07 | **Calidad PHP**: `pint.json` (preset laravel), **Larastan** nivel 5 con `phpstan-baseline.neon`; scripts composer `lint` (`pint --test`) y `analyse` | — | 13, 18 | `composer lint` y `composer analyse` pasan |
| [ ] F0-08 | **Tests base**: `phpunit.xml` con Postgres `qrcanvas_test`; guarda de BD desechable en `TestCase`; arreglar `ExampleTest`; carpetas `tests/{Unit,Feature,Integration,Architecture,Support,Fixtures}`; test de arquitectura "Domain no importa Illuminate" (en modo informe hasta F1) | F0-05 | 14 §3 | `composer test` corre ≥ 3 tests en verde |
| [ ] F0-09 | **Tooling front**: instalar Pinia, TypeScript + `vue-tsc` (`tsconfig.json`, `lang="ts"` en código nuevo), ESLint 9 + Prettier, Vitest + `@vue/test-utils` + `happy-dom`; scripts `lint`, `typecheck`, `test:js` | — | 05, 14 §3 | `npm run lint && npm run typecheck && npm run test:js && npm run build` pasan |
| [ ] F0-10 | **CI** GitHub Actions: job `php` (pint --test, phpstan, phpunit con servicio postgres:16) y job `js` (lint, typecheck, test:js, build) | F0-07, F0-08, F0-09 | 14 §5 | PR muestra los dos checks en verde |
| [ ] F0-11 | **Limpieza** (D10, D16, D21): unificar carpetas duplicadas, quitar `console.log` de depuración y `Log::info` con datos de usuario, borrar `welcome.blade.php` y `config/editor.php` si no se usan, actualizar `Types/canvas.ts` o eliminarlo | F0-08 | 13 | `grep -r console.log resources/js` vacío; la app funciona igual |
| [ ] F0-12 | Suite **E2E externa** `../QRCanvasPlatform-pruebas-e2e` (Playwright) con flujos `00-salud` y `01-login` | F0-05 | 14 §7 | `node correr.mjs 00 01` aprueba en local |
| [~] F0-13 🔒 | *Cambio 2026-12-27 (P15b)*: BD nueva en alwaysdata + `php artisan migrate` + copia de `users`/`pages` desde Supabase con `copiar-datos.ps1` (fuera del repo; hashes `$2a$`→`$2y$`); se descarta adoptar el esquema de Prisma. Texto original: **Adoptar la BD de la versión Node** (P15, ADR-0012): `pg_dump` de Supabase y de Render; en una **copia** local: crear tablas de Laravel que faltan, agregar `users.remember_token`, registrar como aplicadas las migraciones cuyo resultado ya existe, verificar que `Hash::check` acepta los hashes de `bcryptjs`; luego aplicarlo a producción. Requiere decidir P15b | F0-08 | 19 §6, ADR-0012 | En la copia: `php artisan migrate` no falla, login con un usuario creado en la versión Node funciona, las páginas existentes se ven en `/page?uuid=` |
| [ ] F0-14 🔒 | **Primer despliegue en alwaysdata** (P13, ADR-0011) contra la BD adoptada; script `scripts/deploy-alwaysdata.sh`; servicio de cola y tarea programada; luego **retirar Render** (respaldo de su BD, borrar servicios, eliminar `Dockerfile`/`render.yaml`/`docker/`/`DEPLOY.md` o moverlos a `docs/archivo/`) | F0-01, F0-02, F0-04, F0-13 | 12 §3, ADR-0011 | `GET /up` 200 en alwaysdata; login y editor funcionan; Render apagado |

## F1 — Backend con arquitectura limpia completa (sin cambiar comportamiento visible) 🔒

Ref principal: [03](03-arquitectura.md), [04](04-backend-guia.md). **Regla**: las rutas que usa el front actual siguen
funcionando durante toda la fase (se agregan las nuevas; las viejas se retiran cuando el front ya no las usa).

| ID | Tarea | Dep | Criterio de aceptación |
|----|-------|-----|------------------------|
| [ ] F1-01 🔒 | **Kernel Shared**: `Shared/Domain/Exceptions/DomainException` (con `errorCode()` y `httpStatus()`) y subclases comunes (`NotFound`, `Forbidden`, `Conflict`, `PlanLimitReached`, `FeatureNotInPlan`); contratos `Clock` + `SystemClock` y `TransactionManager` (ver 04); renderer en `bootstrap/app.php` → JSON `{ error, code, errors? }` para `api/*` y `expectsJson()`; sin `getMessage()` de excepciones inesperadas al cliente | F0 | Tests del renderer: excepción de dominio → su status/code; error inesperado → 500 `INTERNAL_ERROR` sin traza |
| [ ] F1-02 | **FormRequests y Resources**: cada endpoint valida con un `FormRequest` (`Infrastructure/Requests`) y responde con un `JsonResource` (`Infrastructure/Resources`); controladores sin `try/catch` genérico | F1-01 | Ningún controlador lee `$request->input()` sin validar |
| [ ] F1-03 | **Módulo Auth/Users**: `UserRepositoryInterface` en `Users`; `RegisterUserAction` sin `User::create` directo; normalizar email (trim/minúsculas); `throttle` en login (5/min por email+IP) y registro (S7) | F1-01 | Tests unitarios de Actions con repos en memoria; test del rate limit |
| [ ] F1-04 | **Módulo Pages**: Actions separadas `CreatePageAction`, `UpdatePageAction`, `DeletePageAction` (nueva), `GetOwnedPageAction`, `GetPublicPageAction`, `ListUserPagesAction`, `TogglePageStatusAction`; entidad `Page` con reglas (`assertOwnedBy`, `enable`, `disable`); `PagePolicy`; rutas JSON `/api/pages` (ver [10](10-rutas-api.md)) manteniendo `POST /pages` como alias | F1-02 | Tests unitarios y Feature; `SavePageAction` eliminada al final |
| [ ] F1-05 | **Módulo Templates**: mover `src/Pages/Domain/Templates` → `src/Templates`; `TemplateRegistry` sin facades en Domain; `CreatePageFromTemplateAction` en **un solo guardado** (UUID generado antes de insertar) | F1-04 | Tests: plantilla inexistente → 404; crea página con QR correcto en un INSERT |
| [ ] F1-06 🔒 | **Documento de página v1**: `src/Pages/Domain/Document/` (`PageDocument`, validador por tipo de elemento, `PageDocumentMigrator` v0→v1); migración `add_document_to_pages`; fixtures JSON compartidas en `tests/Fixtures/page-documents/`; tipos TS en `resources/js/Types/page-document.ts` | F1-04 | Back valida cada elemento por tipo; fixtures v0 migran a v1; las 5 plantillas pasan la validación v1 |
| [ ] F1-07 | **Logging**: canal JSON en producción, middleware `request_id` (cabecera `X-Request-Id`) en el contexto de log; sin datos personales | F1-01 | Cada error registrado incluye `request_id` |
| [ ] F1-08 | Ruta `/` (closure en `routes/web.php`) → `DashboardController` del módulo `Pages`; `routes/web.php` queda vacío o solo con redirecciones | F1-04 | `php artisan route:cache` OK |
| [ ] F1-09 | **Test de arquitectura** en modo estricto: `src/*/Domain` no importa `Illuminate\*`, `App\Models\*` ni facades; `Application` no importa `Infrastructure`; mover el trait `HasUuid` (Eloquent) de `Shared/Domain/Concerns` a `Shared/Infrastructure/Persistence/Concerns` | F1-05 | El test falla si alguien rompe una capa |

## F2 — Medios (imágenes, audio, video) 🔒

Ref: [ADR-0006](adr/0006-medios-con-medialibrary.md), [06](06-modelo-datos.md), [11 §4](11-seguridad.md).

| ID | Tarea | Dep | Criterio de aceptación |
|----|-------|-----|------------------------|
| [ ] F2-01 🔒 | Configurar **medialibrary**: disco `media` (público, persistente), colección `library` en `User`, conversiones `web` (máx. 2000 px, WebP) y `thumb` en cola; endpoint `POST /api/media` (multipart) con `FormRequest` (MIME en lista blanca, tamaño máx.), `GET /api/media`, `DELETE /api/media/{uuid}` | F1 | Subir, listar y borrar funcionan; SVG rechazado; tests Feature con `Storage::fake` |
| [ ] F2-02 | Front: panel **"Mis archivos"**, subida con progreso; las imágenes nuevas se guardan como URL; las viejas en data URL siguen mostrándose | F2-01 | No se generan data URLs nuevas |
| [ ] F2-03 | Comando `media:migrate-data-urls` (idempotente, con `--dry-run`) que mueve los base64 existentes a medialibrary y reescribe el documento | F2-02 | Páginas existentes sin base64 |
| [ ] F2-04 | Compresión en cliente antes de subir (redimensionar a 2000 px, WebP) | F2-02 | Foto de 8 MB se sube como < 1 MB |
| [ ] F2-05 | Cuotas: suma de `media.size` por usuario vs. límite del plan (se activa con F6-02) | F2-01 | `PLAN_LIMIT_REACHED` al superar la cuota |

## F3 — Rediseño del editor y mejoras de UX

Ref: [16-rediseno-editor](16-rediseno-editor.md), [07](07-editor-especificacion.md), [15](15-diseno-ui.md).

| ID | Tarea | Dep | Criterio de aceptación |
|----|-------|-----|------------------------|
| [ ] F3-01 🔒 | **Registro de elementos** en el front (`resources/js/Pages/Editor/Elements/<tipo>/{definition.ts,Render.vue,Properties.vue}`) + validador PHP por tipo; migrar los 7 tipos existentes | F1-06 | Agregar un elemento = 1 carpeta front + 1 validador PHP + 1 línea en cada registro |
| [ ] F3-02 | Feature `Editor` separada de `Pages` (`resources/js/Pages/Editor/`) con store Pinia `useEditorStore`; `Editor.vue` < 150 líneas | F3-01 | Vista delgada; lógica en store/composables |
| [ ] F3-03 | **Nuevo layout** (16 §3): barra superior, riel + panel izquierdo, inspector derecho, tira de tarjetas inferior, barra flotante. Se puede **portar** el F3-03a ya hecho en la versión Node (`../QRCanvasPlatformLc`: `EditorTopBar`, `ToolRail`, `ToolPanel`, `AddPanel`, `EditorInspector`, `CardStrip`, `FloatingToolbar`) | F3-02 | Coincide con el wireframe; `data-testid` para E2E |
| [ ] F3-04 | Historial: deshacer/rehacer (Ctrl+Z / Ctrl+Shift+Z), 100 pasos | F3-02 | Funciona para mover, editar, agregar, borrar |
| [ ] F3-05 | Acciones de elemento: duplicar, bloquear, ocultar, rotación, opacidad, alinear, traer al frente/enviar atrás | F3-03 | — |
| [ ] F3-06 | Guías inteligentes y snap, zoom (25–200 %, ajustar a pantalla) | F3-03 | — |
| [ ] F3-07 | Panel de capas (lista reordenable) | F3-05 | — |
| [ ] F3-08 | Autoguardado (debounce 3 s) + indicador "Guardado / Guardando / Sin conexión" | F3-02 | No se pierde trabajo al cerrar pestaña |
| [ ] F3-09 | Atajos de teclado + modal de ayuda `?` | F3-04 | — |
| [ ] F3-10 | Tamaño de tarjeta **móvil por defecto** (390×844) y presets | F3-03 | ADR-0009 |
| [ ] F3-11 | Eliminar la "tarjeta 1 oculta con QR": el QR vive en el diálogo **Compartir**; el migrador marca las viejas como `role: 'qr-card'` | F4-05 | Las plantillas nuevas no crean tarjeta oculta |
| [ ] F3-12 | Editor usable en móvil (bottom sheets, gestos táctiles) | F3-03 | Se edita texto e imágenes desde un celular |
| [ ] F3-13 | Selección múltiple y agrupar | F3-05 | — |
| [ ] F3-14 | Quitar `quickchart.io` del editor (QR en cliente con `qrcode`/`qr-code-styling`) y reemplazar `alert()` por toasts | F3-02 | `grep quickchart resources/js` vacío |

## F4 — Nuevos elementos, publicación, QR y plantillas en BD

| ID | Tarea | Dep | Ref | Criterio de aceptación |
|----|-------|-----|-----|------------------------|
| [ ] F4-01 | Elemento **button** (URL, ir a tarjeta, WhatsApp, teléfono, email, mapa, descargar, calendario) | F3-01 | 07 §5 | Reemplaza a `navigation` en casos nuevos |
| [ ] F4-02 | Elementos **video** y **audio** + **música de fondo** con "tocar para reproducir" | F3-01, F2-01 | 07 §5 | Funciona en iOS Safari |
| [ ] F4-03 | Elementos **countdown**, **map**, **divider**, **icon**, **social-links**, **rich-text** saneado | F3-01 | 07 §5 | — |
| [ ] F4-04 | Estados `DRAFT` / `PUBLISHED` / `ARCHIVED` + botón **Publicar** (migración del `status` booleano) | F1-04 | 06, 19 | `/page?uuid` muestra solo `PUBLISHED` |
| [ ] F4-05 | **Diálogo Compartir**: diseñador de QR (colores, logo, marco), descarga PNG/SVG (servidor, `endroid`) y PDF imprimible, copiar enlace, WhatsApp | F4-04 | 07 §8 | — |
| [ ] F4-06 | **QR dinámico**: tabla `qr_codes`, ruta `/q/{code}` → 302 a la página y registro del escaneo en cola | F4-04 | ADR-0010 | Cambiar el destino no cambia el QR |
| [ ] F4-07 | URL amigable `/p/{slug}` (slug editable, único, palabras reservadas) además de `/page?uuid=` | F4-04 | 10 | Ambas URLs funcionan |
| [ ] F4-08 | Plantillas en BD (`templates`, `template_categories`), seeder desde las clases actuales, `is_premium`, miniatura | F1-05 | 08 | Admin crea plantillas sin deploy |
| [ ] F4-09 | Galería de plantillas con filtros, búsqueda y vista previa; asistente de 3 pasos con marcadores | F4-08 | 08, 16 §5 | — |
| [ ] F4-10 | Ajustes de página: título SEO, **meta Open Graph renderizadas en el servidor** (Blade raíz vía `withViewData`), contraseña, expiración, efectos | F4-04 | 07 §3, 10 | La vista previa en WhatsApp muestra título e imagen |
| [ ] F4-11 | Historial de versiones (snapshot al publicar; restaurar) | F4-04 | 06 | — |

## F5 — Roles y administración

| ID | Tarea | Dep | Ref | Criterio de aceptación |
|----|-------|-----|-----|------------------------|
| [ ] F5-01 🔒 | **spatie/laravel-permission**: publicar migración, roles `USER`/`ADMIN`/`SUPER_ADMIN`, permisos `recurso:accion`, seeder, `Gate::before` para SUPER_ADMIN, rol y permisos compartidos en props de Inertia | F1 | 09 §2, ADR-0007 | Tests tabulares rol × permiso |
| [ ] F5-02 | Recuperar contraseña y verificación de email (broker nativo de Laravel, `MustVerifyEmail`, plantillas de correo en español) | F1 | 11 | — |
| [ ] F5-03 | Panel `/admin`: usuarios (buscar, rol, suspender), páginas (moderar), plantillas (CRUD), planes | F5-01, F4-08 | 09 §5 | Solo ADMIN accede |
| [ ] F5-04 | `audit_logs` para acciones administrativas y de facturación | F5-01 | 06 | — |
| [ ] F5-05 | Reportar página (abuso) desde la página pública | F5-03 | 11 | — |
| [ ] F5-06 | Usuarios suspendidos: columna `status`, middleware que bloquea la sesión, páginas públicas → 404 | F5-01 | 09 | — |

## F6 — Planes, suscripciones y pagos

> **Decisión 2026-12-09** (heredada de la versión Node): solo **pagos manuales** (transferencia o efectivo) aprobados por un
> admin; **$1.00 USD por diseño** (Pase de diseño). Sin pasarela activa ([ADR-0008](adr/0008-pagos-manuales-y-puerto-de-pasarela.md)).

| ID | Tarea | Dep | Ref | Criterio de aceptación |
|----|-------|-----|-----|------------------------|
| [ ] F6-01 🔒 | Tablas `plans`, `subscriptions`, `payment_requests`, `app_settings`; seeder FREE, DESIGN_PASS ($1.00, activo), PRO/BUSINESS (inactivos) | F5-01 | 09 §3, 06 | — |
| [ ] F6-02 🔒 | `EntitlementService` (features + límites) usado en las Actions (crear página, subir archivo, elemento premium, plantilla premium) | F6-01 | 09 §4 | Errores `PLAN_LIMIT_REACHED` / `FEATURE_NOT_IN_PLAN` |
| [ ] F6-03 🔒 | **Pagos manuales**: `RequestManualPaymentAction`, `AttachPaymentProofAction` (disco privado), `ApprovePaymentAction`, `RejectPaymentAction`, `RegisterCashPaymentAction`; adaptador `ManualPaymentGateway` | F6-01, F2-01, F5-01 | 09 §6 | Nada se activa sin aprobación |
| [ ] F6-04 | UI usuario: candado → "Desbloquear este diseño por $1.00" → datos bancarios + referencia + comprobante; estados "en revisión" / "rechazado" | F6-03 | 09 §6.1 | — |
| [ ] F6-05 | Marca de agua en la página pública del plan Free | F6-02 | 09 | — |
| [ ] F6-06 | UI admin `/admin/pagos`: bandeja, ver comprobante, aprobar/rechazar, registrar efectivo; editor de "Datos de cobro" | F6-03, F5-03 | 09 §5–6 | Toda acción en `audit_logs` |
| [ ] F6-07 | Vencimiento del Pase de diseño (si se define): comando programado diario marca `EXPIRED` | F6-02 | 09 §7 | — |
| [ ] F6-08 | *(Futuro)* Pasarela real como nuevo adaptador + webhooks idempotentes | F6-03 | ADR-0008 | — |

## F7 — Interacción con invitados y analíticas

| ID | Tarea | Dep | Criterio de aceptación |
|----|-------|-----|------------------------|
| [ ] F7-01 | Elemento **rsvp-form** + tabla `rsvp_responses` + endpoint público con `throttle` y honeypot | F4-04 | — |
| [ ] F7-02 | Dashboard de respuestas RSVP (lista, totales, exportar CSV) | F7-01 | — |
| [ ] F7-03 | `scan_events` (desde `/q/{code}` y visitas): conteo, dispositivo; registro en cola; sin IP completa | F4-06 | — |
| [ ] F7-04 | Gráficas de visitas por día y por dispositivo | F7-03 | — |
| [ ] F7-05 | Muro de mensajes / libro de firmas (moderado) | F7-01 | — |

## F8 — Restaurantes y negocios

| ID | Tarea | Dep | Criterio de aceptación |
|----|-------|-----|------------------------|
| [ ] F8-01 | Entidad `menus` (categorías, ítems con precio en centavos, foto, etiquetas, disponible) editable por formulario | F6-02 | — |
| [ ] F8-02 | Elemento **menu-list** que renderiza un menú por referencia (`menuId`) | F8-01 | Cambiar precios no requiere editar el lienzo |
| [ ] F8-03 | Múltiples QR por página (uno por mesa) con etiqueta y estadística por QR | F4-06 | — |
| [ ] F8-04 | Horarios con "Abierto ahora", pedir por WhatsApp | F8-02 | — |
| [ ] F8-05 | Organizaciones/equipos (`organizations`, `memberships`) | F5-01 | — |

## F9 — Pulido y crecimiento

| ID | Tarea |
|----|-------|
| [ ] F9-01 | i18n ES/EN (archivos `lang/` de Laravel + `vue-i18n`) |
| [ ] F9-02 | PWA para la página pública |
| [ ] F9-03 | Accesibilidad AA |
| [ ] F9-04 | Rendimiento: code-splitting del editor, imágenes `loading=lazy`, caché HTTP de la página pública |
| [ ] F9-05 | Monitoreo de errores (`sentry/sentry-laravel`, `@sentry/vue`) |
| [ ] F9-06 | Generar invitación con IA a partir de un prompt |
| [ ] F9-07 | Dominios personalizados para plan Negocio (módulo `Domains`) |
| [ ] F9-08 | Completar los flujos E2E pendientes de `../QRCanvasPlatform-pruebas-e2e` |
