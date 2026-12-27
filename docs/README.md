# Documentación de QRCanvas (versión Laravel)

Índice de toda la documentación del proyecto. Si eres una IA, empieza por [`/AGENTS.md`](../AGENTS.md).

> **Contexto**: esta documentación se adaptó el **2026-12-26** a partir de la de la versión Node
> (`../QRCanvasPlatformLc/docs`), cuando el dueño decidió volver a Laravel como versión principal
> ([ADR-0001](adr/0001-monolito-laravel-inertia.md)). Las decisiones de **producto** (planes, pagos manuales, precio,
> dominio) se conservan; las de **tecnología** se reescribieron para Laravel + Inertia.

| # | Documento | Para qué sirve |
|---|-----------|----------------|
| 00 | [Visión de producto](00-vision-producto.md) | Qué construimos, para quién, casos de uso, alcance |
| 01 | [Estado actual](01-estado-actual.md) | Inventario de lo que YA existe y la deuda técnica (incluye fallos de seguridad) |
| 02 | [Roadmap y plan de trabajo](02-roadmap.md) | Fases, tareas con ID, criterios de aceptación |
| 03 | [Arquitectura](03-arquitectura.md) | Vista general, módulos de `src/`, capas, flujo de datos |
| 04 | [Guía backend](04-backend-guia.md) | Receta paso a paso para una funcionalidad (Action, Repository, FormRequest, Resource…) |
| 05 | [Guía frontend](05-frontend-guia.md) | Inertia + Vue por features, stores Pinia, servicios, componentes |
| 06 | [Modelo de datos](06-modelo-datos.md) | Tablas actuales y objetivo, entidades, relaciones |
| 07 | [Especificación del editor](07-editor-especificacion.md) | Documento de página, catálogo de elementos, registro de elementos |
| 08 | [Plantillas](08-plantillas.md) | Sistema de plantillas, categorías, cómo crear una |
| 09 | [Roles y suscripciones](09-roles-suscripciones.md) | Roles (spatie/permission), permisos, planes, límites, pagos manuales |
| 10 | [Rutas y API](10-rutas-api.md) | Pantallas Inertia, endpoints JSON, rutas públicas, formato de errores |
| 11 | [Seguridad](11-seguridad.md) | Sesión, CSRF, autorización, uploads, XSS, rate limit |
| 12 | [Despliegue y configuración](12-despliegue.md) | Local, alwaysdata (hosting decidido), retiro de Render, conexión a la BD, variables de entorno |
| 13 | [Convenciones y reglas](13-convenciones.md) | Nombres, git, PRs, Definition of Done |
| 14 | [Testing y calidad](14-testing-calidad.md) | PHPUnit + Vitest, organización de tests, catálogo por fase, CI |
| 15 | [Diseño visual (UI/UX)](15-diseno-ui.md) | Tokens, componentes base, tono, accesibilidad |
| 16 | [Rediseño del editor](16-rediseno-editor.md) | Diagnóstico del editor actual, nuevo layout, móvil, escalabilidad |
| 17 | [Trabajo con IAs](17-trabajo-con-ias.md) | Claude Code + OpenCode: roles, delegación, revisión ([plantilla](ia/plantilla-instruccion-opencode.md)) |
| 18 | [Herramientas y stack](18-herramientas-stack.md) | Requisitos, extensiones VS Code, paquetes Composer/npm, servicios |
| 19 | [Plan de migraciones](19-migraciones.md) | Historial y orden de migraciones de BD por fase |
| — | [Glosario](glosario.md) | Términos del dominio |
| — | [Bitácora](bitacora/BITACORA.md) | Registro cronológico de cambios y decisiones |
| — | [ADRs](adr/README.md) | Decisiones de arquitectura registradas |
| — | [Preguntas abiertas](preguntas-abiertas.md) | Decisiones de negocio pendientes del dueño |

Documentos previos en la raíz del repo (se mantienen):

| Archivo | Estado |
|---------|--------|
| [`ARCHITECTURE.md`](../ARCHITECTURE.md) | Regla original de arquitectura. Vigente; [03](03-arquitectura.md)/[04](04-backend-guia.md) la amplían. |
| [`TEMPLATES.md`](../TEMPLATES.md) | Describe el sistema de plantillas **actual** (en código). El objetivo está en [08](08-plantillas.md). |
| [`DEPLOY.md`](../DEPLOY.md) | Despliegue en Render con Docker (existente). Resumen y alternativa alwaysdata en [12](12-despliegue.md). |
| [`README.md`](../README.md) | README del proyecto: qué es, instalación y comandos (F0-06). |

## Cómo mantener esta documentación

- **Fuente de verdad**: si cambias un contrato (rutas, esquema, documento de página, permisos), actualiza el doc en el **mismo commit**.
- **Bitácora**: una entrada por cada sesión de trabajo/tarea (plantilla en [bitacora/PLANTILLA.md](bitacora/PLANTILLA.md)).
- **ADR**: una por cada decisión estructural (paquete importante, cambio de capa, proveedor externo).
- **Roadmap**: marca `[x]` la tarea terminada y agrega el hash del commit.
