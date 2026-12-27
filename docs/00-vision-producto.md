# 00 — Visión de producto

> La visión es la misma que se definió en la versión Node (2026-12-08). Solo cambian las menciones a tecnología:
> la aplicación que existe hoy y la que se construye es **esta app Laravel + Inertia + Vue** ([ADR-0001](adr/0001-monolito-laravel-inertia.md)).

## 1. El problema

Hacer una invitación digital bonita, una declaración de amor o un menú de restaurante accesible por QR hoy
requiere diseñadores, apps distintas o PDFs que se ven mal en el celular. Las personas quieren algo
**emotivo, rápido y compartible**: imprimir un QR en una tarjeta, una mesa o un regalo, y que al escanearlo
aparezca una experiencia cuidada.

## 2. La solución

**QRCanvas**: elige una plantilla → personalízala en un editor visual → publícala → descarga tu QR.

```
 Plantilla  ──►  Editor visual  ──►  Publicar  ──►  QR (PNG/SVG/PDF)  ──►  Invitado escanea  ──►  Página pública
 (catálogo)      (drag & drop)       (estado)       (diseñable)            (celular)              (+ RSVP, música, video…)
```

**Hoy** (ver [01](01-estado-actual.md)) ya existen: registro/login, 5 plantillas, editor multi-tarjeta con texto, imágenes,
formas, QR, animaciones, carrusel y botones de navegación, página pública escalada al celular, activar/desactivar
página e impresión por tarjeta. Falta casi todo lo comercial (planes, pagos, roles), los medios reales y el rediseño del editor.

## 3. Usuarios (personas)

| Persona | Necesidad | Plan típico |
|---------|-----------|-------------|
| **Organizador de evento** (cumpleaños, boda, graduación, baby shower) | Invitación bonita con ubicación, cuenta regresiva y confirmación de asistencia (RSVP) | Free / Pase de diseño |
| **Enamorado/a** (propuesta de noviazgo o matrimonio) | Experiencia sorpresa con música, fotos, mensaje y botón "Sí / No" | Free / Pro |
| **Restaurante / negocio pequeño** | QR en la mesa que muestre el menú, actualizable sin reimprimir; horarios, WhatsApp, redes | Negocio |
| **Invitado / comensal** (no registrado) | Escanear y ver la página rápido en el celular, sin instalar nada | — |
| **Administrador de la plataforma** | Gestionar usuarios, plantillas, planes, pagos, moderar contenido, ver métricas | Rol `ADMIN` |

## 4. Casos de uso principales

1. **Crear desde plantilla**: el usuario elige "Invitación de cumpleaños", cambia nombre, fecha, fotos y música, publica.
2. **Crear desde cero**: lienzo en blanco con tarjetas (cards) múltiples.
3. **Compartir**: descarga el QR, copia el enlace, comparte por WhatsApp.
4. **Ver página pública**: el invitado abre el enlace/QR; ve tarjetas en scroll vertical adaptadas al celular.
5. **Interactuar**: el invitado confirma asistencia (RSVP), reproduce música, abre la ubicación en Maps, pulsa botones que llevan a otras tarjetas o a URLs externas.
6. **Menú de restaurante**: el dueño edita platos y precios en un formulario (no tiene que "diseñar" cada cambio); el QR de la mesa no cambia.
7. **QR dinámico**: el QR apunta a un código corto (`/q/abc123`); el usuario puede cambiar a qué página redirige sin reimprimir.
8. **Estadísticas**: cuántas veces se escaneó, desde qué dispositivos, cuántos confirmaron.
9. **Desbloquear un diseño**: el usuario paga el Pase de diseño ($1.00 USD, por transferencia o efectivo, aprobado por un admin) para desbloquear música, video, plantillas premium y quitar la marca de agua.
10. **Administrar**: el admin publica nuevas plantillas, aprueba pagos, gestiona planes y usuarios.

## 5. Alcance

### Dentro del alcance (MVP → v1)
- Auth (registro, login, recuperar contraseña, verificación de email) — nativos de Laravel.
- Editor multi-tarjeta con catálogo de elementos ampliado (ver [07](07-editor-especificacion.md)).
- Plantillas por categoría, gratuitas y premium.
- Publicación, página pública responsive, QR personalizable y descargable.
- Subida de medios (imágenes, audio, video corto) con `spatie/laravel-medialibrary` ([ADR-0006](adr/0006-medios-con-medialibrary.md)).
- RSVP y estadísticas de escaneo.
- Roles (`USER`, `ADMIN`, `SUPER_ADMIN`) y planes con límites ([09](09-roles-suscripciones.md)).
- Pagos manuales (transferencia/efectivo) con aprobación del admin; pasarela en el futuro.
- Módulo restaurante (elemento "menú" basado en datos).

### Fuera del alcance (por ahora)
- App móvil nativa (la página pública es web responsive; PWA más adelante).
- Dominios personalizados por cliente (fase posterior, módulo `Domains`).
- Pedidos/pagos dentro del menú del restaurante (solo enlace a WhatsApp).
- Colaboración en tiempo real (varios editando a la vez).
- Generación con IA (idea a futuro: "crea mi invitación con IA").

## 6. Principios de producto

1. **Mobile-first en la página pública**: el 95 % de las visitas viene de escanear con el celular.
2. **Emoción sobre funcionalidad**: animaciones suaves, música, transiciones. Que se sienta especial.
3. **Cero fricción para el invitado**: no login, carga < 2 s en 4G.
4. **Editar es fácil**: el usuario sin conocimientos de diseño debe terminar una invitación en < 10 min.
5. **Los QR impresos nunca se rompen**: las URLs públicas (`/page?uuid=`) son un contrato permanente.
6. **Coherencia visual**: todo usa el sistema de diseño ([15](15-diseno-ui.md)).
7. **Compartir se ve bien**: la página pública entrega título e imagen en el HTML del servidor para que WhatsApp y redes muestren una vista previa (ventaja de tener Laravel renderizando la página, F4-10).

## 7. Métricas de éxito

| Métrica | Objetivo inicial |
|---------|------------------|
| Tiempo hasta primera página publicada | < 10 min |
| % de usuarios registrados que publican al menos una página | > 40 % |
| Tiempo de carga de página pública (LCP móvil) | < 2.5 s |
| Conversión Free → pago | > 3 % |
| Errores 5xx | < 0.1 % de requests |

## 8. Ideas futuras (backlog de producto)

- Generar invitación con IA a partir de un prompt ("cumpleaños de 30 de Ana, temática tropical").
- Libro de firmas / muro de mensajes de los invitados.
- Lista de regalos con datos bancarios o enlaces.
- Galería colaborativa: los invitados suben fotos del evento.
- Recordatorios automáticos por email/WhatsApp a los que confirmaron (colas de Laravel).
- Multi-idioma de la página pública (ES/EN).
- Plantillas de la comunidad (marketplace).
- Dominio propio para negocios.
- Modo "kiosko" para restaurantes (pantalla en el local).
