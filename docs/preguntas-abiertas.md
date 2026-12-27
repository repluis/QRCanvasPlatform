# Preguntas abiertas (decisiones del dueño del producto)

> Una IA **no** debe decidir estas cuestiones por su cuenta. Si una tarea depende de una pregunta abierta, se pregunta
> al usuario. Al decidirse, mover a "Decididas" con fecha y registrar en la bitácora.

## Pendientes

| # | Pregunta | Bloquea | Opciones / recomendación |
|---|----------|---------|--------------------------|
| P2b | Precio definitivo del Pase de diseño y de Pro/Negocio | Venta de Pro/Negocio | Hoy provisional: $1.00 USD por diseño |
| P2c | ¿El Pase de diseño vence? ¿Cuánto dura? | F6-07 | Sugerido: sin vencimiento mientras cueste $1 |
| P3b | Dominio definitivo (cuando el proyecto crezca) | Imprimir QR reales, F4-07, emails | Mientras no exista, los QR generados son **solo de prueba** (ver [12](12-despliegue.md)) |
| P4 | ¿Se ofrece prueba gratis de Pro (7 días)? | Venta de Pro | Recomendado: sí, sin tarjeta, una vez por usuario |
| P5 | ¿Idiomas de la app al lanzar? | F9-01 | Recomendado: solo español, preparado para i18n |
| P6 | ¿Login social (Google)? | F5 | Recomendado: sí en F5 (`laravel/socialite`), reduce fricción |
| P7 | ¿Las páginas Free expiran (ej. 60 días tras el evento)? | F6 | Recomendado: no expiran, pero 1 sola publicada |
| P8 | ¿Banco de imágenes/stickers propio o API externa (Unsplash/Pexels)? | F3 | API externa con atribución es más rápido |
| P9 | Términos y condiciones / política de privacidad | Antes de cobrar | Necesario aun con pagos manuales |
| P10 | ¿Correo del remitente y soporte? | F5-02 | Requiere dominio (P3b); alwaysdata incluye SMTP |
| P11 | Datos bancarios para transferencias (banco, titular, cuenta) | F6-06 | Se cargan en `/admin` → Datos de cobro; nunca en el código |
| P12 | ¿Pasarela de pago futura y país de facturación? | F6-08 | Stripe / PayPhone / PagoPlux / Mercado Pago, cuando el proyecto crezca |
| P15b | La BD de la versión Node (decidida en P15) ¿**sigue en Supabase** o se **muda al PostgreSQL de alwaysdata**? | F0-13, F0-14 | Recomendado: **mudarla a alwaysdata** (un solo proveedor, menor latencia; el plan gratuito de Supabase pausa proyectos inactivos). Si sigue en Supabase: conectar por el *pooler* en modo sesión (puerto 5432, IPv4) con `sslmode=require` |
| P16 | ¿Qué son los módulos `Campaigns` y `Domains` (carpetas vacías en `src/`)? | — | `Domains` = dominios personalizados (F9-07). `Campaigns`: sin definir → borrar la carpeta o describir su propósito |

## Decididas

| # | Decisión | Fecha |
|---|----------|-------|
| — | Roles + suscripciones como ejes separados | 2026-12-08 (versión Node) |
| P1 | **Pagos solo manuales**: transferencia o efectivo, aprobados por un admin. Sin pasarela activa por ahora ([ADR-0008](adr/0008-pagos-manuales-y-puerto-de-pasarela.md)) | 2026-12-09 (versión Node) |
| P2 | **Moneda USD; $1.00 por diseño** (Pase de diseño), provisional. Pro/Negocio sin precio, no se venden aún | 2026-12-09 (versión Node) |
| P3 | **Sin dominio por ahora**: pruebas; el dominio se define si el proyecto crece | 2026-12-09 (versión Node) |
| P0 | **Volver a Laravel** (este repo) como versión principal; la versión Node deja de ser la principal ([ADR-0001](adr/0001-monolito-laravel-inertia.md)) | 2026-12-26 |
| P13 | **Hosting: alwaysdata**. Render se retira tras el primer despliegue exitoso ([ADR-0011](adr/0011-hosting-alwaysdata.md), F0-14) | 2026-12-26 |
| P14 | **Versión Node archivada** (solo lectura); se **porta el layout nuevo del editor** (F3-03a de la versión Node) en F3-03 | 2026-12-26 |
| P15 | **Se conserva la BD de la versión Node** (Supabase); Laravel la adopta en F0-13. La de Render se respalda y archiva ([ADR-0012](adr/0012-bd-produccion-de-la-version-node.md)) | 2026-12-26 |
