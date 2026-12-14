# Plan · Paso 1 — Reservas

## Contexto
Primer paso del reto Flexi (Assist 365): núcleo de reservas de salas por hora, en memoria,
expuesto vía la fachada `App\Api`. Los pasos 2 (planes/cancelación) y 3 (pago/avisos) se
construyen encima, así que el diseño aplica las decisiones D25–D40 (`docs/BITACORA.md`):
Hexagonal, un caso de uso por clase, Composition Root manual, VOs para todo, `Money` en
centavos, modelo rico, Domain Events, VO + Specification, excepciones tipadas, Repository,
`PricingPolicy`, `PlanCode` + `PlanCatalog`.

Decisiones nuevas de este plan (usuario): capacidad vía `Room::accepts()` (D41),
base abstracta + una excepción por error (D42), `addCustomer`: `duplicate_id` antes que
`unknown_plan` (D43).

## Reglas del spec (orden de evaluación en `book`)
1. `duplicate_id` — ya existe reserva con ese id.
2. `room_not_found`, luego `customer_not_found`.
3. `invalid_time` — formato `AAAA-MM-DD HH:MM` estricto; mismo día; minutos `:00`/`:30`;
   fin > inicio; duración 1–8 h; inicio ≥ 08:00 y fin ≤ 20:00.
4. `invalid_people` — < 1 o > capacidad.
5. `overlap` — cruce con reserva confirmada de la misma sala (contiguas permitidas).
- Precio = tarifa × horas (medias horas cuentan), half-up al centavo. Montos string `NN.NN`.
- `addCustomer`: `['ok' => true]`; id repetido → `duplicate_id`; plan fuera de catálogo → `unknown_plan`.
- `addRoom`: devuelve nada; id repetido o datos inválidos → excepción (D37–D38).
- `booking($id)`: `['room','customer','start','end','people','status' => 'confirmed','price']` o `null`.

## Diseño (archivos bajo `src/`, `App\…`, `final` + `strict_types`)

**Domain/Shared**
- `Money` — `final readonly`, `int $cents`; `fromString('20.00')` (regex `^\d+\.\d{2}$`),
  `multiplyByFraction(int $num, int $den)` half-up = `intdiv(2·c·num + den, 2·den)`,
  `isPositive()`, `toString()`. Único lugar con redondeo.
- `DomainEvent` (interface) · `RecordsDomainEvents` (trait: `record()`, `pullEvents()`).
- `Exception/DomainRuleViolation` (abstract base, expone `BookingError`/código).

**Domain/Room** — `RoomId`, `Capacity` (≥ 1), `Room` (`accepts(int $people): bool`,
`hourlyRate(): Money` > 0), `RoomRepository` (interface), `Exception/RoomNotFound`,
`Exception/RoomAlreadyExists`.

**Domain/Customer** — `CustomerId`, `PlanCode`, `PlanCatalog` (interface: `has(PlanCode)`),
`Customer`, `CustomerRepository`, `Exception/CustomerNotFound`, `UnknownPlan`,
`CustomerAlreadyExists`.

**Domain/Booking**
- `BookingId`, `BookingStatus` (enum `Confirmed`; se extiende en paso 2), `BookingError`
  (enum string con los códigos del spec).
- `TimeSlot` — `fromStrings($start, $end)`: parseo `!Y-m-d H:i` + round-trip para rechazar
  fechas imposibles; valida reglas del punto 3; `halfHours(): int`, `overlaps(TimeSlot)`
  (intervalo semiabierto → contiguas no se cruzan), `format`.
- `Booking` (agregado raíz) — `Booking::confirm(id, room, customer, slot, people, price)`
  registra `Event/BookingConfirmed`; `isActive()` (bloquea horario).
- `BookingRepository` — `exists(BookingId)`, `find`, `save`, `activeForRoom(RoomId): iterable`.
- `Specification/SlotIsAvailable` — `isSatisfiedBy(RoomId, TimeSlot)` usando el repo.
- `Pricing/PricingPolicy` (interface) · `Pricing/ListPrice` (tarifa × halfHours / 2).
- `Exception/`: `DuplicateBookingId`, `InvalidTime`, `InvalidPeople`, `SlotOverlaps`
  (todas `final`, extienden `DomainRuleViolation`).

**Application**
- `Port/DomainEventPublisher` (interface).
- `Room/RegisterRoom` + `RegisterRoomCommand`; `Customer/RegisterCustomer` + command.
- `Booking/BookRoom` + `BookRoomCommand` (primitivos) — **orden explícito del spec**:
  exists → room → customer → `TimeSlot::fromStrings` → `room->accepts` → `SlotIsAvailable`
  → `PricingPolicy` → `Booking::confirm` → save → publish events. Devuelve `Money`.
- `Booking/GetBooking` → `BookingView` (DTO readonly) o `null`.

**Infrastructure**
- `Persistence/InMemoryRoomRepository`, `InMemoryCustomerRepository`,
  `InMemoryBookingRepository`, `Catalog/InMemoryPlanCatalog` (lista de códigos).
- `Event/InMemoryDomainEventPublisher` (acumula; en paso 3 alimenta el outbox).
- `ApiFactory` — Composition Root: arma todo; registra planes `basic`, `pro`, `enterprise`.

**`src/Api.php`** — `create(array $deps = [])` delega en `ApiFactory`; cada método
convierte input → command, llama al caso de uso, traduce `DomainRuleViolation` →
`['ok' => false, 'error' => code]` y formatea salida. Sin lógica de negocio.

**Arch test** — permitir clases abstractas de excepción base en la regla `toBeFinal`.

## Casos de test (Pest)
- Unit `Domain/Shared/MoneyTest`: formatos válidos/inválidos (`'20'`, `'20.0'`, `'-1.00'`,
  `'abc'`), `1.15 × 3/2 = 1.73`, `33.30 × 15/100 = 5.00`, `20.00 × 3/2 = 30.00`, `toString`.
- Unit `TimeSlotTest` (datasets): válidos `08:00–09:00`, `12:00–20:00`, `08:00–16:00` (8 h);
  inválidos `07:30–09:00`, `09:15–10:00`, `09:00–09:30` (<1 h), `08:00–16:30` (>8 h),
  `19:00–20:30`, fin = inicio, fin < inicio, distinto día, `2026-02-30`, `2026-3-2 9:00`,
  `09:00:00`; `halfHours`; `overlaps`: contiguas no, contenida sí, parcial sí, otro día no.
- Unit IDs/`Capacity`/`PlanCode`: vacíos/≤ 0 rechazados; igualdad por valor.
- Unit `RoomTest` (`accepts` 0, 1, 6, 7), `BookingTest` (estado confirmed, evento registrado
  y `pullEvents` vacía tras leer), `ListPriceTest`, `SlotIsAvailableTest`.
- Unit `Application/BookRoomTest`: un test por error + **orden** (dataset con pares de
  errores simultáneos: gana el primero), evento publicado, precio devuelto.
- Unit `RegisterRoomTest`, `RegisterCustomerTest` (duplicado antes que plan), repos InMemory.
- Smoke `tests/Feature/Paso1Test.php` contra `App\Api`: tabla completa del Notion
  (40.00, overlap, 30.00, invalid_time ×2, invalid_people, 1.73), `booking()` shape y
  `null`, `addCustomer` ok/`unknown_plan`/`duplicate_id`, misma hora en otra sala ok.
- Arch: tests existentes + nueva regla de excepciones.

## Riesgos / decisiones abiertas
- IDs vacíos en `book` (`''`): propuesta → el VO rechaza vacío y `Api` lo traduce al
  error de lookup correspondiente (`room_not_found`/`customer_not_found`); `bookingId`
  vacío → excepción (input corrupto). Se valida en review.
- `BookingStatus` solo `Confirmed`: los estados `cancelled`/`paid` y su patrón (State o no)
  se deciden en pasos 2–3.
- `'0.00'` como tarifa: rechazado por `Room` (tarifa > 0); `Money` sí admite cero
  (enterprise en paso 2).

## Pasos de implementación (TDD; cada uno cierra con `composer check` verde)
1. `Money` + tests (habilita coverage).
2. IDs, `Capacity`, `PlanCode`, `PlanCatalog` + `InMemoryPlanCatalog`.
3. `TimeSlot`.
4. Excepciones + `BookingError`, entidades `Room`, `Customer`, `Booking`, eventos.
5. Repos InMemory, `SlotIsAvailable`, `PricingPolicy`/`ListPrice`, event publisher.
6. Casos de uso `RegisterRoom`, `RegisterCustomer`, `BookRoom`, `GetBooking`.
7. `ApiFactory` + `Api` + smoke `Paso1Test`.
8. Cierre: `/code-review` + skill `review-checklist`, fixes, bitácora (D41–D43 + resultados).

Commits: al cerrar cada paso verde **propongo** el commit y espero OK (sin agrupar
salvo que el usuario lo pida).

## Verificación
- `composer check` (Pint, PHPStan max, Rector, Pest + coverage ≥ 90 %).
- `PAO_DISABLE=1 vendor/bin/pest --coverage` para ver el reporte (objetivo Domain ~100 %).
- `vendor/bin/pest tests/Feature/Paso1Test.php` reproduce la tabla del Notion.
