# Plantilla de entrada de bitácora

Copiar al **inicio** de `BITACORA.md` (debajo de la línea `---`):

```markdown
## AAAA-MM-DD — <Título corto>
- **Autor**: <persona | Claude Code (modelo) | OpenCode (modelo)>
- **Tarea**: <F?-?? del roadmap | bug | —>
- **Rama / commits**: <feat/… · abc1234, def5678>
- **Qué se hizo**: <2–5 líneas>
- **Decisiones**: <qué se decidió y por qué | ADR-00XX | ninguna>
- **Migraciones**: <nombre | ninguna>
- **Dependencias nuevas**: <paquete@versión (composer/npm): motivo | ninguna>
- **Pruebas**: <tests agregados; resultado de composer lint / analyse / test y npm run lint / typecheck / test:js / build; prueba manual; E2E afectados>
- **Problemas / deuda detectada**: <… | ninguno>
- **Siguiente paso**: <…>
```

Reglas:
- Fechas absolutas (no "ayer").
- Si algo falló o se descartó, también se registra (y por qué).
- No pegar secretos, datos personales ni logs largos.
