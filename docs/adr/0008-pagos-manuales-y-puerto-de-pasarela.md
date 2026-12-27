# ADR-0008 — Pagos manuales detrás de un puerto `PaymentGateway`

**Estado**: Aceptado · **Fecha**: 2026-12-26 · Decisión de producto heredada de la versión Node (2026-12-09, P1/P2)

## Contexto
El dueño decidió que, por ahora, los cobros serán locales: **transferencia bancaria o efectivo**, con precio provisional de
**$1.00 USD por diseño** (Pase de diseño). No hay dominio ni entidad para contratar una pasarela. Más adelante se querrá
Stripe / PayPhone / PagoPlux / Mercado Pago según el país.

## Decisión
- El módulo `Billing` define el puerto `PaymentGateway` (checkout, parseo de webhook). Hoy existe **un solo adaptador**,
  `ManualPaymentGateway`, cuyo "checkout" crea una `payment_request` `PENDING` con código de referencia `QRC-XXXXX`.
- El usuario sube un comprobante (disco privado, medialibrary) o elige "pagaré en efectivo"; un **ADMIN aprueba o rechaza**
  (motivo obligatorio). El efectivo lo registra el admin directamente.
- La aprobación crea una `subscription` `DESIGN_PASS` con `provider = MANUAL` y `page_id`. **Nada se activa sin aprobación.**
- Precios en `plans` y datos bancarios en `app_settings`, editables sin deploy. Montos en centavos.
- Toda aprobación/rechazo escribe `audit_logs`.
- Con una pasarela futura (F6-08): nuevo adaptador + webhooks firmados e idempotentes en `payment_events`; la suscripción se
  activa solo por webhook verificado.

## Alternativas
- Activar una pasarela ya: requiere entidad, dominio y contratos que no existen.
- Cambiar el plan "a mano" en la BD: sin trazabilidad.

## Consecuencias
- (+) Se puede cobrar desde el primer día sin integraciones; todo queda auditado; entitlements independientes de cómo se pagó.
- (−) Trabajo manual del admin y demora ("Pago en revisión").
- Ver [09 §6](../09-roles-suscripciones.md). Tareas F6-01…F6-08.
