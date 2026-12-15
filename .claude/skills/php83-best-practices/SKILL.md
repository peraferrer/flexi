---
name: php83-best-practices
description: Buenas prácticas de PHP 8.3 aplicadas a Flexi (tipos, inmutabilidad, enums, dinero, fechas). Usar al escribir o revisar cualquier clase PHP del proyecto.
---

# PHP 8.3 — prácticas del proyecto

- `declare(strict_types=1);` siempre. Clases `final` salvo que se diseñen para herencia.
- Value objects `final readonly class` con constructor promotion y named constructors
  (`Money::fromString('20.00')`, `TimeSlot::fromStrings($start, $end)`), validación en
  el constructor, igualdad por valor (`equals()`).
- `enum` respaldados (`enum BookingStatus: string { case Confirmed = 'confirmed'; }`),
  con métodos cuando aporta (`isActive()`).
- Constantes tipadas de clase (PHP 8.3): `private const int MAX_HOURS = 8;`.
- `#[\Override]` (PHP 8.3) en métodos que implementan/override interfaces.
- `match` en vez de `switch`; early return; sin `else` innecesario.
- Errores de negocio como excepciones tipadas que extienden `DomainRuleViolation`, cada una
  con su código del enum de errores del módulo (D33, D51); `Api` las traduce al array del spec.
- **Dinero**: enteros en centavos (`int`) con redondeo half-up explícito
  (`intdiv`/aritmética entera) o `bcmath`; jamás `float` para montos.
- **Fechas**: `DateTimeImmutable::createFromFormat('!Y-m-d H:i', $s)` + verificar
  `getLastErrors()` y round-trip (`format() === $s`) para rechazar fechas imposibles.
- Colecciones tipadas con PHPDoc genéricos (`@var array<string, Booking>`) para PHPStan.
- Nada de `mixed`, `@phpstan-ignore` ni arrays asociativos como modelos de dominio.
