# ADR-0004 — Arquitectura limpia por módulos en `src/`

**Estado**: Aceptado · **Fecha**: 2026-12-26 (formaliza `ARCHITECTURE.md`)

## Contexto
`ARCHITECTURE.md` ya definía DDD + Clean Architecture con módulos en `src/`, pero el código lo cumple a medias: controladores
con lógica y `try/catch` genérico, `SavePageAction` sin autorización, `TemplateRegistry` con facades en Domain, carpetas
duplicadas. Se agregarán roles, planes, pagos, medios, RSVP, menús y analíticas, y varias IAs escribirán código.

## Decisión
- Módulos verticales `src/<Modulo>/{Domain,Application,Infrastructure}` con las subcarpetas de `ARCHITECTURE.md` más
  `Infrastructure/{Requests,Providers,Policies,Jobs}`.
- Dependencias `Infrastructure → Application → Domain`; **Domain sin `Illuminate\*`, facades, Eloquent ni `App\Models`**.
- Inyección de dependencias con el contenedor de Laravel: cada módulo tiene su `ServiceProvider` (bind de puertos,
  `Gate::policy`) registrado en `bootstrap/providers.php`, y su archivo de rutas cargado en `bootstrap/app.php`.
- Casos de uso `VerboSustantivoAction::execute(DTO)`; errores como `DomainException` con `errorCode()`.
- Regla verificada por un test de arquitectura (F0-08 informe, F1-09 estricto).

Receta en [04](../04-backend-guia.md).

## Alternativas
- Estructura estándar de Laravel (`app/Http`, `app/Models`): más simple, pero mezcla capas y el proyecto ya eligió DDD.
- Módulos con paquetes (`nwidart/laravel-modules`): más magia y dependencia para lo que unas carpetas y providers resuelven.
- Deptrac para verificar capas: buena opción; se empieza con un test PHPUnit propio sin dependencias y se reevalúa.

## Consecuencias
- (+) Actions testeables con repos en memoria; cambiar proveedores (disco, pagos, email) aislado; patrón copiable por IAs.
- (−) Más archivos por funcionalidad (entidad, DTO, Action, repo, modelo, request, resource). Se acepta por consistencia.
- `App\Models\User` sigue en `app/` porque lo requiere el auth de Laravel; el dominio solo maneja `int $userId`.
