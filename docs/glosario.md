# Glosario

| Término | Significado |
|---------|-------------|
| **Página** (`Page`) | Lo que el usuario crea y publica; se abre con el QR/enlace |
| **Documento** (`PageDocument`) | JSON versionado con ajustes y tarjetas de una página (hoy: columna `canvases`, versión 0) |
| **Tarjeta** (`Card`, hoy `canvas`) | Lienzo de tamaño fijo dentro de una página; en la vista pública se apilan verticalmente |
| **Elemento** | Pieza dentro de una tarjeta (texto, imagen, forma, botón…) |
| **Registro de elementos** | Mapa `tipo → definición` del editor (front) y `tipo → validador` (back); agregar un tipo = agregar una entrada |
| **Acción** (de elemento) | Lo que pasa al tocar un elemento (URL, ir a tarjeta, WhatsApp, mapa…) |
| **Action** (backend) | Clase de caso de uso en `src/<Modulo>/Application/Actions/` con un método `execute()` |
| **DTO** | Objeto inmutable que transporta datos de entrada a una Action (`src/<Modulo>/Application/DTO/`) |
| **Entidad** | Objeto de dominio con identidad y reglas (`src/<Modulo>/Domain/Entities/`), sin Eloquent |
| **Modelo** (Eloquent) | Clase de persistencia `XxxModel` en `Infrastructure/Persistence/Models/`; convierte de/a entidad |
| **Repositorio** | Interface en `Domain/Repositories/` + implementación Eloquent en `Infrastructure/Persistence/Repositories/` |
| **FormRequest** | Clase de Laravel que valida la forma de la petición HTTP (`Infrastructure/Requests/`) |
| **Resource** | `JsonResource` que convierte una entidad en JSON/props (`Infrastructure/Resources/`) |
| **Policy** | Regla de autorización sobre un recurso (`PagePolicy`), registrada en el `Gate` |
| **Inertia** | Puente que renderiza componentes Vue desde controladores Laravel sin API REST separada |
| **Plantilla** | Documento prediseñado con marcadores, por categoría |
| **Marcador** (`placeholder`) | `{{name}}`, `{{date}}`: dato que el asistente pide y reemplaza |
| **Plantilla de tarjeta** | Bloque prediseñado de una sola tarjeta (ej. "Ubicación con mapa") |
| **Tarjeta QR oculta** | Convención actual: la tarjeta 1 de cada plantilla es invisible y lleva el QR para imprimir. Se elimina en F3-11 |
| **Página pública** | Vista sin login: `/page?uuid=…` (permanente) o `/p/{slug}` (F4-07) |
| **QR estático** | El QR codifica directamente la URL de la página |
| **QR dinámico** | El QR codifica `/q/{code}`, que redirige; el destino se puede cambiar |
| **Publicar** | Pasar una página de `DRAFT` a `PUBLISHED` (hoy: `status = true`) |
| **RSVP** | Confirmación de asistencia de un invitado |
| **Rol** | Nivel administrativo: `USER`, `ADMIN`, `SUPER_ADMIN` (spatie/laravel-permission) |
| **Permiso** | Acción con nombre `recurso:accion` (`pages:moderate`) asignada a roles |
| **Plan** | Nivel comercial: `FREE`, `DESIGN_PASS`, `PRO`, `BUSINESS` |
| **Entitlement** | Función o límite que otorga un plan |
| **Pase de diseño** | Pago único ($1.00 USD) que da beneficios Pro a una sola página |
| **Medialibrary** | `spatie/laravel-medialibrary`: guarda archivos asociados a modelos (tabla `media`) con conversiones |
| **Bitácora** | Registro cronológico del trabajo: `docs/bitacora/BITACORA.md` |
| **ADR** | Architecture Decision Record: documento corto de una decisión estructural |
| **DoD** | Definition of Done: condiciones para dar una tarea por terminada |
| **Orquestador** | Claude Code: planifica y revisa |
| **Implementador** | OpenCode: escribe el código de una tarea acotada |
| **Versión Node** | Reescritura hermana en `../QRCanvasPlatformLc` (Vue + Express + Prisma); ya no es la principal |
