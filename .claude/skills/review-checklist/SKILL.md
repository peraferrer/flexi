---
name: review-checklist
description: Checklist de code review para Flexi (PHP 8.3, Laravel 13, DDD en memoria). Usar al cerrar cada plan o paso relevante, junto con /code-review y /security-review.
---

# Review checklist

Correr `/code-review` sobre el diff; luego revisar esto y reportar hallazgos como
`archivo:línea — problema — fix`, ordenados por severidad.

## Correctitud vs spec
- [ ] Cada regla del Notion tiene test; el orden de evaluación de errores coincide.
- [ ] Códigos de error exactos (`duplicate_id`, `room_not_found`, …) y formato de salida
      (`'40.00'` string, 2 decimales, `null` cuando corresponde).
- [ ] Bordes: 20:00 fin válido, contiguas permitidas, canceladas liberan horario.

## Diseño
- [ ] `App\Api` sin lógica: traduce y delega.
- [ ] Domain sin `Illuminate`; dependencias hacia adentro (arch tests verdes).
- [ ] Open/Closed: sumar un plan no modifica planes existentes.
- [ ] SRP: casos de uso chicos; value objects inmutables (`readonly`).
- [ ] Externos (PayFlow/Mailer) detrás de puertos + adapters; clientes no modificados.

## PHP 8.3
- [ ] `strict_types`, `final`, tipos completos, enums para estados/planes.
- [ ] Dinero sin float; redondeo half-up en un solo lugar.
- [ ] Fechas `DateTimeImmutable`, parseo estricto.

## Tests y calidad
- [ ] `composer check` verde; coverage ≥ 90 % (Domain ~100 %).
- [ ] Tests describen comportamiento, no implementación; sin mocks innecesarios.

## Seguridad (`/security-review` si hay I/O externo o pagos)

`/security-review` compara contra `origin/HEAD` (solo lo no subido); para el repo completo,
usar un subagente con foco de seguridad.

- [ ] Sin secretos ni `env()` fuera de `config/`.
- [ ] Input validado en la frontera; sin stack traces en respuestas.
- [ ] Pagos idempotentes; timeouts/fallos de terceros manejados; avisos no se duplican.

Al terminar: aplicar fixes, `composer check`, y registrar hallazgos en la bitácora.
