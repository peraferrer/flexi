---
name: laravel13-conventions
description: Cómo usar Laravel 13 en Flexi sin acoplar el dominio (contenedor, config, providers, tests). Usar al cablear dependencias, configuración o tests Feature.
---

# Laravel 13 en Flexi

- Laravel es **infraestructura**: contenedor DI, config, testing. El dominio no lo conoce.
- `App\` → `src/` (`bootstrap/app.php` usa `useAppPath`). Código del framework en
  `src/Providers`, `src/Http`, `src/Models` (excluidos de coverage).
- `App\Api::create(array $deps = [])` es el composition root que exige el spec: arma
  repos en memoria, casos de uso y adapters; `$deps` permite inyectar `payments` y
  `mailer` (paso 3). Si se usa el contenedor, bindings en un ServiceProvider
  (`$this->app->singleton(Interface::class, Impl::class)`), nunca `app()` dentro del dominio.
- Configuración: `config/flexi.php` con `env()` solo ahí; el código recibe valores por
  constructor (no `config()` dentro de Domain/Application).
- Sin facades ni helpers globales en Domain/Application. En Infrastructure, preferir
  inyección de contratos (`Illuminate\Contracts\...`) sobre facades.
- Tests: Unit y Smoke (`tests/Smoke/`, contra `App\Api`) **sin bootear Laravel** (D65);
  `tests/Feature/` extiende `Tests\TestCase` solo para lo que necesita el framework.
- Comandos `php artisan` requieren aprobación (ver `.claude/settings.json`).
- No usar base de datos, Eloquent ni migraciones para el dominio: todo en memoria.
