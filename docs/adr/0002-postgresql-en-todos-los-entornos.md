# ADR-0002 — PostgreSQL en todos los entornos

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
`.env.example` y `phpunit.xml` usan SQLite, pero las migraciones existentes ejecutan `CREATE EXTENSION pgcrypto` y
`gen_random_uuid()`, que solo existen en PostgreSQL: la instalación local y los tests fallan. Producción (Render) ya usa PostgreSQL.

## Decisión
PostgreSQL (16) en local, tests y producción. Tests contra una BD cuyo nombre termina en `_test`, protegida por una guarda
en `TestCase` ([14](../14-testing-calidad.md)). Se aprovecha `jsonb`, índices parciales y `gen_random_uuid()`.

## Alternativas
- Hacer las migraciones portables (UUID desde PHP) y usar SQLite en tests: tests más rápidos, pero el comportamiento de
  `json`/índices difiere del de producción y oculta errores.
- MySQL/MariaDB: alwaysdata lo ofrece, pero ya hay datos y migraciones en PostgreSQL.

## Consecuencias
- (+) Mismo motor en todas partes; se pueden usar funciones de Postgres sin miedo.
- (−) Desarrollo local necesita Postgres (Docker, instalación nativa o Herd/Laragon con Postgres); CI usa el servicio `postgres:16`.
- Tareas: F0-05 (`.env.example`), F0-08 (`phpunit.xml`).
