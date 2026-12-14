# Flexi — Sistema de reservas de salas

Prueba técnica Assist 365. Núcleo de reservas por hora para un coworking, en memoria.
**Stack:** Laravel 13 · PHP 8.3 · Pest 4.

| Paso del reto | Estado |
|---|---|
| 1 · Reservas | ✅ |
| 2 · Planes y cancelación | pendiente |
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
    Customer/          Customer, PlanCode, PlanCatalog, CustomerRepository, CustomerError
    Booking/           Booking (agregado), TimeSlot, BookingRepository, BookingError,
                       Pricing/, Specification/, Event/, Exception/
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
numerada (D1…D71) en [`docs/BITACORA.md`](docs/BITACORA.md).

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
| Strategy | `PricingPolicy` → `ListPrice` | Punto de extensión para los precios por plan del paso 2 (D35, D58) |
| Repository | `*Repository` + `InMemory*Repository` | El dominio no sabe cómo se guarda (D34, D56) |
| Domain Events | `Booking` registra `BookingConfirmed`; el caso de uso lo publica | Base para los avisos del paso 3 (D31, D53, D59) |
| Catálogo registrable | `PlanCatalog` en vez de un enum de planes | Sumar un plan es registrarlo, no modificar código existente (D40) |

### Dinero

`Money` guarda **centavos en `int`**, nunca `float` (D29). Con float, `33.30 × 0.15` da
`4.99499…` y, según la función de formateo, el resultado es `4.99` en vez del `5.00` que
exige el spec. El redondeo half-up vive en un solo método, con aritmética entera exacta.
Los montos aceptan hasta 12 dígitos enteros y las multiplicaciones verifican overflow (D70).

### Tiempo

`TimeSlot` concentra todas las reglas de horario (D49) sobre `DateTimeImmutable` en
**UTC fija**, sin saltos de horario de verano (D47, D48). El parseo es estricto con
verificación de ida y vuelta: rechaza `2026-02-30`, `9:00`, segundos y la `T` de ISO. Usa
intervalos semiabiertos `[inicio, fin)`, así que las reservas contiguas no se cruzan.

### Errores

- Excepciones de dominio tipadas: una clase `final` por error, todas extendiendo
  `DomainRuleViolation` (D33, D42). `Api` las traduce a `['ok' => false, 'error' => código]`
  en un solo lugar (D66).
- **Cada módulo es dueño de sus códigos** (`RoomError`, `CustomerError`, `BookingError`),
  y todos implementan la interfaz `ErrorCode` (D51). `BookRoom` valida en el orden exacto
  del spec y devuelve el primer error (D32).

| Código | Método | Módulo |
|---|---|---|
| `duplicate_id` | `book`, `addCustomer` (y `addRoom` como excepción) | Booking, Customer, Room |
| `room_not_found` | `book` | Room |
| `customer_not_found` | `book` | Customer |
| `invalid_time` | `book` | Booking |
| `invalid_people` | `book` | Room |
| `overlap` | `book` | Booking |
| `unknown_plan` | `addCustomer` | Customer |

### Contrato de `Api` ante input inválido

- `addRoom` no devuelve nada: un id repetido o datos inválidos lanzan excepción (D37, D38, D54).
- Ids vacíos de cliente o reserva son **input corrupto** y lanzan `InvalidArgumentException`
  (D62, D69). Excepciones: una sala o un cliente vacío en `book()` dan `*_not_found`, y un
  plan vacío da `unknown_plan`, porque "no existe" es cierto.
- `Api::create()` rechaza dependencias desconocidas, para que un typo no pase en silencio (D64).

### Lo que se descartó por sobrediseño

Command Bus, Unit of Work, un `Clock` inyectable, una política de horarios separada
(`BookingWindow`), zona horaria por sede, adapters Driving/Driven y una carpeta
`Bootstrap/`. Criterio: no agregar piezas sin un requisito del spec que las pida (D68).
Cada pieza que sí existe se puede rastrear hasta el enunciado (ver la revisión de
sobrediseño en la bitácora).

## Trabajo con agentes

Ver [`CLAUDE.md`](CLAUDE.md) y `docs/AGENTS-WORKFLOW.md` (al final del reto).
