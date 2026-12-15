---
name: laravel13-conventions
description: Cómo usar Laravel 13 en Flexi sin acoplar el dominio (contenedor, config, providers, tests). Usar al cablear dependencias, configuración o tests Feature.
---

# Laravel 13 en Flexi

- Laravel es **capa de entrega y tooling** (D93): arranque, health check `/up`, config,
  testing. El dominio no lo conoce.
- `App\` → `src/` (`bootstrap/app.php` usa `useAppPath`). El skeleton se limpió (D92): sin
  providers, controllers, modelos, rutas web, DB ni frontend. No re-agregarlos sin un
  requisito; si hiciera falta HTTP, un controller llama a los casos de uso.
- `App\Api::create(array $deps = [])` es el composition root que exige el spec: arma
  repos en memoria, casos de uso y adapters; `$deps` permite inyectar `payments` y
  `mailer` (paso 3). El contenedor de Laravel no arma el dominio (D27); nunca `app()`
  dentro de Domain/Application.
- Configuración: hoy no hay configuración propia (`config/` solo tiene `app.php` y
  `logging.php`). Si hiciera falta, un `config/flexi.php` con `env()` solo ahí; el código
  recibe valores por constructor (no `config()` dentro de Domain/Application).
- Sin facades ni helpers globales en Domain/Application. En Infrastructure, preferir
  inyección de contratos (`Illuminate\Contracts\...`) sobre facades.
- Tests: Unit y Smoke (`tests/Smoke/`, contra `App\Api`) **sin bootear Laravel** (D65);
  `tests/Feature/` extiende `Tests\TestCase` solo para lo que necesita el framework.
- Comandos `php artisan` requieren aprobación (ver `.claude/settings.json`).
- No usar base de datos, Eloquent ni migraciones para el dominio: todo en memoria.
