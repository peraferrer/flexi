---
name: tdd-cycle
description: Ciclo rojo-verde-refactor con Pest 4 para Flexi. Usar al implementar cada paso de un plan aprobado.
---

# Ciclo TDD

Por cada paso del plan:

1. **Rojo** — escribir el/los test(s) primero.
   - Unit (`tests/Unit/<Capa>/<Clase>Test.php`): una regla por test, nombres en lenguaje
     de negocio: `it('rejects bookings that end after 20:00')`.
   - Smoke (`tests/Smoke/PasoNTest.php`): contra `App\Api`, sin Laravel, replicar ejemplos del Notion.
   - Usar `dataset()` para tablas de casos (horarios inválidos, redondeos, planes).
   - Correr `vendor/bin/pest --filter=<nombre>` y **confirmar que falla por la razón
     correcta** (no por un error de sintaxis o clase faltante no relacionada).
2. **Verde** — código mínimo para pasar. Sin features especulativas.
3. **Refactor** — nombres, duplicación, value objects. Tests siguen verdes.
4. **Gate** — `composer check` (Pint + PHPStan max + Rector + Pest con coverage ≥ 90 %).
   Para ver el reporte de coverage legible: `PAO_DISABLE=1 vendor/bin/pest --coverage`.
   Si hay que corregir formato: **primero `composer rector:fix`, después `composer lint:fix`**
   (Rector reescribe código y Pint lo formatea; al revés se pisan).
5. Reportar el resultado real. Si algo falla, mostrar el error; no maquillar.

Reglas:
- Sin red, sin reloj real, sin aleatoriedad en tests. Fakes en memoria para PayFlow/Mailer.
- Bordes obligatorios: límites exactos (08:00, 20:00, 1 h, 8 h), contiguos, redondeo
  half-up (`1.15 × 1.5 = 1.73`, `33.30 × 15 % = 5.00`), orden de errores.
- Nunca borrar ni debilitar un test para que pase.
