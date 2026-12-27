# 10 — Rutas y API

La app es un **monolito Inertia** ([ADR-0001](adr/0001-monolito-laravel-inertia.md)): no hay API REST separada para terceros.
Hay dos tipos de rutas, todas con el middleware `web` (sesión + CSRF, [ADR-0003](adr/0003-sesion-laravel-y-csrf.md)):

1. **Pantallas** (Inertia): `GET` que devuelven `Inertia::render('Feature/Views/Vista', props)`. Los formularios simples
   usan `useForm()` de Inertia (redirect + errores de validación compartidos).
2. **Endpoints JSON** bajo `/api/*`: los usa el front con axios para operaciones que no cambian de pantalla
   (autoguardado del editor, subir archivos, generar QR…). Autenticación por la **misma cookie de sesión**; CSRF con la
   cookie `XSRF-TOKEN` que axios reenvía sola en la cabecera `X-XSRF-TOKEN`.

Las rutas se definen por módulo en `src/<Modulo>/Infrastructure/Routes/<modulo>.php` y se cargan en `bootstrap/app.php` (`then:`).

## 1. Convenciones

| Tema | Regla |
|------|-------|
| Recursos | Plural, kebab-case: `/api/pages`, `/api/qr-codes`, `/api/rsvp-responses` |
| Identificadores en URL | `uuid` (los `id` numéricos no se exponen en código nuevo; hoy `POST /pages` y `toggle-status` usan `id`) |
| Acciones no-CRUD | `POST /api/recurso/{uuid}/<verbo>` (`/publish`, `/duplicate`) |
| Nombres de ruta | `modulo.accion` (`pages.update`, `admin.payments.approve`); el front no "hardcodea" URLs si se adopta Ziggy (opcional) |
| Validación | Un `FormRequest` por endpoint (`Infrastructure/Requests`) |
| Éxito | `JsonResource` → `{ "data": … }`; listas paginadas `{ "data": [...], "meta": { "current_page", "per_page", "total" }, "links" }`; borrar → `204` |
| Paginación | `?page=1&per_page=20` (máx. 100) |
| Filtros/orden | `?status=PUBLISHED&sort=-updated_at&q=texto` |
| Fechas | ISO 8601 UTC |
| Públicos | Sin sesión; con `throttle` y cabeceras de caché donde aplique (`Cache-Control: public, max-age=60`) |
| Versionado | Sin `/v1` mientras front y back se despliegan juntos; si se abre a terceros → `/api/v1` con Sanctum |
| Tareas programadas | **No** hay endpoints `/cron`: `php artisan schedule:run` cada minuto en el hosting ([12](12-despliegue.md)) |

## 2. Rutas

Leyenda: ✅ existe · 🆕 planeado (fase). 🔒 = requiere sesión. 👑 = requiere rol/permiso. 🖥 = pantalla Inertia.

### 2.1 Pantallas (Inertia)
| Método | Ruta | | Vista / descripción |
|--------|------|--|---------------------|
| GET | `/` | ✅🔒🖥 | `Home` — dashboard (plantillas + mis páginas). F1-08: pasa a `DashboardController` |
| GET | `/login` | ✅🖥 | `Auth/Views/Login` (solo `guest`) |
| GET | `/register` | ✅🖥 | `Auth/Views/Register` (solo `guest`) |
| GET | `/canvas?uuid=` | ✅🔒🖥 | `Pages/Views/Editor` — editor actual. **Hoy no verifica dueño (S1, F0-01).** Objetivo F3-02: `/editor/{uuid}` (y `/canvas` redirige) |
| GET | `/page?uuid=` (`&card=N`, `&autoprint=1`) | ✅🖥 | `Pages/Views/Show` — página pública. **Permanente** (QR impresos) |
| GET | `/p/{slug}` | 🆕 F4-07 🖥 | Página pública por slug; meta OG renderizadas en Blade (F4-10) |
| GET | `/q/{code}` | 🆕 F4-06 | `302` a la página + registra escaneo en cola |
| GET | `/qr/love` | ✅🖥 | `QR/Views/LoveDeclaration` — demo |
| GET | `/forgot-password`, `/reset-password/{token}`, `/verify-email` | 🆕 F5-02 🖥 | Broker nativo de Laravel |
| GET | `/admin`, `/admin/users`, `/admin/pages`, `/admin/templates`, `/admin/pagos`, `/admin/plans`, `/admin/settings`, `/admin/audit` | 🆕 F5/F6 🔒👑🖥 | Panel de administración ([09 §5](09-roles-suscripciones.md#5-panel-de-administración-admin-f5-03)) |
| GET | `/up` | ✅ | Health check de Laravel |

### 2.2 Auth (actuales)
| Método | Ruta | | Descripción |
|--------|------|--|-------------|
| POST | `/login` | ✅ | `{email,password}` → redirect `intended('/')`; error de validación en `email`. **Exento de CSRF hoy (S6, F0-04)** |
| POST | `/register` | ✅ | `{name,email,password}` → **JSON** `{message, user}` + login. Exento de CSRF hoy (S6). F1: redirect como login |
| POST | `/logout` | ✅🔒 | Invalida sesión, regenera token → redirect `/login` |
| POST | `/forgot-password`, `/reset-password`, `/email/verification-notification` | 🆕 F5-02 | Siempre responde igual exista o no el email |

### 2.3 Páginas
| Método | Ruta | | Descripción |
|--------|------|--|-------------|
| POST | `/pages` | ✅🔒 | Crea **o** actualiza (si viene `id`): `{id?, title, slug, canvases, elements?, background?}` → `{message, page}`. **No verifica dueño (S2, F0-01); resetea `status` (D3).** Alias hasta que el front use `/api/pages` |
| POST | `/pages/toggle-status` | ✅🔒 | `{id}` → `{message, page:{id,uuid,status}}` (verifica dueño) |
| GET | `/api/pages` | 🆕 F1-04 🔒 | Mis páginas (resumen, paginado) |
| GET | `/api/pages/{uuid}` | 🆕 F1-04 🔒 | Página propia completa (documento migrado) |
| POST | `/api/pages` | 🆕 F1-04 🔒 | `{title, document}` → `201 {data}` |
| PUT | `/api/pages/{uuid}` | 🆕 F1-04 🔒 | Actualizar (autoguardado del editor) |
| DELETE | `/api/pages/{uuid}` | 🆕 F1-04 🔒 | Borrar → `204` (hoy no existe) |
| POST | `/api/pages/{uuid}/publish` · `/unpublish` · `/archive` | 🆕 F4-04 🔒 | Cambiar estado (reemplaza `toggle-status`) |
| POST | `/api/pages/{uuid}/duplicate` | 🆕 F3 🔒 | Duplicar |
| PATCH | `/api/pages/{uuid}/slug` | 🆕 F4-07 🔒 | `{slug}` → `409 SLUG_TAKEN`; reservados: `admin`, `api`, `q`, `p`, `login`… |
| GET/POST | `/api/pages/{uuid}/versions` · `/versions/{n}/restore` | 🆕 F4-11 🔒 | Historial |
| GET | `/api/pages/{uuid}/qr.png` · `/qr.svg` · `/qr.pdf` | 🆕 F4-05 🔒 | QR generado con `endroid` (estilo por query validada) |
| POST | `/p/{slug}/unlock` | 🆕 F4-10 | `{password}` → acceso en sesión a esa página |

### 2.4 Plantillas
| Método | Ruta | | |
|--------|------|--|--|
| GET | `/templates` | ✅🔒 | JSON `{templates:[{id,name,description,emoji}]}`. F4: mover a `/api/templates` con `?category=&q=`, `is_premium`, `thumbnail_url`, `placeholders` |
| POST | `/pages/from-template/{template}` | ✅🔒 | Crea la página → `{message, page:{id,uuid,title,slug}}`. F4-09: body `{placeholders}` |
| GET | `/api/templates/categories` · `/api/templates/{slug}` | 🆕 F4-08 🔒 | Categorías; detalle con documento (vista previa) |

### 2.5 QR
| Método | Ruta | | |
|--------|------|--|--|
| POST | `/qr/generate` | ✅ | Genera PNG con `endroid` y devuelve `{image_url, text}`. **Público, sin CSRF, acepta `logo_path` (S3/S4) → F0-02** lo protege y deja de acumular archivos |
| GET/POST | `/api/pages/{uuid}/qr-codes` | 🆕 F4-06 🔒 | Listar/crear QR dinámicos |
| PATCH/DELETE | `/api/qr-codes/{code}` | 🆕 F4-06 🔒 | Editar etiqueta/estilo/destino |

### 2.6 Medios
| Método | Ruta | | |
|--------|------|--|--|
| POST | `/api/media` | 🆕 F2-01 🔒 | Multipart `file` → `201 {data:{uuid, url, thumb_url, mime, size}}` (sube a través de Laravel, sin límite de 4.5 MB de serverless) |
| GET | `/api/media?kind=image` | 🆕 F2-01 🔒 | Mis archivos |
| DELETE | `/api/media/{uuid}` | 🆕 F2-01 🔒 | Borrar → `204` |

### 2.7 Analíticas y RSVP
| Método | Ruta | | |
|--------|------|--|--|
| GET | `/api/pages/{uuid}/stats?from=&to=` | 🆕 F7-04 🔒 | Visitas por día, dispositivo, QR |
| POST | `/p/{slug}/visit` | 🆕 F7-03 | Beacon de visita (`throttle`) |
| POST | `/p/{slug}/rsvp` | 🆕 F7-01 | `throttle:5,1` por IP, honeypot |
| GET | `/api/pages/{uuid}/rsvp` · `/rsvp.csv` | 🆕 F7-02 🔒 | Respuestas, export |

### 2.8 Menús
| CRUD | `/api/menus`, `/api/menus/{uuid}/categories`, `/api/menus/{uuid}/items` | 🆕 F8 🔒 | |
|---|---|---|---|
| GET | `/menus/{uuid}.json` | 🆕 F8 | Menú público para renderizar `menu-list` |

### 2.9 Facturación (pagos manuales, [09 §6](09-roles-suscripciones.md#6-pagos))
| Método | Ruta | | |
|--------|------|--|--|
| GET | `/api/billing/plans` | 🆕 F6 | Planes activos con precio (hoy: FREE y DESIGN_PASS $1.00 USD) |
| GET | `/api/billing/payment-instructions` | 🆕 F6 🔒 | Datos bancarios e instrucciones (`app_settings`) |
| POST | `/api/billing/payment-requests` | 🆕 F6 🔒 | `{plan_code:'DESIGN_PASS', page_uuid, method:'TRANSFER'\|'CASH'}` → `201 {data:{uuid, reference_code, amount_cents, currency, status}}` (si ya hay una PENDING para ese diseño, la devuelve con 200) |
| POST | `/api/billing/payment-requests/{uuid}/proof` | 🆕 F6 🔒 | Multipart `file` (imagen o PDF ≤ 5 MB) al disco privado |
| GET | `/api/billing/payment-requests` · `/api/billing/subscriptions` | 🆕 F6 🔒 | Mis solicitudes / pases activos |
| DELETE | `/api/billing/payment-requests/{uuid}` | 🆕 F6 🔒 | Cancelar una PENDING |
| — | `/api/billing/checkout`, `/billing/webhooks/{provider}` | 🔮 F6-08 | Solo con pasarela (webhook excluido de CSRF, verifica firma) |

Admin (👑 `payments:review`): `GET /api/admin/payment-requests?status=PENDING`, `GET /admin/payment-requests/{uuid}/proof`
(redirige a URL firmada temporal), `POST /api/admin/payment-requests/{uuid}/approve`, `POST …/reject` `{reason}`,
`POST /api/admin/payments/cash` `{user_uuid, page_uuid, notes?}`, `GET|PUT /api/admin/settings/payment-instructions` (SUPER_ADMIN).

### 2.10 Admin (👑, F5)
`/api/admin/users`, `/api/admin/users/{uuid}/role|suspend`, `/api/admin/pages`, `/api/admin/pages/{uuid}/unpublish`,
`/api/admin/templates`, `/api/admin/plans`, `/api/admin/audit-logs`, `/api/admin/stats`.

## 3. Errores

Formato único para `api/*` y cualquier petición con `Accept: application/json` (renderer en `bootstrap/app.php`, F1-01):

```json
{ "error": "Mensaje legible (inglés, para logs)", "code": "PLAN_LIMIT_REACHED", "errors": { "email": ["…"] }, "details": { "limit": "publishedPages", "max": 1 } }
```

- El front traduce por `code` en `resources/js/Constants/errors.ts`; `error` es solo un respaldo.
- En pantallas Inertia, los errores de validación llegan como `props.errors` (comportamiento estándar de Inertia) y los
  de dominio como mensaje flash.
- Las excepciones de dominio (`Src\Shared\Domain\Exceptions\DomainException`) definen `errorCode()` y `httpStatus()`.
  Un error inesperado responde `500 INTERNAL_ERROR` **sin** mensaje ni traza (hoy varios controladores devuelven `$e->getMessage()`, D6).

| HTTP | `code` | Cuándo |
|------|--------|--------|
| 400 | `BAD_REQUEST` | JSON mal formado |
| 401 | `UNAUTHENTICATED` | Sin sesión (`AuthenticationException`) |
| 401 | `INVALID_CREDENTIALS` | Login fallido (en pantallas: error de validación en `email`) |
| 401 | `PAGE_PASSWORD_REQUIRED` | Página protegida |
| 402 | `PLAN_LIMIT_REACHED` | Límite numérico del plan |
| 403 | `FEATURE_NOT_IN_PLAN` | Función de otro plan |
| 403 | `FORBIDDEN` | Falta permiso de rol (`AuthorizationException` de una Policy/permiso de admin) |
| 403 | `ACCOUNT_SUSPENDED` | Usuario suspendido |
| 404 | `NOT_FOUND` / `PAGE_NOT_FOUND` / `TEMPLATE_NOT_FOUND` | No existe **o no es tuyo** |
| 409 | `EMAIL_TAKEN` / `SLUG_TAKEN` | Conflicto |
| 409 | `PAGE_ARCHIVED` | Publicar una página archivada |
| 409 | `PAYMENT_NOT_PENDING` | Aprobar/rechazar/adjuntar a una solicitud que ya no está PENDING |
| 409 | `DESIGN_ALREADY_UNLOCKED` | Solicitar pago de un diseño que ya tiene Pase activo |
| 410 | `PAGE_EXPIRED` | Página con `expires_at` pasada |
| 413 | `FILE_TOO_LARGE` / `PAYLOAD_TOO_LARGE` | Tamaño |
| 415 | `UNSUPPORTED_MEDIA_TYPE` | MIME no permitido |
| 419 | `CSRF_TOKEN_MISMATCH` | Token CSRF ausente o vencido (`TokenMismatchException`); el front recarga la página |
| 422 | `VALIDATION_ERROR` | `ValidationException` de un `FormRequest` (con `errors` por campo) |
| 422 | `INVALID_DOCUMENT` | Documento de página inválido (con la ruta del campo en `details.path`) |
| 429 | `RATE_LIMITED` | `throttle` superado |
| 500 | `INTERNAL_ERROR` | Inesperado (nunca filtra mensaje ni traza) |
| 503 | `SERVICE_UNAVAILABLE` | BD caída / modo mantenimiento |
