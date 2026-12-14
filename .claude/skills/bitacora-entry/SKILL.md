---
name: bitacora-entry
description: Agregar una entrada a docs/BITACORA.md. Usar tras cada plan aprobado, ciclo de tests, code review, decisión técnica o incidente de entorno.
---

# Entrada de bitácora

Agregar al final de la sección "Registro" de `docs/BITACORA.md`:

```markdown
### AAAA-MM-DD · <Paso/tema>

**Qué se hizo** — 2-4 bullets.
**Decisiones** — tabla `| # | Decisión | Alternativas | Motivo |` (numeración D<n> continua).
**Patrones** — nombre + dónde + por qué.
**Claude Code** — skills, comandos (/code-review, Plan Mode, subagentes) y cómo ayudaron.
**Tests** — resultado real de `composer check`: tests, assertions, coverage %.
**Review** — hallazgos y cómo se resolvieron.
**Aprendizajes / fricciones** — qué funcionó, qué no.
```

Reglas: hechos verificables, sin secretos, sin inflar resultados. Fechas absolutas.
