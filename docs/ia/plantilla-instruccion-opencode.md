# Plantilla de instrucción para OpenCode

> Copiar al **scratchpad** (no al repo), reemplazar `<…>` y adjuntar con `-f`. Escrita en inglés a propósito.

```markdown
You are implementing task <F?-??> of the QRCanvas project (Laravel 13 + Inertia + Vue 3) in the current directory.

## Read first (mandatory)
- AGENTS.md (rules — follow them strictly)
- docs/02-roadmap.md → task <F?-??> (acceptance criteria)
- ARCHITECTURE.md and docs/04-backend-guia.md (backend recipe) / docs/05-frontend-guia.md (frontend)
- <docs/0X-….md §Y>  (spec for this task)
- Reference implementation to copy the pattern from: <src/Module/... or resources/js/Pages/...>

## Scope (ONLY this — do not implement other tasks)
1. <concrete step>
2. <concrete step>
3. <concrete step>

## Files you may create/modify
- <paths or globs>
Do NOT modify: docs/**, existing files in database/migrations/**, .env*, composer.json/composer.lock and
package.json/package-lock.json (unless listed below), Dockerfile, render.yaml, docker/**.

## Dependencies
- Allowed new packages: <none | exact composer/npm names>

## Tests (mandatory — from docs/14-testing-calidad.md §4, task <F?-??>)
- <test 1>
- <test 2>

## Rules
- Backend: clean architecture by module in src/<Module>/{Domain,Application,Infrastructure}.
  Domain must NOT import Illuminate\*, Eloquent models or facades.
- Controllers are thin: FormRequest (Infrastructure/Requests) → one Action (Application/Actions, execute()) → JsonResource or Inertia::render.
- Repositories: interface in Domain/Repositories, Eloquent implementation in Infrastructure/Persistence/Repositories.
- Authorization in the Action/Policy; a resource owned by someone else returns 404. Plan limits in the Action.
- Database changes only through new migrations (php artisan make:migration). PostgreSQL.
- Frontend: new Vue code uses <script setup lang="ts">; HTTP only in Services/*.service.ts; shared state in Pinia stores;
  logic in composables, not in .vue files. Use Components/ui and design tokens (no raw Tailwind colors).
- Never use quickchart.io or any external QR service; no alert()/confirm(), no console.log, no dd(), no v-html with user content.
- declare(strict_types=1) in new PHP files; typed properties/returns; no `any` in TS; no commented-out code.
- Code and commits in English; user-facing UI text and validation messages in Spanish.

## Commits
- One commit per logical change, Conventional Commits, e.g. `feat(editor): add countdown element`, with a body line `Refs: <F?-??>`.
- NO watermark: no Co-Authored-By, no "Generated with", no mention of AI tools.
- Commit on the current branch only. Do NOT push. Do NOT merge.

## Definition of done — run these and make them pass:
composer lint
composer analyse
composer test
npm run lint
npm run typecheck
npm run test:js
npm run build
(Stop any server or watcher you started: php artisan serve, composer dev, npm run dev, vitest --watch.)

## Final report (print at the end)
- Files created/modified
- Commands run and their results
- Tests added
- Any deviation from the docs and why
- Open questions for the reviewer
```
