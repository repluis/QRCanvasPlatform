# 17 — Trabajo con IAs: Claude Code + OpenCode

> Basado en la guía personal `opencode-nvidia-y-orquestacion.md` (configuración probada en diciembre de 2026, OpenCode v2.4.4)
> y en la experiencia de la versión Node (F3-03a, ver su bitácora). La configuración de la máquina está en esa guía;
> aquí está **cómo se usa en QRCanvas (Laravel)**.
>
> ⚠️ Nunca escribas una API key en este repo, en un chat ni en un commit.

## 1. Reparto de roles

| Quién | Hace | No hace |
|-------|------|---------|
| **Usuario (dueño)** | Decide producto/negocio ([preguntas abiertas](preguntas-abiertas.md)), aprueba planes, hace `push` y `merge` | — |
| **Claude Code** (orquestador/revisor) | Planifica, elige la tarea del roadmap, escribe la instrucción, lanza OpenCode, revisa (`git diff`, Pint, Larastan, tests, build), corrige lo delicado, actualiza docs/bitácora | No edita archivos mientras OpenCode trabaja |
| **OpenCode** (implementador) | Escribe el código de **una** tarea acotada, corre los checks, hace commits en la rama | No toca `docs/02-roadmap.md` ni decisiones de arquitectura; no hace push/merge |

**Qué delegar a OpenCode**: código repetitivo y bien especificado — nuevos elementos del editor siguiendo el registro,
componentes `Components/ui`, Actions CRUD con su DTO/FormRequest/Resource, repositorios Eloquent, migraciones simples,
seeders de plantillas, tests tabulares.

**Qué hace Claude directamente**: arquitectura (F1-01, F1-06), seguridad (F0-01…F0-04), autenticación, pagos,
migraciones de datos delicadas, depuración y la revisión final de todo.

## 2. Por qué funciona en este repo
- `AGENTS.md` en la raíz lo lee OpenCode automáticamente (y Claude vía `CLAUDE.md`).
- Ya existe `.opencode/` en el repo con la skill `design-palette.md` (paleta y estructura del front). Mantenerla al día cuando cambie [15](15-diseno-ui.md).
- Cada tarea del roadmap tiene **ID, dependencias y criterio de aceptación** → instrucción precisa.
- Los patrones están escritos ([04](04-backend-guia.md), [05](05-frontend-guia.md), [07](07-editor-especificacion.md)) → el modelo copia el patrón.
- El catálogo de tests ([14 §4](14-testing-calidad.md#4-catálogo-de-tests-por-fase)) define qué tests son obligatorios por tarea.

## 3. Modelos (vía NVIDIA NIM, ver guía personal §3)

| Modelo (ID en OpenCode) | Uso aquí |
|-------------------------|----------|
| `nvidia/nvidia/nemotron-3-ultra-550b-a55b` | **Principal** para implementar tareas (contexto 1M, tool calling) |
| `nvidia/mistralai/mistral-large-4-1t-a52b` | Alternativa si el principal falla |
| `nvidia/moonshotai/kimi-k3.1-pro` | Muy bueno en código, pero a veces 503; reintentar más tarde |

Verificación rápida: `opencode run -m "nvidia/nvidia/nemotron-3-ultra-550b-a55b" "Reply only with: OK"`.

## 4. Flujo de delegación (paso a paso)

```
1. Claude:   lee docs/02-roadmap.md → elige la tarea (ej. F4-03) con dependencias hechas
2. Claude:   git switch -c feat/f4-03-countdown-map-elements
3. Claude:   escribe la instrucción en el scratchpad (NO en el repo) con la plantilla de §5
4. Claude:   lanza OpenCode en segundo plano (run_in_background: true):
             opencode run --auto -m "nvidia/nvidia/nemotron-3-ultra-550b-a55b" `
               --title "F4-03" -f "<scratchpad>\instruccion-F4-03.md" `
               "Follow the attached instructions. AGENTS.md and docs/ are the spec." `
               *> "<scratchpad>\opencode-F4-03.log"
5. OpenCode: implementa, corre composer lint/analyse/test y npm lint/typecheck/test:js/build, hace commits en la rama
6. Claude:   al recibir el aviso → lee el log, git log, git diff main...HEAD, corre los checks él mismo
7a. OK:      Claude actualiza roadmap [x] + bitácora + docs → avisa al usuario
7b. Fallas:  pocas → Claude corrige; muchas → opencode run -c "Fix: <lista concreta>" (misma sesión)
8. Usuario:  revisa, push, PR, merge
```

Reglas de convivencia:
- **Un solo escritor a la vez.** Mientras OpenCode corre, Claude no edita archivos del repo.
- **Siempre en rama**, nunca en `main` (`--auto` aprueba todo).
- **Commits de OpenCode**: uno por feat/fix, Conventional Commits en inglés con `Refs: F?-??`, **sin marcas de agua**
  (sin `Co-Authored-By`, sin "Generated with", sin mencionar IAs). Push y merge los decide el usuario.
- Una tarea por encargo. "Haz toda la fase 4" sale mal.
- Instrucciones **en inglés** (los modelos las siguen mejor), aunque los docs estén en español.
- OpenCode suele dejar procesos abiertos (`composer dev`, `php artisan serve`, `npm run dev`, Vitest en watch): cerrarlos al terminar.

## 5. Plantilla de instrucción para OpenCode

Copiar de [`docs/ia/plantilla-instruccion-opencode.md`](ia/plantilla-instruccion-opencode.md) y completar.

## 6. Checklist de revisión de Claude (después de OpenCode)

- [ ] Solo se tocaron archivos dentro del alcance; nada en `docs/02-roadmap.md`, migraciones ya existentes en `database/migrations/`, `.env*`.
- [ ] Respeta capas: `src/*/Domain` sin `Illuminate\*`, Eloquent ni facades; controladores delgados (FormRequest → Action → Resource).
- [ ] Autorización con Policy/verificación de dueño en la Action (ajeno → 404); límites de plan en la Action.
- [ ] Siguió el patrón de un ejemplo existente (comparar con el módulo/elemento de referencia).
- [ ] Migraciones nuevas revisadas (aditivas, reversibles, índices; [19](19-migraciones.md)).
- [ ] Tests del catálogo de la tarea existen y prueban comportamiento (no solo "responde 200").
- [ ] `composer lint && composer analyse && composer test && npm run lint && npm run typecheck && npm run test:js && npm run build` en verde (**correrlos**, no creer el reporte).
- [ ] Sin dependencias nuevas no autorizadas: `git diff main -- composer.json composer.lock package.json package-lock.json`.
- [ ] Sin `any`, `console.log`, `dd()`, `alert()`, código comentado, textos de UI en inglés, `quickchart.io`.
- [ ] Checklist de seguridad ([11 §9](11-seguridad.md)).
- [ ] Commits con formato correcto y sin marcas de agua.

## 7. Cómo pedírselo a Claude

> "Delega la tarea F4-03 del roadmap a OpenCode con nemotron-3-ultra y revisa el resultado."
> "Toma la siguiente tarea pendiente de F0; hazla tú porque es de seguridad."
> "Porta el layout F3-03a de `../QRCanvasPlatformLc` a este repo como tarea F3-03, delegando los componentes a OpenCode."

## 8. Otras IAs
Cualquier agente (Cursor, Copilot, Codex, Gemini CLI) debe: leer `AGENTS.md`, tomar **una** tarea del roadmap, seguir la DoD
([13 §6](13-convenciones.md#6-definition-of-done-dod)) y registrar en la bitácora con el nombre del agente y modelo usado.

## 9. Problemas frecuentes (resumen; detalle en la guía personal §5 y §7)
| Síntoma | Solución |
|---------|----------|
| `Authorization failed` | `opencode auth login nvidia` con clave nueva (en v2 la credencial vive en `opencode.db`) |
| `503 overloaded` | La clave sirve; cambiar de modelo o reintentar |
| `410` / end of life | Modelo retirado; cambiar el `model` por defecto en `~/.config/opencode/opencode.jsonc` |
| `opencode` no se reconoce | Se está autoactualizando; esperar y abrir terminal nueva, o `npm i -g @opencode/cli` |
| La configuración nueva no se aplica | Cerrar el proceso `opencode.exe` o usar `--standalone` |
| El agente entra en un ciclo | Cerrar el cliente **no** lo detiene: usar `opencode api session.interrupt` |
| El reporte marca ✅ funciones rotas | Pasó con nemotron en la versión Node: revisar siempre el código y correr los checks |
