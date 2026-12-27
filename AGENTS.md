# AGENTS.md — Instrucciones para cualquier IA (y humano) que trabaje en este repo

> Este archivo es el **punto de entrada obligatorio**. Léelo completo antes de tocar código.
> Aplica a Claude, OpenCode, Copilot, Cursor, Codex, Gemini o cualquier otro agente.

## 1. Qué es este proyecto (en 5 líneas)

**QRCanvas** es una plataforma web donde un usuario elige una **plantilla** (invitación de cumpleaños,
propuesta de matrimonio/noviazgo, graduación, menú de restaurante…), la personaliza en un **editor visual**
(texto, imágenes, formas, carrusel, botones de navegación…), la **publica** y obtiene un **código QR**. Quien escanea
el QR ve la página pública en su celular. Habrá **roles** (usuario, admin) y **planes** (Free / Pase de diseño / Pro / Negocio).

Stack: **Laravel 13 (PHP 8.3+)** con arquitectura limpia por módulos en `src/` · **Inertia 3 + Vue 3 + Vite 8 + Tailwind 4**
(frontend en `resources/js/`) · **PostgreSQL** · `spatie/laravel-permission`, `spatie/laravel-medialibrary`, `endroid/qr-code`.

> Existe una reescritura hermana en Node (`../QRCanvasPlatformLc`, Vue + Express + Prisma). El **2026-12-26** el dueño
> decidió **volver a esta versión Laravel** como la principal ([ADR-0001](docs/adr/0001-monolito-laravel-inertia.md)).
> La versión Node queda **archivada** (solo lectura; de ella se porta el layout nuevo del editor). Hosting: **alwaysdata**
> ([ADR-0011](docs/adr/0011-hosting-alwaysdata.md)). BD de producción: la de la versión Node, adoptada por Laravel
> ([ADR-0012](docs/adr/0012-bd-produccion-de-la-version-node.md)).

## 2. Orden de lectura obligatorio

1. `AGENTS.md` (este archivo)
2. [`docs/README.md`](docs/README.md) — índice de toda la documentación
3. [`docs/01-estado-actual.md`](docs/01-estado-actual.md) — qué existe HOY y qué es deuda técnica
4. [`docs/02-roadmap.md`](docs/02-roadmap.md) — fases y tareas; **toma tu tarea de aquí**
5. El documento específico del área que vas a tocar (arquitectura, editor, rutas, datos, etc.)
6. Las últimas entradas de [`docs/bitacora/BITACORA.md`](docs/bitacora/BITACORA.md)

`ARCHITECTURE.md` (raíz) es la regla original de arquitectura; [`docs/03`](docs/03-arquitectura.md) y
[`docs/04`](docs/04-backend-guia.md) la amplían con la receta concreta. Si se contradicen, manda `docs/`.

## 3. Reglas de oro (no negociables)

1. **Sigue el patrón existente.** Antes de crear algo, busca cómo se hizo algo parecido y cópialo.
   Si el patrón documentado (docs/03, 04, 05) y el código difieren, **manda la documentación** para código
   nuevo; el código viejo se migra en su tarea del roadmap.
2. **Backend = arquitectura limpia por módulos** en `src/<Modulo>/{Domain,Application,Infrastructure}`.
   Dependencias: `Infrastructure → Application → Domain`. **El dominio nunca importa `Illuminate\*`, Eloquent ni facades.**
   Ver [docs/03](docs/03-arquitectura.md) y [docs/04](docs/04-backend-guia.md).
3. **Controladores delgados**: validan con un `FormRequest`, llaman a **una** `Action` y devuelven un `Resource` o
   `Inertia::render`. Nada de reglas de negocio ni Eloquent en controladores, modelos, requests o componentes `.vue`.
4. **Frontend = por features** en `resources/js/Pages/<Feature>/{Views,Components,Composables,Services,Stores,Types}`.
   HTTP solo en `Services/`. Los elementos del editor siguen el **registro de elementos** ([docs/07](docs/07-editor-especificacion.md)).
5. **Toda entrada externa se valida** (`FormRequest` en el back; el documento de página con su validador de dominio).
6. **Autorización y límites de plan se verifican en el BACKEND** (Policy + Action). El frontend solo los refleja.
   Recurso ajeno → **404** (no revelar que existe).
7. **Nunca** guardes secretos en el repo ni los imprimas en logs. La sesión es la de Laravel (cookie `httpOnly` + CSRF).
8. **Cambios de base de datos solo con migraciones** (`php artisan make:migration`). Base de datos: **PostgreSQL** en
   todos los entornos ([ADR-0002](docs/adr/0002-postgresql-en-todos-los-entornos.md)).
9. **Compatibilidad del documento de página**: cambiar la forma del JSON de una página exige subir `schemaVersion`
   y escribir un migrador ([docs/07 §6](docs/07-editor-especificacion.md)).
10. **No rompas URLs públicas**: los QR ya impresos apuntan a `/page?uuid=…`. Esa ruta debe funcionar **siempre**.
11. **Cada cambio termina con**: Pint, Larastan y tests en verde, build del front OK, entrada en la bitácora,
    tarea marcada en el roadmap y documentación actualizada si cambió un contrato.

## 4. Idioma y nombres

- **Código** (clases, variables, archivos, tablas, rutas, commits): **inglés**.
- **Documentación, bitácora y textos visibles al usuario final**: **español**.
- PHP: `PascalCase.php`, una clase por archivo; casos de uso `VerboSustantivoAction` con `execute()`.
  Vue: `PascalCase.vue`; JS/TS: `camelCase`. Detalle en [docs/13-convenciones.md](docs/13-convenciones.md).

## 5. Comandos

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate      # configurar DB_* de PostgreSQL
php artisan migrate
composer dev           # servidor + cola + logs (pail) + Vite, todo junto
composer test          # PHPUnit
./vendor/bin/pint      # aplicar formato PHP
composer lint          # pint --test (desde F0-07)
composer analyse       # Larastan (desde F0-07)
npm run build          # build de Vite
npm run test:js        # Vitest (desde F0-09)
npm run typecheck      # vue-tsc (desde F0-09)
```

Detalle de entorno local y despliegue en [docs/12-despliegue.md](docs/12-despliegue.md).

## 6. Flujo de trabajo de un agente

1. Elige **una** tarea del roadmap (`ID` tipo `F2-03`). No mezcles tareas.
2. Lee los documentos que la tarea referencia.
3. Si una decisión no está documentada y es de producto/negocio → **pregunta al usuario**
   ([preguntas abiertas](docs/preguntas-abiertas.md)); si es técnica y menor → decide siguiendo el patrón y regístrala en
   la bitácora; si es técnica y estructural → escribe un ADR en `docs/adr/`.
4. Implementa en pasos pequeños, en una rama propia. Commits con Conventional Commits (`feat(pages): …`).
5. Verifica (Pint, Larastan, tests, build, prueba manual del flujo).
6. Actualiza: roadmap (`[x]` + hash), bitácora (entrada nueva arriba), docs afectados.

## 7. Qué NO hacer

- No poner lógica de negocio en controladores, modelos Eloquent, `FormRequest`, `Resource` ni componentes `.vue`.
- No usar Eloquent ni facades dentro de `src/*/Domain/`.
- No guardar imágenes/audio/video como base64 dentro del JSON de la página en código nuevo: usa el módulo `Media` ([docs/06](docs/06-modelo-datos.md)).
- No usar servicios externos para generar QR (p. ej. `quickchart.io`) en código nuevo: QR en cliente o con `endroid/qr-code` ([ADR-0010](docs/adr/0010-qr-dinamico-y-generacion-propia.md)).
- No agregar dependencias (Composer o npm) sin justificarlo en la bitácora y en [docs/18](docs/18-herramientas-stack.md).
- No usar `alert()`/`confirm()` nativos, `console.log` de depuración ni `v-html` con contenido del usuario.
- No crear archivos en las carpetas de módulos vacíos (`Campaigns`, `Domains`) sin una tarea del roadmap que lo pida.
