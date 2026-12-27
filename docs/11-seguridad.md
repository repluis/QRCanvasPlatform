# 11 — Seguridad

## 0. Huecos conocidos HOY (corregir antes que nada, fase F0)

Detalle en [01 §3.1](01-estado-actual.md#31-seguridad-urgente-fase-f0).

| # | Hueco | Tarea |
|---|-------|-------|
| S1 | El editor (`GET /canvas?uuid=`) abre páginas ajenas | F0-01 |
| S2 | `POST /pages` con `id` sobrescribe páginas ajenas (IDOR) y les cambia el dueño | F0-01 |
| S3 | `POST /qr/generate` público, sin CSRF, con `logo_path` → lectura de archivos arbitrarios del servidor | F0-02 |
| S4 | `QRService` acumula un PNG por llamada en `storage/app/public/qr` (llenado de disco) | F0-02 |
| S5 | `docker/entrypoint.sh` imprime `DATABASE_URL` con contraseña en los logs → quitar y **rotar** la contraseña | F0-03 |
| S6 | `login` y `register` exentos de CSRF | F0-04 |
| S7 | Sin rate limit en login/registro | F1-03 |

## 1. Autenticación ([ADR-0003](adr/0003-sesion-laravel-y-csrf.md))

- **Sesión de Laravel** (driver `database`), cookie `httpOnly`, `secure` en producción (`SESSION_SECURE_COOKIE=true`),
  `SameSite=lax`. Sin JWT ni tokens en `localStorage`. El front conoce al usuario por la prop compartida `auth.user`.
- Login: `Auth::attempt` → `$request->session()->regenerate()` (evita fijación de sesión). Logout: `Auth::logout()`,
  `session()->invalidate()`, `session()->regenerateToken()` (ya implementado en `AuthenticationService`).
- `auth.user` compartido por Inertia: exponer solo campos necesarios (`uuid`, `name`, `email`, roles), no el modelo entero
  (hoy se comparte `$request->user()` completo; `password` y `remember_token` están ocultos por `#[Hidden]`).
- Contraseñas con bcrypt (`BCRYPT_ROUNDS=12`; `4` en tests). Mínimo 8 caracteres; en F5 `Password::min(8)->uncompromised()`.
- Login: mensaje genérico (`INVALID_CREDENTIALS`, "Las credenciales no son correctas"); `throttle` 5 intentos/min por
  email+IP con `RateLimiter::for('login')`; registro `throttle:10,1` por IP (F1-03).
- Reset de contraseña (F5-02): broker nativo de Laravel (token aleatorio guardado **hasheado** en `password_reset_tokens`,
  expira en 60 min, un solo uso). `forgot-password` responde igual exista o no el email.
- Verificación de email: `MustVerifyEmail` + middleware `verified` en las acciones que lo requieran (publicar, pagar).
- **CSRF**: todas las rutas `web` lo verifican. Inertia y axios mandan `X-XSRF-TOKEN` a partir de la cookie `XSRF-TOKEN`
  automáticamente, por eso **no hacen falta excepciones** (eliminar las actuales, S6). Única excepción futura: webhooks de
  pasarela (verifican firma).
- Sesiones de usuarios suspendidos (F5-06): middleware que cierra la sesión si `status = SUSPENDED`.

## 2. Autorización

- Recurso ajeno → **404** (no revelar existencia). La Action hace `$page->assertOwnedBy($userId)`; la `PagePolicy`
  respalda las rutas (`can:update,page` o `Gate::authorize`).
- Roles y permisos con spatie (`role:`, `permission:`) y plan con `EntitlementCheckerInterface`. Ver [09](09-roles-suscripciones.md).
- Usuarios `SUSPENDED` → `403 ACCOUNT_SUSPENDED`; sus páginas públicas → 404.
- Toda ruta que recibe un identificador de recurso **debe** tener un test Feature "con otro usuario → 404".

## 3. Contenido generado por usuarios (XSS)

- Vue escapa por defecto: **prohibido `v-html`** excepto en `rich-text`, y ahí solo con HTML **saneado** dos veces:
  en el servidor al guardar (HTMLPurifier vía `mews/purifier` o `ezyang/htmlpurifier`, lista blanca `b,i,u,strong,em,a[href],br,span[style=color]`)
  y en el cliente al renderizar (DOMPurify).
- URLs de acciones/enlaces: solo `https:`, `http:`, `mailto:`, `tel:`, `https://wa.me`. Bloquear `javascript:` y `data:`
  (lo valida `ActionValidator` del documento, [07 §3](07-editor-especificacion.md)). Las data URL de imágenes legadas solo se
  aceptan en `image.content` y con prefijo `data:image/(png|jpeg|webp|gif);base64,`.
- Enlaces externos con `rel="noopener noreferrer nofollow"` y `target="_blank"`.
- Embeds (YouTube, Vimeo, Spotify, Google Maps): construir el `src` desde un **ID** extraído, nunca la URL del usuario;
  `iframe` con `sandbox` y `allow` mínimos.
- CSS del usuario: solo valores validados (colores hex/rgb/`transparent`, gradientes con regex, números con rango,
  `fontFamily` de una lista). Hoy `background` y `fontFamily` aceptan cualquier string → se cierra con el validador v1 (F1-06).
- En Blade, siempre `{{ }}` (escapa); nunca `{!! !!}` con datos del usuario. Las meta OG (F4-10) se escapan igual.

## 4. Archivos

- Subidas con `spatie/laravel-medialibrary` ([ADR-0006](adr/0006-medios-con-medialibrary.md)) **a través de Laravel**:
  `FormRequest` con `file`, `mimetypes:` en lista blanca (`image/jpeg,image/png,image/webp,image/gif`,
  `audio/mpeg,audio/mp4,audio/ogg`, `video/mp4,video/webm`) y `max:` según el plan (verificado también en la Action).
  Medialibrary detecta el MIME real del contenido, no confía en la extensión.
- **SVG subido por usuarios: no permitido** (puede contener scripts).
- Nombres de archivo generados (uuid); nunca el nombre original en la ruta.
- Disco `media` (público) solo para medios de páginas; comprobantes de pago en disco **privado** (`local`, fuera de
  `public/`), servidos por controlador autorizado con `URL::temporarySignedRoute` de 5 minutos.
- El endpoint de QR **nunca** lee rutas de archivo recibidas del cliente: el logo es el `uuid` de un archivo propio de medialibrary (S3).
- Límites de PHP coherentes (`upload_max_filesize`, `post_max_size`) con el plan más alto; configurarlos en el hosting ([12](12-despliegue.md)).
- Limpieza: conversiones huérfanas y archivos de usuarios borrados se eliminan con el comando `media-library:clean` programado.

## 5. Infraestructura

- `APP_DEBUG=false` y `APP_ENV=production` en producción (si no, Laravel muestra trazas con variables de entorno).
- `trustProxies` configurado para el proxy real del hosting (hoy `at: '*'` por Render; restringir si el hosting lo permite)
  para que `throttle` use la IP real y las URLs salgan en `https`.
- Middleware de cabeceras de seguridad (F1/F9): `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`,
  `X-Frame-Options: SAMEORIGIN` (salvo la página pública si se quiere embeber), `Permissions-Policy` mínima.
  CSP (F9): `default-src 'self'`; `img-src 'self' data: blob:`; `frame-src youtube.com player.vimeo.com open.spotify.com www.google.com`;
  Vite en desarrollo requiere ajustes (nonce con `Vite::useCspNonce()`).
- Secretos solo en variables de entorno del hosting; `.env` en `.gitignore`; `APP_KEY` nunca en el repo; rotar si se filtran.
- **Nunca imprimir variables de entorno en logs** (S5). Logs sin datos sensibles (contraseñas, tokens, cuerpos de
  webhooks completos, emails o títulos de páginas en errores). Hoy hay `Log::info` con títulos y `trace` completos → F0-11/F1-07.
- `composer audit` y `npm audit` en CI (aviso, no bloqueante al inicio); Dependabot semanal.
- Base de datos: usuario de la app sin permisos de superusuario; backups diarios del hosting.

## 6. Endpoints públicos con escritura (RSVP, guestbook, visitas, reportes)

- `throttle` por IP y por página; honeypot; longitud máxima de campos; (si hay abuso) Cloudflare Turnstile.
- El registro de visitas/escaneos va a la **cola** (no bloquea la respuesta).
- El dueño puede cerrar el formulario y borrar respuestas.

## 7. Privacidad

- Analíticas sin IP ni user-agent completo (se guarda dispositivo/SO/navegador derivados; país solo si el proxy lo entrega,
  p. ej. cabecera `CF-IPCountry` detrás de Cloudflare).
- Borrar cuenta (F5): borra páginas, archivos de medialibrary, respuestas RSVP; conserva registros contables de pagos anonimizados.
- Página de Términos y Privacidad antes de cobrar (P9).

## 8. Moderación

- Botón "Reportar" en la página pública → cola en `/admin`. El admin puede despublicar con motivo (queda en `audit_logs`).

## 9. Checklist de revisión de seguridad por PR

- [ ] ¿Entrada nueva validada con `FormRequest` (y el documento con su validador)?
- [ ] ¿Verifica propiedad del recurso / permiso / plan en la Action (y test "otro usuario → 404")?
- [ ] ¿Alguna ruta nueva fuera de CSRF o sin `auth`? ¿Por qué?
- [ ] ¿Algún `v-html`, `{!! !!}`, URL o CSS proveniente del usuario?
- [ ] ¿Se lee una ruta de archivo o URL recibida del cliente?
- [ ] ¿Se registra algún secreto o dato personal en logs?
- [ ] ¿Endpoint público nuevo con `throttle`?
