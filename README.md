# Flexi — Sistema de reservas de salas

Prueba técnica Assist 365: núcleo de reservas de salas por hora para un coworking, en
memoria. **Stack:** Laravel 13 · PHP 8.3 · Pest 4.

| Paso del reto | Estado |
|---|---|
| 1 · Reservas | ✅ |
| 2 · Planes y cancelación | ✅ |
| 3 · Pago y notificaciones | ✅ con clientes de PayFlow y Mailer **supuestos** ([ver abajo](#paso-3-clientes-de-payflow-y-mailer-supuestos)) |

## Cómo validarlo

Requisitos: PHP 8.3 y Composer (coverage con `pcov` o Xdebug).

```bash
composer setup                               # composer install + .env desde .env.example + APP_KEY
composer check                               # todo: Pint + PHPStan max + Rector + 459 tests con coverage ≥ 90 % (hoy 100 %)
vendor/bin/pest tests/Smoke                  # aceptación del spec: los 3 pasos contra App\Api
vendor/bin/pest tests/Smoke --filter=Paso2   # un paso
vendor/bin/pest tests/paso-1.php             # tests propios del evaluador: copiarlos en tests/ y pasar la ruta
```

- **Qué regla del Notion verifica cada test:** [`docs/SPEC-COVERAGE.md`](docs/SPEC-COVERAGE.md).
- Los smoke tests (`tests/Smoke/PasoNTest.php`) reproducen los ejemplos del Notion y usan
  `App\Api` igual que los tests del evaluador, sin arrancar Laravel.
- Los archivos `paso-N.php` hay que pasarlos por ruta: la suite completa toma `*Test.php`.
- Sin `.env` (solo `composer install`) los tests pasan, pero el de `/up` muestra un warning.

### Paso 3: clientes de PayFlow y Mailer supuestos

`docs/payflow.md` y `docs/mailer.md` no se compartieron, así que sus clientes PHP se
modelaron como **supuestos** en [`external/`](external/README.md) (D81). Consecuencias:

- Los tests del paso 3 corren contra fakes de esos clientes (`tests/Support/`).
- **Con los clientes reales, `Api::create(['payments' => …, 'mailer' => …])` hoy lanza
  `InvalidArgumentException`**, porque espera las interfaces supuestas.
- Adaptarlo toca solo la periferia: reemplazar `external/`, los adapters
  `PayFlowPaymentGateway` y `MailerNotifier`, y los fakes `FakePayFlowClient` y `FakeMailer`.
  Dominio, casos de uso y sus tests no cambian.

## Arquitectura en breve

```
 tests / evaluador
        │
     App\Api ─────────── fachada: traduce arrays ↔ commands, sin lógica
        │
  Application ────────── un caso de uso por clase (BookRoom, CancelBooking, PayBooking, …)
        │                 + puertos: PaymentGateway, Notifier, NotificationOutbox
     Domain ──────────── PHP puro: Booking, Money, TimeSlot, planes (Strategy), errores tipados
        ▲
 Infrastructure ──────── repos en memoria, adapters de PayFlow/Mailer, outbox, ApiFactory
```

- **Hexagonal**: las dependencias apuntan hacia el dominio; los servicios externos entran
  por puertos y adapters. Lo verifican arch tests en cada build.
- **Laravel como capa de entrega y tooling**, no como base del dominio: el spec define
  `App\Api` como entrada y todo vive en memoria.

## Decisiones clave

| Decisión | Por qué |
|---|---|
| `Money` en centavos `int`, half-up en un solo lugar | Con float, 33.30 × 15 % no da el 5.00 del spec |
| Errores como excepciones tipadas con código por módulo; `Api` las traduce | El orden del spec queda explícito en cada caso de uso |
| Plan = composición de estrategias de precio y penalidad registradas | Sumar un plan no toca los existentes (Open/Closed) |
| Horas incluidas de enterprise derivadas de las reservas | Cancelar las devuelve sin estado extra que sincronizar |
| `BookingStatus` enum con transiciones, no patrón State | Con 3 estados sin comportamiento propio, State serían clases vacías |
| Avisos: Domain Events → outbox → `flushNotifications()` | `pay` y `cancel` responden aunque Mailer esté caído |
| Pago idempotente: clave por intento (`b1#1`, `b1#2`…) | Un timeout reintenta sin cobrar dos veces; un rechazo, con clave nueva |
| Resultado incierto → `payment_unavailable` + `booking()` muestra `'payment' => 'to_verify'` | Nunca una excepción interna fuera de `Api`; un cobro oculto deja rastro |
| Clientes externos en `external/`, fuera de `App\` | Se reemplazan cuando lleguen los docs reales sin tocar el dominio |
| Repo limpio: sin DB, modelos ni frontend del skeleton | Cada archivo que queda responde a un requisito |

Detalle por tema en [`docs/DECISIONES.md`](docs/DECISIONES.md). Las 95 decisiones, con
alternativas descartadas y motivo, en la [bitácora](docs/BITACORA.md).

## Estructura

```
src/
  Api.php            Fachada usada por los tests
  Domain/            Shared, Room, Customer, Booking, Plan (reglas comerciales)
  Application/       Casos de uso, Notification/, Port/
  Infrastructure/    Persistence/, Catalog/, Event/, Notification/, Payment/, ApiFactory
external/            Clientes de PayFlow y Mailer (supuestos)
tests/               Unit/, Smoke/ (aceptación del spec), Feature/ (/up), Support/, ArchTest.php
docs/                Decisiones, cobertura del spec, bitácora, planes, trabajo con agentes
```

## Documentación

| Doc | Contenido |
|---|---|
| [`docs/REQUERIMIENTOS.md`](docs/REQUERIMIENTOS.md) | Lo que pide el reto, resumido con nuestras palabras (el oficial es el Notion, D95) |
| [`docs/SPEC-COVERAGE.md`](docs/SPEC-COVERAGE.md) | Cada regla del Notion → el test que la verifica |
| [`docs/DECISIONES.md`](docs/DECISIONES.md) | Decisiones técnicas y patrones, por tema |
| [`docs/BITACORA.md`](docs/BITACORA.md) | Registro cronológico: decisiones D1–D95, tests y reviews |
| [`docs/plans/`](docs/plans/) | Planes aprobados de cada paso |
| [`docs/AGENTS-WORKFLOW.md`](docs/AGENTS-WORKFLOW.md) | Cómo trabajamos con agentes |
| [`CLAUDE.md`](CLAUDE.md) | Instrucciones y restricciones para el agente |
