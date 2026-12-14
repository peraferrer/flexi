# Flexi — Sistema de reservas de salas

Prueba técnica Assist 365. Núcleo de reservas por hora para un coworking, en memoria.
**Stack:** Laravel 13 · PHP 8.3 · Pest 4.

## Requisitos y uso

```bash
export PATH="/opt/homebrew/opt/php@8.3/bin:$PATH"   # PHP 8.3 (macOS/Homebrew)
composer install
composer check            # Pint + PHPStan (max) + Rector + Pest con coverage ≥ 90 %
composer test             # solo tests
```

Coverage requiere `pcov` (o Xdebug).

## Estructura

```
src/
  Api.php            Fachada usada por los tests (sin lógica)
  Domain/            Entidades, value objects, reglas (PHP puro)
  Application/       Casos de uso
  Infrastructure/    Repos en memoria, adapters PayFlow/Mailer
tests/
  Unit/              Por clase de dominio/aplicación
  Feature/           Smoke tests contra App\Api (ejemplos del spec)
  ArchTest.php       Reglas de arquitectura
```

## Decisiones técnicas

_En construcción — se completa al cerrar cada paso. Detalle cronológico en
[`docs/BITACORA.md`](docs/BITACORA.md)._

## Trabajo con agentes

Ver [`CLAUDE.md`](CLAUDE.md) y `docs/AGENTS-WORKFLOW.md` (al final del reto).
