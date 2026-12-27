# ADRs — Registro de decisiones de arquitectura

Un ADR documenta **una** decisión estructural: contexto, decisión, alternativas, consecuencias. Son inmutables: si una
decisión cambia, se escribe un ADR nuevo que **reemplaza** al anterior (y se marca el viejo como `Reemplazado por ADR-XXXX`).

> Numeración propia de este repo (versión Laravel). Los ADR de la versión Node (`../QRCanvasPlatformLc/docs/adr`) no aplican
> aquí salvo donde se indica que una decisión de producto se hereda.

| # | Título | Estado |
|---|--------|--------|
| [0001](0001-monolito-laravel-inertia.md) | Monolito Laravel + Inertia + Vue (volver desde la versión Node) | Aceptado |
| [0002](0002-postgresql-en-todos-los-entornos.md) | PostgreSQL en todos los entornos | Aceptado |
| [0003](0003-sesion-laravel-y-csrf.md) | Sesión de Laravel con cookie + CSRF (sin JWT) | Aceptado |
| [0004](0004-arquitectura-limpia-modulos-src.md) | Arquitectura limpia por módulos en `src/` | Aceptado |
| [0005](0005-documento-de-pagina-versionado.md) | Documento de página JSON versionado, validado en PHP, fixtures compartidas | Aceptado |
| [0006](0006-medios-con-medialibrary.md) | Archivos con `spatie/laravel-medialibrary` en disco persistente | Aceptado |
| [0007](0007-roles-spatie-y-entitlements-propios.md) | Roles con `spatie/laravel-permission`; entitlements propios | Aceptado |
| [0008](0008-pagos-manuales-y-puerto-de-pasarela.md) | Pagos manuales detrás de un puerto `PaymentGateway` | Aceptado |
| [0009](0009-tarjetas-mobile-first.md) | Tarjetas mobile-first por defecto | Aceptado |
| [0010](0010-qr-dinamico-y-generacion-propia.md) | QR dinámico `/q/{code}` y generación propia (sin quickchart.io) | Aceptado |
| [0011](0011-hosting-alwaysdata.md) | Hosting en alwaysdata | Aceptado (P13) |
| [0012](0012-bd-produccion-de-la-version-node.md) | BD de producción: la de la versión Node (Supabase), adoptada por Laravel | Aceptado (P15) |

Plantilla para uno nuevo: copiar cualquiera y mantener las secciones **Contexto · Decisión · Alternativas · Consecuencias**.
