# ADR-0007 — Roles con `spatie/laravel-permission`; entitlements propios

**Estado**: Aceptado · **Fecha**: 2026-12-26 (el principio "rol y plan son ejes separados" viene de la versión Node, 2026-12-08)

## Contexto
Se necesitan dos ejes independientes: **rol** (qué puede administrar en la plataforma) y **plan** (qué funciones y capacidad
tiene como cliente). `spatie/laravel-permission` está instalado pero sin migración ni uso.

## Decisión
- **Roles y permisos** con `spatie/laravel-permission`: roles `USER`, `ADMIN`, `SUPER_ADMIN`; permisos con nombre
  `recurso:accion` (`pages:moderate`, `users:change-role`…). `Gate::before` concede todo a `SUPER_ADMIN`.
  Catálogo y matriz en código (seeder idempotente versionado), no editables desde la UI.
- **Autorización sobre recursos** con Policies de Laravel (`Infrastructure/Policies`) + reglas puras en la entidad.
- **Planes/entitlements** en un servicio propio del módulo `Billing` (`EntitlementChecker`: `getFor`, `assertFeature`,
  `assertLimit`), leyendo `plans.limits`/`features` de la BD. No se modelan planes como roles.
- Roles, permisos y entitlements se comparten con el front por las props de Inertia solo para mostrar UI.

## Alternativas
- Columna `role` en `users` + matriz propia (versión Node): suficiente, pero el paquete ya está instalado y trae middleware
  `role:`/`permission:`, caché y directivas.
- Planes como roles de spatie: mezcla los dos ejes y no expresa límites numéricos.

## Consecuencias
- (+) Middleware y `can()` estándar; tests tabulares rol × permiso simples.
- (−) Cinco tablas más; caché de permisos que hay que limpiar tras sembrar (`permission:cache-reset`).
- Ver [09](../09-roles-suscripciones.md). Tarea F5-01.
