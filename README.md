# Flexi — Sistema de reservas de salas

Prueba técnica Assist 365. Núcleo de reservas por hora para un coworking, en memoria.
**Stack:** Laravel 13 · PHP 8.3 · Pest 4.

| Paso del reto | Estado |
|---|---|
| 1 · Reservas | ✅ |
| 2 · Planes y cancelación | ✅ |
| 3 · Pago y notificaciones | pendiente |

## Requisitos y uso

```bash
export PATH="/opt/homebrew/opt/php@8.3/bin:$PATH"   # PHP 8.3 (macOS/Homebrew)
composer install
composer check            # Pint + PHPStan (max) + Rector + Pest con coverage ≥ 90 %
composer test             # solo tests
```

Coverage requiere `pcov` (o Xdebug). Para ver el reporte completo:
`PAO_DISABLE=1 vendor/bin/pest --coverage`.

## Estructura

```
src/
  Api.php              Fachada usada por los tests: traduce y delega, sin lógica
  Domain/              Reglas de negocio, PHP puro (sin Laravel)
    Shared/            Money, StringIdentifier, DomainEvent, base de excepciones
    Room/              Room, Capacity, RoomRepository, RoomError
    Customer/          Customer, PlanCode, CustomerRepository, CustomerError
    Booking/           Booking (agregado), BookingStatus, TimeSlot, BookingDateTime,
                       BookingRepository, BookingError, Specification/, Event/, Exception/
    Plan/              Plan, PlanCatalog (registro de planes), Pricing/, Cancellation/:
                       reglas comerciales; ningún otro módulo de dominio depende de él
  Application/         Casos de uso (uno por clase) + Port/ (puertos de salida)
  Infrastructure/      Adapters en memoria (Persistence/, Catalog/, Event/) + ApiFactory
tests/
  Unit/                Por clase de dominio, aplicación e infraestructura
  Smoke/               Contra App\Api, sin Laravel: tablas de ejemplos del spec
  Feature/             Solo lo que necesita el framework (health check)
  ArchTest.php         Reglas de arquitectura verificadas en cada build
```

## Decisiones técnicas

Resumen para lectura rápida. Cada decisión, con alternativas descartadas y motivo, está
numerada (D1…D80) en [`docs/BITACORA.md`](docs/BITACORA.md).

### Arquitectura

- **Hexagonal (Ports & Adapters)** (D25). El dominio define puertos (repositorios,
  catálogo de planes); los casos de uso definen los de servicios externos (publicador de
  eventos; en el paso 3, pagos y avisos). Los adapters viven en `Infrastructure/`, el
  nombre más reconocido en PHP/Laravel (D67).
- **Un caso de uso por clase**, con un command de entrada y sin bus (D26).
- **Composition Root manual**: `Api::create()` delega en `Infrastructure\ApiFactory`, que es
  el único lugar que conoce implementaciones concretas (D27). Laravel es infraestructura
  reemplazable: ni el dominio ni `Api` dependen de él, y los arch tests lo verifican.

### Patrones y dónde se usan

| Patrón | Dónde | Por qué |
|---|---|---|
| Value Object | `Money`, `TimeSlot`, `Capacity`, IDs tipados | Reglas en un solo lugar, inmutables; `RoomId` y `CustomerId` no se pueden cruzar (D28) |
| Aggregate Root | `Booking` (referencia sala y cliente por ID) | Protege sus invariantes; agregados desacoplados (D30, D52) |
| Specification | `SlotIsAvailable` | La regla de disponibilidad necesita el repositorio (D32, D57) |
| Strategy | `PricingPolicy` (`ListPrice`, `PercentageDiscount`, `IncludedHours`) y `CancellationPolicy` (`NoticeBasedFee`, `NoFee`) | Cada regla de precio o penalidad es una estrategia parametrizada y reutilizable (D35, D78) |
| Composición de estrategias | `Plan(code, pricing, cancellation)` registrado en `ApiFactory` | Un plan nuevo es una línea de registro; con reglas nuevas, una clase nueva. Ninguna clase existente cambia (D79) |
| Repository | `*Repository` + `InMemory*Repository` | El dominio no sabe cómo se guarda (D34, D56) |
| Domain Events | `Booking` registra `BookingConfirmed` y `BookingCancelled`; el caso de uso los publica | Base para los avisos del paso 3 (D31, D53, D59) |
| Registry | `PlanCatalog` (`has`, `get`) en vez de un enum de planes | Sumar un plan es registrarlo, no modificar código existente (D40, D79) |
| Enum con transiciones | `BookingStatus` (`canBeCancelled`, `occupiesSlot`) | Con pocos estados y sin comportamiento propio, State serían clases vacías (D76) |

### Dinero

`Money` guarda **centavos en `int`**, nunca `float` (D29). Con float, `33.30 × 0.15` da
`4.99499…` y, según la función de formateo, el resultado es `4.99` en vez del `5.00` que
exige el spec. El redondeo half-up vive en un solo método, con aritmética entera exacta.
Los montos aceptan hasta 12 dígitos enteros y las multiplicaciones verifican overflow (D70).

### Planes (paso 2)

- **Precio**: basic paga lista; pro, lista − 15 %; enterprise tiene 10 h incluidas por mes
  calendario, consumidas **por media hora** (D72), y el excedente con 10 % menos. Los
  descuentos siguen la fórmula del spec `monto − redondeo(monto × %)` (`Money::discountedBy`).
- **Horas incluidas derivadas, no acumuladas** (D77): cada reserva guarda las medias horas
  incluidas que consumió (`Quote`, D78) y el uso del mes es la suma de las reservas activas
  del cliente. Cancelar las devuelve sin estado extra que sincronizar.
- **Cancelación**: basic gratis con ≥ 24 h de aviso, si no 50 %; pro gratis con ≥ 2 h, si
  no 25 %; enterprise siempre gratis. La penalidad se calcula sobre el precio pagado.
  Cancelar libera el horario; `booking()` muestra `fee` solo en las canceladas (D73).
- **Sin ciclos entre módulos** (D80): `Booking` recibe precio, horas y penalidad ya
  calculados y no conoce `Plan`; un arch test lo verifica.

### Tiempo

`TimeSlot` concentra todas las reglas de horario (D49) sobre `DateTimeImmutable` en
**UTC fija**, sin saltos de horario de verano (D47, D48). El parseo es estricto con
verificación de ida y vuelta: rechaza `2026-02-30`, `9:00`, segundos y la `T` de ISO. Usa
intervalos semiabiertos `[inicio, fin)`, así que las reservas contiguas no se cruzan.
El parseo vive en `BookingDateTime` y lo comparten los horarios y el momento de
cancelación, que acepta cualquier hora y minuto (D74).

### Errores

- Excepciones de dominio tipadas: una clase `final` por error, todas extendiendo
  `DomainRuleViolation` (D33, D42). `Api` las traduce a `['ok' => false, 'error' => código]`
  en un solo lugar (D66).
- **Cada módulo es dueño de sus códigos** (`RoomError`, `CustomerError`, `BookingError`),
  y todos implementan la interfaz `ErrorCode` (D51). `BookRoom` valida en el orden exacto
  del spec y devuelve el primer error (D32). `CancelBooking` usa el orden
  `booking_not_found` → `already_cancelled` → `invalid_time` → `too_late` (D75).

| Código | Método | Módulo |
|---|---|---|
| `duplicate_id` | `book`, `addCustomer` (y `addRoom` como excepción) | Booking, Customer, Room |
| `room_not_found` | `book` | Room |
| `customer_not_found` | `book` | Customer |
| `invalid_time` | `book`, `cancel` | Booking |
| `invalid_people` | `book` | Room |
| `overlap` | `book` | Booking |
| `unknown_plan` | `addCustomer` | Customer |
| `booking_not_found` | `cancel` | Booking |
| `already_cancelled` | `cancel` | Booking |
| `too_late` | `cancel` | Booking |

### Contrato de `Api` ante input inválido

Principio (D75): **si un código del spec describe el problema, se usa ese código; si
ninguno lo describe, es input corrupto y se lanza una excepción.**

- `addRoom` no devuelve nada: un id repetido o datos inválidos lanzan excepción (D37, D38, D54).
- Ids vacíos de cliente o reserva son **input corrupto** y lanzan `InvalidArgumentException`
  (D62, D69). Excepciones: una sala o un cliente vacío en `book()` dan `*_not_found`, y un
  plan vacío da `unknown_plan`, porque "no existe" es cierto. En `cancel()`, un id vacío da
  `booking_not_found` y un `$at` mal formado da `invalid_time` (D75).
- `Api::create()` rechaza dependencias desconocidas, para que un typo no pase en silencio (D64).

### Lo que se descartó por sobrediseño

Command Bus, Unit of Work, un `Clock` inyectable, una política de horarios separada
(`BookingWindow`), zona horaria por sede, adapters Driving/Driven y una carpeta
`Bootstrap/`. Criterio: no agregar piezas sin un requisito del spec que las pida (D68).
Cada pieza que sí existe se puede rastrear hasta el enunciado (ver la revisión de
sobrediseño en la bitácora).

## Trabajo con agentes

Ver [`CLAUDE.md`](CLAUDE.md) y `docs/AGENTS-WORKFLOW.md` (al final del reto).
