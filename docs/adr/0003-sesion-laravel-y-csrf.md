# ADR-0003 — Sesión de Laravel con cookie + CSRF (sin JWT)

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
La versión Node usaba JWT en una cookie `httpOnly` porque no tenía sesiones de servidor. Aquí frontend y backend son el
mismo origen y Laravel ya maneja sesiones (`SESSION_DRIVER=database`).

## Decisión
- Autenticación con el guard `web` de Laravel: cookie de sesión `httpOnly`, `secure` en producción, `SameSite=Lax`.
- CSRF activo en **todas** las rutas web, incluidas `login`, `register` y `/api/*` (que usan el grupo `web`). Axios envía
  `X-XSRF-TOKEN` desde la cookie `XSRF-TOKEN` automáticamente. Se eliminan las excepciones actuales (F0-02, F0-04).
- `session()->regenerate()` al iniciar sesión e `invalidate()` al cerrarla (ya existe).
- Invalidar otras sesiones al cambiar contraseña con `Auth::logoutOtherDevices()`; usuarios suspendidos expulsados por middleware (F5-06).
- Sin Sanctum mientras no haya clientes externos (apps móviles o API pública).

## Alternativas
- JWT como en Node: no se puede revocar fácilmente y no aporta nada en un monolito.
- Sanctum SPA: equivalente a esto pero con más configuración; útil si un día el front se separa.

## Consecuencias
- (+) Nada de tokens en JavaScript; revocación inmediata (borrar la sesión); menos código propio.
- (−) Las sesiones viven en la tabla `sessions` (limpieza automática por lotería de Laravel).
