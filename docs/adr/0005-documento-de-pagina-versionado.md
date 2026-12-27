# ADR-0005 — Documento de página JSON versionado, validado en PHP, con fixtures compartidas

**Estado**: Aceptado · **Fecha**: 2026-12-26

## Contexto
Hoy `pages.canvases` es JSON sin versión; `PageController@save` guarda lo que llegue sin validar. Los tipos del front
(`Types/canvas.ts`) están desactualizados. Se agregarán ~20 tipos de elementos y cambiarán formatos (p. ej.
`navigation.items[].targetCard` por índice → `cardId`). A diferencia de la versión Node, front (TS) y back (PHP) no pueden
compartir un esquema Zod.

## Decisión
- La página se guarda en `document` (`jsonb`) con `schema_version` (migración en F1-06).
- **Fuente de verdad en PHP**: `src/Pages/Domain/Document/` con `PageDocument`, un **registro de validadores por tipo de
  elemento** y `PageDocumentMigrator` (`v0 → v1 → …`) aplicado **al leer**; se persiste migrado en la siguiente escritura.
- `v0` = formato actual (`canvases` + legado `elements`/`background`).
- Tipos TS escritos a mano en `resources/js/Types/page-document.ts`.
- **Fixtures JSON compartidas** en `tests/Fixtures/page-documents/{v0,v1}/*.json`: PHPUnit verifica que el validador las
  acepta/rechaza y que el migrador produce lo esperado; Vitest verifica que los `definition.create()` del editor y los
  renderers aceptan las mismas fixtures. Si alguna suite discrepa, el contrato se rompió.
- No se normalizan elementos en tablas relacionales.

## Alternativas
- JSON Schema único usado por PHP (`opis/json-schema`) y JS (`ajv`): un solo contrato, pero dos dependencias nuevas y reglas
  de negocio (URLs seguras, rangos) más incómodas de expresar.
- Tablas `cards`/`elements`: guardado mucho más complejo para un editor que guarda el documento entero.
- Sin versión: cada cambio de formato rompería páginas viejas y QR impresos.

## Consecuencias
- (+) Un contrato verificado en ambos lados; agregar elementos es local; páginas antiguas siguen funcionando.
- (−) Tipos TS y validadores PHP se mantienen a mano en paralelo; las fixtures y el test "todo tipo registrado tiene
  validador y definición" lo mitigan. Ver [07](../07-editor-especificacion.md).
