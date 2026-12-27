# 13 — Convenciones y reglas

## 1. Nombres

| Qué | Convención | Ejemplo |
|-----|------------|---------|
| Módulos de `src/` | PascalCase, sustantivo | `src/Pages/`, `src/Billing/` |
| Clases PHP | PascalCase, **una por archivo** | `Page.php`, `PageRepository.php` |
| Casos de uso | `VerboSustantivoAction` con `execute()` | `PublishPageAction` |
| DTOs | `XxxDTO`, `readonly` | `CreatePageDTO` |
| Puertos de repositorio | `XxxRepositoryInterface` (en `Domain/Repositories`) | `PageRepositoryInterface` |
| Repositorios Eloquent | `XxxRepository` (en `Infrastructure/Persistence/Repositories`) | `PageRepository` |
| Modelos Eloquent | `XxxModel` (en `Infrastructure/Persistence/Models`) | `PageModel` |
| Controladores | `XxxController` (en `Infrastructure/Controllers`) | `PageController` |
| FormRequests | `VerboSustantivoRequest` (en `Infrastructure/Requests`) | `UpdatePageRequest` |
| Resources | `XxxResource` (en `Infrastructure/Resources`) | `PageResource` |
| Policies | `XxxPolicy` | `PagePolicy` |
| Excepciones de dominio | `XxxException` | `PageNotFoundException` |
| Jobs | `VerboSustantivoJob` | `RecordScanJob` |
| Enums | PascalCase singular, backed `string` | `PageStatus::Published` |
| Comandos artisan | `modulo:accion` | `pages:fix-domain`, `media:migrate-data-urls` |
| Componentes Vue | PascalCase.vue, 2+ palabras | `CardStrip.vue`, `BaseButton.vue` |
| Composables | `useXxx.ts` | `useEditorHotkeys.ts` |
| Stores Pinia | `xxx.store.ts`, `defineStore('xxx', …)` | `editor.store.ts` |
| Servicios HTTP | `xxx.service.ts` | `page.service.ts` |
| Tipos TS | PascalCase | `PageDocument` |
| Constantes | UPPER_SNAKE | `DEFAULT_CARD_SIZE` |
| Tablas / columnas | snake_case plural / snake_case | `qr_codes.page_id` |
| Nombres de rutas | `modulo.accion` | `pages.show`, `pages.publish` |
| Códigos de error | UPPER_SNAKE | `PLAN_LIMIT_REACHED` |
| Permisos | `recurso:accion` | `pages:moderate` |
| Eventos de auditoría | `entidad.verbo_pasado` | `user.role_changed` |
| Tests PHP | `tests/<Tipo>/<Modulo>/<Sujeto>Test.php` | `tests/Unit/Pages/Application/PublishPageActionTest.php` |
| Tests JS | `tests/Js/<Feature>/<sujeto>.test.ts` | `tests/Js/Editor/editorStore.test.ts` |
| Harness de tests de front | `<feature>Harness.ts` (no termina en `.test.ts`) | `editorHarness.ts` |

## 2. Idioma
Código, commits, nombres de rama, tablas y rutas: **inglés**. Docs, bitácora, UI y mensajes de validación: **español**.
Comentarios de código: inglés, y solo para explicar el *porqué*.

## 3. PHP
- `declare(strict_types=1);` en todo archivo nuevo.
- Propiedades, parámetros y retornos **tipados**; DTOs y value objects `final readonly`.
- Inyección por constructor (`private readonly`); nada de `app()`/`resolve()` dentro de `src/` (solo en providers).
- **Sin facades ni Eloquent en `Domain/`** ([03](03-arquitectura.md), [ADR-0004](adr/0004-arquitectura-limpia-modulos-src.md)).
- Formato con **Pint** (preset `laravel`, `pint.json`); análisis con **Larastan nivel 5** (baseline solo para código viejo).
- Arreglos con forma conocida documentados con PHPDoc (`@param array{title: string, …}`).
- Nada de `dd()`, `dump()`, `var_dump()` ni `Log::info` de depuración en código commiteado.

## 4. TypeScript / Vue
- Código nuevo con `<script setup lang="ts">`; `defineProps`/`defineEmits` tipados. Sin `any` (usar `unknown` + validación).
- Sin `@ts-ignore` (si es inevitable, `@ts-expect-error` con motivo).
- HTTP solo en `Services/*.service.ts`; estado compartido en stores Pinia; lógica en composables ([05](05-frontend-guia.md)).
- Nada de `alert()`, `confirm()`, `console.log` de depuración ni `v-html` con contenido del usuario.
- ESLint 9 + Prettier (con `prettier-plugin-tailwindcss`).

## 5. Git

### Ramas
- `main` = producción (protegida; solo por PR).
- `feat/<fase>-<descripcion>` (`feat/f2-media-uploads`), `fix/<descripcion>`, `chore/…`, `docs/…`, `refactor/…`.
- Trabajo de agentes con permisos automáticos (OpenCode `--auto`) **siempre** en rama propia ([17](17-trabajo-con-ias.md)).

### Commits (Conventional Commits)
```
<tipo>(<ámbito>): <resumen en imperativo, inglés, ≤ 72 chars>

<cuerpo opcional: por qué>
Refs: F2-01
```
Tipos: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `perf`, `style`, `build`, `ci`.
Ámbitos: `auth`, `users`, `pages`, `editor`, `templates`, `media`, `qr`, `billing`, `rsvp`, `menus`, `admin`, `analytics`,
`public-page`, `ui`, `db`, `infra`, `docs`.
Un commit = un cambio lógico. Migraciones en commit propio: `feat(db): add status enum to pages`.

### Pull Requests
```
## Qué
## Por qué (tarea del roadmap: F?-??)
## Cómo se probó
## Capturas (si hay UI)
## Checklist
- [ ] composer lint / analyse / test OK
- [ ] npm run lint / typecheck / test:js / build OK
- [ ] Docs actualizados  - [ ] Bitácora  - [ ] Roadmap marcado
- [ ] Migraciones revisadas (si aplica)  - [ ] Checklist de seguridad (11 §9)
```

## 6. Definition of Done (DoD)

Una tarea está **terminada** solo si:
1. Cumple el criterio de aceptación del [roadmap](02-roadmap.md).
2. Pasan: `composer lint`, `composer analyse`, `composer test`, `npm run lint`, `npm run typecheck`, `npm run test:js`, `npm run build`
   (los que existan según el avance de F0).
3. Tiene los tests de su tarea según el catálogo de [14 §4](14-testing-calidad.md#4-catálogo-de-tests-por-fase).
4. Probada manualmente en el navegador (y en un celular si toca la página pública).
5. Documentación actualizada (rutas, modelo, editor, etc.) + bitácora + roadmap.
6. Sin `console.log`/`dd()` de depuración, sin código comentado, sin TODO sin tarea asociada.

## 7. Reglas de diseño de código
- Métodos cortos (< 40 líneas como guía); métodos de controlador ≤ 15 líneas; `.vue` < 250 líneas (si crece, extraer).
- No duplicar: si copias por tercera vez, extrae a `Shared/` (back) o `Components/`/`Composables/` (front).
- Evitar N+1: `with()` / `load()` en repositorios; `Model::preventLazyLoading()` en local (F1).
- Escrituras en varias tablas dentro de `DB::transaction` en el repositorio o un puerto `UnitOfWork`.
- Nada de números mágicos: constantes con nombre o enums.
- Errores: nunca tragarlos; si se ignoran a propósito, comentario con el motivo. Nunca devolver `$e->getMessage()` al cliente.

## 8. Dependencias
Antes de agregar un paquete (Composer o npm): ¿lo resuelve Laravel/Vue o una utilidad de 20 líneas? ¿Está mantenido?
¿Cuánto pesa en el bundle? Registrar en la bitácora y en [18-herramientas-stack](18-herramientas-stack.md).
