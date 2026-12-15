---
name: feature-plan
description: Plantilla para planificar un paso/feature del reto Flexi antes de codear. Usar al iniciar cualquier paso del Notion (1, 2, 3) o sub-feature, junto con Plan Mode.
---

# Planificar un feature

Nunca implementar sin plan aprobado. Flujo:

1. **Releer el spec** del paso (enunciado en Notion). Listar reglas como bullets numerados,
   respetando el ORDEN en que el spec dice que se evalúan.
2. **Ambigüedades**: listar dudas concretas y preguntarlas (AskUserQuestion). No asumir.
3. **Diseño**: escribir el plan con esta estructura:

```markdown
## Plan · Paso N — <nombre>
### Objetivo
### Reglas del spec (en orden de evaluación)
### Modelo / diseño
- Clases nuevas (capa, responsabilidad, una línea c/u)
- Clases modificadas (y por qué no rompe Open/Closed)
- Patrones aplicados y motivo
### Casos de test
- Unit: <clase> → <caso> (uno por regla + bordes)
- Smoke (`tests/Smoke/`, contra App\Api, sin Laravel): ejemplos del Notion, tabla completa
### Riesgos / decisiones abiertas
### Pasos de implementación (chicos, cada uno termina en `composer check` verde)
```

4. Presentar con ExitPlanMode. Tras aprobación: registrar el plan en `docs/BITACORA.md`
   (skill `bitacora-entry`) y seguir con skill `tdd-cycle`.
