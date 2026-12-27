# 08 — Sistema de plantillas

## 1. Hoy (descrito en detalle en [`TEMPLATES.md`](../TEMPLATES.md))

- Cada plantilla es una **clase PHP** en `src/Pages/Domain/Templates/Presets/` que implementa `PageTemplate`
  (`id()`, `name()`, `description()`, `emoji()`, `defaultTitle()`, `canvases()`).
- `TemplateRegistry` las **autodescubre** leyendo la carpeta (sin registro manual) y las expone con `listForApi()`.
- 5 plantillas: `birthday-invitation`, `dating-proposal`, `graduation-invitation`, `marriage-proposal`, `restaurant`.
- `GET /templates` (JSON) las lista en `Home.vue`; `POST /pages/from-template/{template}` crea la página.
- `CreatePageFromTemplateAction` hace el **"baile de dos pasos"**: guarda con un QR provisional en la **tarjeta 1 oculta**,
  lee el UUID generado y vuelve a guardar con el QR real (`APP_URL/page?uuid=…`, imagen de `quickchart.io`).
- Problemas: crear una plantilla requiere deploy; sin categorías, premium ni miniatura; tarjetas 800×600;
  `TemplateRegistry` usa `Log::` y `app()` dentro de `Domain` (deuda D9); el QR queda "horneado" con el dominio
  (por eso existe `pages:fix-domain`).

## 2. Qué es una plantilla (objetivo)

Un `PageDocument` ([07 §3](07-editor-especificacion.md#3-pagedocument-versión-1-objetivo-f1-06)) prediseñado + metadatos,
con **marcadores** que se rellenan en el asistente de creación.

```ts
interface Template {
  slug: string                    // 'birthday-tropical'
  name: string                    // 'Cumpleaños tropical'
  description: string
  category: CategorySlug          // birthday | wedding | proposal | dating | graduation | baby-shower | restaurant | business
  isPremium: boolean
  thumbnailUrl: string            // 600×1000 webp (medialibrary)
  document: PageDocument
  placeholders: Placeholder[]     // datos que pide el asistente
}

interface Placeholder {
  key: 'name' | 'date' | 'time' | 'place' | 'address' | 'photo' | 'phone' | string
  label: string                   // "Nombre del festejado"
  type: 'text' | 'date' | 'time' | 'image' | 'phone' | 'address'
  required: boolean
  default?: string
}
```

En el documento, los textos usan `{{name}}`, `{{date|long}}` (formato), y los elementos pueden tener
`bind: { src: 'photo' }` o `bind: { query: 'address' }` para imágenes y mapas.

## 3. Hoy vs. objetivo

| Hoy | Objetivo |
|-----|----------|
| Clases en `src/Pages/Domain/Templates/Presets` | F1-05: módulo propio `src/Templates` (mismo contrato, sin facades en Domain) |
| Crear una requiere deploy | F4-08: tablas `templates` + `template_categories`; el admin crea/edita desde `/admin/templates` con el **mismo editor** |
| Sin categorías, sin premium, sin miniatura | Categoría, `is_premium`, miniatura en medialibrary |
| QR en la tarjeta 1 oculta, dos guardados | F1-05: un solo INSERT (UUID generado antes). F3-11: sin tarjeta oculta; el QR está en "Compartir" |
| Datos personales fijos en el texto ("Ana", fechas) | Marcadores + asistente de 3 pasos (F4-09) |

Las clases actuales pasan a ser **fuente del seeder**: `TemplateSeeder` recorre el registro y hace `updateOrCreate` por `slug`,
sin pisar plantillas que el admin ya modificó (compara `updated_by`). Se ejecuta con `php artisan db:seed --class=TemplateSeeder`
en el despliegue ([12](12-despliegue.md), [19](19-migraciones.md)).

## 4. Instanciar una plantilla (`CreatePageFromTemplateAction`, objetivo)

1. Verificar plan si `is_premium` (`EntitlementChecker::assertFeature(..., 'premium-templates')` → `FEATURE_NOT_IN_PLAN`).
2. Verificar límite de borradores (`assertLimit(..., 'draftPages')`).
3. Copiar el documento → `PageDocumentMigrator::migrate()` a la versión actual.
4. Reemplazar marcadores con los datos del asistente (los faltantes quedan con `default`).
5. Regenerar todos los `id` de tarjetas/elementos (evita colisiones entre páginas).
6. Generar `uuid` y slug (`<nombre>-<random4>`) **antes** de insertar; crear la página `DRAFT` con `template_id` y `category`
   en **un solo** guardado.

## 5. Cómo crear una plantilla nueva (checklist)

- [ ] Diseñada **mobile-first** (tarjetas 390×844 salvo motivo, [ADR-0009](adr/0009-tarjetas-mobile-first.md)).
- [ ] 3–6 tarjetas con nombres claros ("Portada", "Detalles", "Ubicación", "Confirmar").
- [ ] Usa marcadores para todo dato personal; nada de nombres reales.
- [ ] Imágenes del catálogo propio o con licencia libre (registrar fuente en `docs/plantillas-licencias.md`).
- [ ] Contraste de texto AA sobre el fondo.
- [ ] Pasa la validación del documento v1 (test con la fixture de la plantilla).
- [ ] Probada en vista pública en un celular real (iOS y Android).
- [ ] Miniatura generada.
- [ ] Categoría y flag premium asignados.

Mientras no exista F4-08, una plantilla nueva sigue siendo una clase en `Presets/` (ver `TEMPLATES.md` §8), pero ya
**sin** la tarjeta oculta si F3-11 está hecho.

## 6. Catálogo inicial sugerido

| Categoría | Plantillas |
|-----------|-----------|
| Cumpleaños | Fiesta clásica (✅ existe como `birthday-invitation`), Tropical, Infantil (sin marcas), 15 años, 50 años elegante |
| Boda | Minimalista, Floral, Rústica, Save the date |
| Propuesta | Matrimonio con "Sí/No" (✅ `marriage-proposal`), Aniversario, Carta de amor |
| Noviazgo | "¿Quieres ser mi novia/o?" (✅ `dating-proposal`), San Valentín |
| Graduación | Universidad (✅ `graduation-invitation`), Colegio |
| Baby shower | Niño, Niña, Revelación de género |
| Restaurante | Menú elegante (✅ `restaurant`), Cafetería, Comida rápida, Bar |
| Negocio | Tarjeta de presentación digital, Promoción, Evento corporativo |

**Plantillas de tarjeta** (bloques para el botón `+` de la tira): Portada con foto, Cuenta regresiva,
Ubicación con mapa, Programa/itinerario, Código de vestimenta, Confirmar asistencia, Galería, Regalos, Agradecimiento.
