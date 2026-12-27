# 09 — Roles, permisos y suscripciones

Dos ejes **independientes**:
- **Rol** = qué puede administrar en la plataforma (autorización).
- **Plan** = qué funciones y cuánta capacidad tiene como cliente (entitlements).

Un `ADMIN` puede estar en plan Free; un usuario Negocio no es admin. Decisión técnica en
[ADR-0007](adr/0007-roles-spatie-y-entitlements-propios.md): roles con `spatie/laravel-permission`, planes con un servicio propio.

> **Hoy no existe nada de esto** (deuda D14): `spatie/laravel-permission` está en `composer.json` pero sin migración
> publicada ni uso. Se implementa en F5 (roles) y F6 (planes y pagos).

## 1. Principios

1. Toda verificación ocurre en el **backend** (Policy + Action). El frontend solo muestra candados.
2. Denegar por defecto: si una acción no está en la matriz, no se permite.
3. Permisos como **acciones con nombre** (`pages:moderate`), no `if ($user->hasRole('ADMIN'))` repartidos por el código.
4. Bajar de plan **nunca borra datos**.

## 2. Roles

### 2.1 Roles de plataforma
| Rol | Descripción |
|-----|-------------|
| `USER` | Cliente normal. Gestiona solo sus recursos. Se asigna al registrarse. |
| `ADMIN` | Soporte/moderación: ve usuarios, despublica páginas, gestiona plantillas, aprueba pagos. |
| `SUPER_ADMIN` | Todo lo anterior + planes/precios, cambiar roles, datos de cobro, ver facturación. |

### 2.2 Matriz de permisos
| Permiso | USER | ADMIN | SUPER_ADMIN |
|---------|:----:|:-----:|:-----------:|
| `pages:*` sobre páginas propias (Policy de dueño, no permiso) | ✅ | ✅ | ✅ |
| `pages:moderate` (despublicar ajenas, ver reportes) | | ✅ | ✅ |
| `users:read` | | ✅ | ✅ |
| `users:suspend` | | ✅ | ✅ |
| `users:change-role` | | | ✅ |
| `templates:manage` | | ✅ | ✅ |
| `payments:review` (aprobar/rechazar, registrar efectivo) | | ✅ | ✅ |
| `plans:manage` | | | ✅ |
| `settings:payment-instructions` | | | ✅ |
| `billing:read-all` | | | ✅ |
| `audit:read` | | ✅ | ✅ |

### 2.3 Implementación (F5-01)

| Pieza | Dónde |
|-------|-------|
| Migración de spatie (`roles`, `permissions`, `model_has_roles`…) | `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"` → migración propia ([19](19-migraciones.md)) |
| Constantes de roles y permisos | `src/Roles/Domain/ValueObjects/{Role,Permission}.php` (enums PHP respaldados por string) |
| Matriz rol → permisos (versionada en código, testeada) | `src/Roles/Domain/Policies/PermissionMatrix.php`; `RolesAndPermissionsSeeder` la aplica con `syncPermissions` |
| `HasRoles` en el modelo de usuario | `app/Models/User.php` (el modelo Eloquent; el dominio no lo ve) |
| SUPER_ADMIN pasa todo | `Gate::before(fn ($user) => $user->hasRole('SUPER_ADMIN') ? true : null)` en `RolesServiceProvider` |
| Rutas de admin | middleware `role:ADMIN|SUPER_ADMIN` y `permission:payments:review` (alias de spatie en `bootstrap/app.php`) |
| Recursos propios | `PagePolicy` (`view`, `update`, `delete` → dueño); en la Action, `Page::assertOwnedBy()` (ajeno → 404) |
| Front | `HandleInertiaRequests::share()` agrega `auth.roles` y `auth.permissions`; composable `usePermissions().can('pages:moderate')` |

Nombres con `:` funcionan en spatie (son strings). En los tests: test tabular de la matriz completa rol × permiso.

### 2.4 Roles de organización (F8-05, futuro)
Para restaurantes con varios empleados: `organizations` + `memberships(role: OWNER|EDITOR|VIEWER)`. Las páginas
pasan a tener `owner_type: USER|ORG`. El plan Negocio se asocia a la organización. Spatie soporta "teams" si se necesita.

## 3. Planes

> **Decisión 2026-12-09** (preguntas abiertas P2, heredada de la versión Node): moneda **USD**; precio **provisional de
> $1.00 por diseño** (Pase de diseño). Pro y Negocio quedan definidos en límites, pero su precio está **por definir** y no
> se venden todavía. Los precios viven en la tabla `plans` (editable por SUPER_ADMIN), nunca en el código.

| | **Free** | **Pase de diseño** (pago único, por página) | **Pro** (mensual/anual) | **Negocio** (mensual/anual) |
|---|---|---|---|---|
| Precio | $0 | **$1.00 USD por diseño** (provisional) | Por definir (no a la venta aún) | Por definir (no a la venta aún) |
| Disponible al lanzar | ✅ | ✅ | ❌ | ❌ |
| Páginas activas (publicadas) | 1 | +1 página Pro | 20 | 100 |
| Borradores | 3 | — | ilimitados | ilimitados |
| Tarjetas por página | 5 | 20 | 20 | 50 |
| Almacenamiento | 50 MB | 500 MB | 2 GB | 10 GB |
| Tamaño máx. por archivo | 5 MB (solo imagen) | 50 MB | 50 MB | 100 MB |
| Plantillas premium | ❌ | ✅ | ✅ | ✅ |
| Música / video / galería | ❌ | ✅ | ✅ | ✅ |
| RSVP y libro de firmas | ❌ (solo botón WhatsApp) | ✅ | ✅ | ✅ |
| Marca de agua | Sí | No | No | No |
| QR personalizado (colores/logo) | Colores | ✅ | ✅ | ✅ |
| QR dinámico (`/q/{code}`) | ❌ | ✅ | ✅ | ✅ |
| Múltiples QR por página | ❌ | ❌ | 3 | ilimitados |
| Estadísticas | Total de visitas | Completas | Completas | Completas + por QR + export |
| Historial de versiones | ❌ | 5 | 10 | 50 |
| Contraseña / expiración | ❌ | ✅ | ✅ | ✅ |
| Menú de restaurante (`menu-list`, `hours`) | ❌ | ❌ | ❌ | ✅ |
| Equipo (organización) | ❌ | ❌ | ❌ | hasta 5 miembros |
| Slug personalizado | ❌ (aleatorio) | ✅ | ✅ | ✅ |
| Dominio propio | ❌ | ❌ | ❌ | (futuro) |

## 4. Entitlements (implementación, F6-02)

`plans.limits` (JSON) y `plans.features` (JSON array) se validan al leer con **value objects PHP** del módulo `Billing`:

```php
// src/Billing/Domain/ValueObjects/PlanLimits.php
final class PlanLimits
{
    public function __construct(
        public readonly int $publishedPages,
        public readonly ?int $draftPages,      // null = ilimitado
        public readonly int $cardsPerPage,
        public readonly int $storageBytes,
        public readonly int $maxFileBytes,
        public readonly int $versions,
        public readonly int $qrCodesPerPage,
        public readonly int $members,
    ) {}

    public static function fromArray(array $raw): self { /* valida tipos y rangos; si falta algo → excepción */ }
}

// src/Billing/Domain/ValueObjects/Feature.php
enum Feature: string {
    case PremiumTemplates = 'premium-templates'; case MediaAudio = 'media-audio'; case MediaVideo = 'media-video';
    case Gallery = 'gallery'; case Rsvp = 'rsvp'; case NoWatermark = 'no-watermark'; case QrStyle = 'qr-style';
    case QrDynamic = 'qr-dynamic'; case AnalyticsFull = 'analytics-full'; case PagePassword = 'page-password';
    case CustomSlug = 'custom-slug'; case Menus = 'menus'; case Teams = 'teams';
}
```

El módulo `Billing` expone un contrato que consumen las Actions de otros módulos (inyectado por el contenedor):

```php
// src/Billing/Domain/Contracts/EntitlementCheckerInterface.php
interface EntitlementCheckerInterface
{
    public function getFor(int $userId, ?int $pageId = null): Entitlements;          // plan efectivo + uso actual
    public function assertFeature(int $userId, Feature $feature, ?int $pageId = null): void; // → FeatureNotInPlanException (403, FEATURE_NOT_IN_PLAN)
    public function assertLimit(int $userId, string $limit, int $next, ?int $pageId = null): void; // → PlanLimitReachedException (402, PLAN_LIMIT_REACHED)
}
```

Implementación: `src/Billing/Application/Services/EntitlementService.php`. Excepciones en `src/Shared/Domain/Exceptions/`
(F1-01), mapeadas a JSON por el renderer de `bootstrap/app.php` ([10 §3](10-rutas-api.md#3-errores)).

**Plan efectivo** = suscripción `ACTIVE|TRIALING` (o `PAST_DUE` dentro de 7 días de gracia) → su plan; si no, `FREE`.
Un **Pase de diseño** eleva a Pro solo la página asociada (`subscriptions.page_id`), por eso los métodos reciben `?int $pageId`.

Dónde se verifica (mínimo):
| Action | Verificación |
|--------|--------------|
| `CreatePageAction`, `CreatePageFromTemplateAction` | `draftPages`; `premium-templates` si aplica |
| `PublishPageAction` | `publishedPages` |
| `UpdatePageAction` | `cardsPerPage`; features de los elementos usados (`featuresUsedIn(document)`, [07 §6](07-editor-especificacion.md)) |
| `UploadMediaAction` | `maxFileBytes`, `storageBytes`, `media-audio`/`media-video` según MIME |
| `CreateQrCodeAction` | `qr-dynamic`, `qrCodesPerPage` |
| `SetPagePasswordAction` | `page-password` |

Frontend: `HandleInertiaRequests::share()` expone `entitlements` (carga diferida con `Inertia::lazy`/closure para no
consultarlo en cada request innecesariamente) → composable `useEntitlements().has('rsvp')`, `.remaining('publishedPages')`.
Errores `PLAN_LIMIT_REACHED` / `FEATURE_NOT_IN_PLAN` abren el modal de mejora (nunca un toast genérico).

## 5. Panel de administración (`/admin`, F5-03)

Pantallas Inertia bajo `resources/js/Pages/Admin/`, rutas con `role:ADMIN|SUPER_ADMIN`.

| Sección | Funciones | Permiso |
|---------|-----------|---------|
| Resumen | Usuarios nuevos, páginas publicadas, pagos del mes, escaneos | `audit:read` |
| Usuarios | Buscar, ver detalle (plan, páginas), suspender, cambiar rol, regalar plan | `users:read`, `users:suspend`, `users:change-role` |
| Páginas | Buscar, ver reportes de abuso, despublicar con motivo | `pages:moderate` |
| Plantillas | CRUD, ordenar, marcar premium, publicar | `templates:manage` |
| **Pagos** | Bandeja de solicitudes manuales: ver comprobante, aprobar/rechazar con motivo, registrar efectivo (ver §6) | `payments:review` |
| Planes | Editar límites/precios | `plans:manage` |
| Datos de cobro | Cuentas bancarias e instrucciones que ve el usuario al pagar | `settings:payment-instructions` |
| Auditoría | Registro de acciones administrativas | `audit:read` |

Toda acción del panel escribe en `audit_logs` (F5-04) desde la Action correspondiente (`AuditLoggerInterface`).

## 6. Pagos

> **Decisión 2026-12-09** (preguntas abiertas P1, [ADR-0008](adr/0008-pagos-manuales-y-puerto-de-pasarela.md)): por ahora
> **solo pagos locales manuales** — **transferencia bancaria** o **efectivo** —, verificados y aprobados por un administrador.
> **No hay pasarela de pago activa.**

### 6.1 Flujo de pago manual

```
Usuario                                   Sistema                                 Admin
───────                                   ───────                                 ─────
Toca 🔒 / "Desbloquear este diseño" ──►  Crea payment_request PENDING
                                          (monto $1.00, código de referencia
                                           QRC-7F3K2, page_id)
                                    ◄──  Muestra datos bancarios + monto +
                                          referencia + "Subir comprobante"
Transfiere y sube foto/PDF del
comprobante (o elige "Pagaré en
efectivo")                          ──►  Guarda comprobante (medialibrary,   ──►  Aparece en /admin/pagos
                                          disco privado)                          Revisa monto, referencia, comprobante
                                          ◄── Aprobar ─────────────────────────────┤
                                          Crea subscription DESIGN_PASS            │
                                          (provider MANUAL, page_id) y             │
                                          notifica al usuario                      │
                                          ◄── Rechazar (motivo obligatorio) ───────┘
                                          Notifica con el motivo; el usuario
                                          puede subir otro comprobante
```

- **Efectivo**: el admin crea y aprueba el pago desde `/admin/pagos` ("Registrar pago en efectivo"), eligiendo usuario y
  diseño; queda con `method = CASH` y su id como `reviewed_by`.
- **Código de referencia** único por solicitud (`QRC-` + 5 caracteres) que el usuario pone en el concepto de la transferencia.
- **Una solicitud `PENDING` por diseño** a la vez (índice único parcial en PostgreSQL); si ya existe, se muestra esa.
- Mientras está `PENDING` el diseño sigue con límites Free (el usuario ve "Pago en revisión").
- Notificaciones: aviso dentro de la app (tabla `notifications` de Laravel) y email cuando exista F5-02 (`Notification` encolada).
- Toda aprobación/rechazo escribe `audit_logs` (`payment.approved`, `payment.rejected`).
- **Comprobantes**: colección `proof` de medialibrary sobre `PaymentRequestModel` en un **disco privado** (`local`, fuera de
  `public/`). Se sirven por un controlador que verifica dueño o `payments:review` y redirige a una
  `URL::temporarySignedRoute` de 5 minutos. Nunca un enlace público.

Actions (F6-03): `RequestManualPaymentAction`, `AttachPaymentProofAction`, `ApprovePaymentAction` (idempotente),
`RejectPaymentAction`, `RegisterCashPaymentAction`, todas en `src/Billing/Application/Actions/`, en transacción.

### 6.2 Datos de cobro
Cuentas bancarias, titular, identificación e instrucciones se guardan en `app_settings` (clave `payment.instructions`,
JSON validado con un value object), editables por SUPER_ADMIN (módulo `Settings`). **No** van en el código ni en `.env`.

### 6.3 Pasarela futura (no activa)
Se mantiene el puerto `PaymentGatewayInterface` (`src/Billing/Domain/Contracts/`) para conectar más adelante Stripe /
PayPhone / PagoPlux / Mercado Pago sin cambiar entitlements ni planes. Hoy hay un único adaptador `ManualPaymentGateway`
cuyo "checkout" es crear la `payment_request`. Con pasarela: webhooks firmados e idempotentes en `payment_events`
(ruta excluida de CSRF solo para ese endpoint), activación solo por webhook (F6-08).

## 7. Ciclo de vida y degradación

**Hoy (pagos manuales, Pase de diseño):**
```
FREE ──solicitud──► payment_request PENDING ──admin aprueba──► DESIGN_PASS ACTIVE (esa página) ──vence?──► EXPIRED → FREE
                                         └──admin rechaza──► REJECTED (puede reintentar)
```
Duración del Pase de diseño: **por definir** (P2c; sugerido: sin vencimiento mientras el precio sea $1). Si se define,
un comando `billing:expire-subscriptions` programado a diario en `routes/console.php`
(`Schedule::command(...)->daily()`) marca `EXPIRED` las vencidas. En el hosting, una tarea programada ejecuta
`php artisan schedule:run` cada minuto ([12](12-despliegue.md)).

**Futuro (suscripciones con pasarela):**
```
FREE ──checkout──► TRIALING? ──► ACTIVE ──fallo de pago──► PAST_DUE (gracia 7 días) ──► EXPIRED → FREE
                                   │
                                   └─cancelar──► ACTIVE con cancel_at_period_end ──fin de periodo──► CANCELED → FREE
```
Al volver a Free:
- Las páginas publicadas por encima del límite pasan a `DRAFT`, **las más antiguas primero**, avisando por email; el usuario puede elegir cuáles mantener.
- Elementos premium se **ocultan** en la página pública (no se borran); al re-suscribirse reaparecen.
- Archivos por encima de la cuota se conservan pero no se pueden subir nuevos.
- Vuelve la marca de agua.
