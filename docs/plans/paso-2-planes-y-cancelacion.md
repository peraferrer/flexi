# Plan · Paso 2 — Planes y cancelación

## Contexto
Segundo paso del reto Flexi (Assist 365). El precio y la cancelación pasan a depender del
plan del cliente, y "el negocio quiere sumar planes nuevos sin tocar los que ya existen".
Se construye sobre el paso 1 (commit `182025b`, 211 tests, coverage 100 %) aplicando las
decisiones D72–D79 y la nueva M1 (D80): **módulo `Domain/Plan`** para evitar la dependencia
circular Customer ↔ Booking.

## Reglas del spec

**Precio** (precio de lista = tarifa × horas, paso 1; descuentos: `monto − redondeo(monto × %)`, half-up)
1. `basic`: lista. 2. `pro`: −15 % (33.30 → 28.30).
3. `enterprise`: 10 h incluidas por mes calendario (mes de la fecha de inicio), consumidas
   **por media hora** (D72) en orden de reserva; excedente = tarifa × horas excedentes,
   redondeado, −10 %. Ej.: 9 h usadas + 3 h → 1 h incluida + 2 h a 36.00. Cancelar devuelve
   las horas incluidas sin cambiar precios de otras reservas.

**`cancel(string $bookingId, string $at): array`** — errores en orden:
`booking_not_found` → `already_cancelled` → `invalid_time` (`$at` mal formado, D75) →
`too_late` (`$at` ≥ inicio). `$at` = `AAAA-MM-DD HH:MM` estricto, cualquier hora/minuto (D74).
Penalidad sobre el precio (half-up): basic 0 si faltan ≥ 24 h, si no 50 %; pro 0 si ≥ 2 h,
si no 25 %; enterprise siempre 0. Éxito: `['ok' => true, 'fee' => '10.00']`.
Después: `booking()` muestra `status => cancelled` y `fee` (solo canceladas, D73); el
horario queda libre. `bookingId` vacío → `booking_not_found` (principio de D75).

## Diseño

**`Domain/Plan/` (nuevo módulo, D79/D80)** — depende de Booking/Room/Customer; ningún
módulo de dominio depende de él (arch test).
- `Plan` — `final readonly`: `PlanCode`, `PricingPolicy`, `CancellationPolicy`.
- `PlanCatalog` (movido desde Customer) — `has(PlanCode)`, `get(PlanCode): Plan`.
- `Pricing/PricingPolicy` (movido desde Booking) — `price(Room, Customer, TimeSlot): Quote` (D78).
- `Pricing/Quote` — `Money $price`, `int $includedHalfHours`.
- `Pricing/ListPrice` (movido) · `Pricing/PercentageDiscount(int $percent)` ·
  `Pricing/IncludedHours(BookingRepository, int $hours, int $excessDiscountPercent)`:
  usado = Σ `includedHalfHours` de reservas activas del cliente con inicio en el mismo mes
  (D77); incluidas = min(disponibles, halfHours); excedente con descuento.
- `Cancellation/CancellationPolicy` — `fee(Booking, DateTimeImmutable $at): Money`.
- `Cancellation/NoticeBasedFee(int $freeNoticeHours, int $feePercent)` · `Cancellation/NoFee`.

**`Domain/Shared/Money`** — `percentage(int)` (= `multiplyByFraction(p, 100)`),
`subtract(Money)` (no negativo), `discountedBy(int)` (detalles D68).

**`Domain/Booking/`**
- `BookingStatus`: `+ Cancelled`; `canBeCancelled()`, `occupiesSlot()` (D76).
- `Booking`: guarda `includedHalfHours`; `confirm(..., Money $price, int $includedHalfHours)`
  (sin depender de `Quote`); `isActive()`; `hasStartedBy($at)`; `cancel($at, Money $fee)`
  con guardas de invariante (ya cancelada, ya empezó) → estado `Cancelled`, `fee`, evento
  `Event/BookingCancelled(bookingId, fee)`.
- `BookingError`: `+ NotFound`, `AlreadyCancelled`, `TooLate`; excepciones
  `BookingNotFound::withId(string)`, `AlreadyCancelled`, `TooLateToCancel`.
- `BookingRepository::forCustomer(CustomerId): list<Booking>`.
- `SlotIsAvailable`: ignora reservas inactivas (canceladas liberan el horario).
- Parseo estricto de fecha extraído de `TimeSlot` a `BookingDateTime::parse()` (reusado por
  `TimeSlot` y `CancelBooking`; lanza `InvalidTime`).

**`Application/`**
- `BookRoom`: `PricingPolicy` → `PlanCatalog`; precio = `plan->pricing()->price(...)`.
- `Booking/CancelBooking` + `CancelBookingCommand` — orden explícito: find (vacío → not
  found) → `isCancelled` → parse `$at` → `hasStartedBy` → fee vía
  `plan->cancellation()` → `booking->cancel()` → save → publish → devuelve `Money`.
- `BookingView`: `+ ?string $fee`.
- `RegisterCustomer`: usa `Plan\PlanCatalog::has()` (sin cambios de lógica).

**`Infrastructure/`** — `InMemoryPlanCatalog` guarda `Plan`s; `InMemoryBookingRepository::forCustomer`;
`ApiFactory` registra: basic = `ListPrice` + `NoticeBasedFee(24, 50)`; pro =
`PercentageDiscount(15)` + `NoticeBasedFee(2, 25)`; enterprise = `IncludedHours($bookings, 10, 10)` + `NoFee`.

**`Api`** — `cancel()` vía `respond()`; `booking()` agrega `fee` solo si está cancelada.

**Arch tests** — Booking/Room/Customer no usan `App\Domain\Plan`.

## Casos de test
- Unit `Money`: `percentage`, `subtract` (negativo → excepción), `discountedBy` (33.30 −15 % = 28.30).
- Unit estrategias: `PercentageDiscount`; `IncludedHours` (0 usadas, 9 h + 3 h = 36.00,
  9,5 h + 1 h, todo incluido = 0.00, otro mes resetea, canceladas no suman, otro cliente no
  suma); `NoticeBasedFee` (exactamente 24 h → 0, 23:59 → 50 %, 2 h/25 %, redondeo); `NoFee`.
- Unit `Booking`: cancelar (estado, fee, evento), ya cancelada, `at` = inicio / después → too late,
  `isActive`; `BookingStatus` transiciones; `SlotIsAvailable` ignora canceladas.
- Unit `CancelBooking`: cada error + **orden** (pares simultáneos), fee por plan, guarda y publica.
- Unit `BookRoom`: precio por plan vía catálogo.
- Smoke `tests/Smoke/Paso2Test.php`: pro 28.30; enterprise 9 h + 3 h → 36.00; cancelar
  devuelve horas; mes siguiente resetea; fees basic/pro/enterprise con bordes; errores de
  `cancel` en orden; `booking()` cancelada con `fee`; horario liberado se puede re-reservar;
  `Paso1Test` sigue verde.

## Riesgos / decisiones abiertas
- Mover `PlanCatalog`, `PricingPolicy` y `ListPrice` a `Domain/Plan` es un refactor: se hace
  en un paso propio con tests verdes antes de sumar comportamiento.
- `CancelBooking` chequea el orden con métodos de consulta de `Booking` y `Booking::cancel()`
  repite las guardas como invariante (defensa, no duplica decisiones de negocio).
- Cliente inexistente al cancelar (no debería ocurrir): `LogicException`.

## Pasos de implementación (TDD; cada uno cierra con `composer check` y commit propuesto)
1. Refactor: módulo `Domain/Plan` (mover `PlanCatalog`, `PricingPolicy`, `ListPrice`) + arch test.
2. `Money` (`percentage`, `subtract`, `discountedBy`) + `Quote`; `PricingPolicy` devuelve `Quote`.
3. `Plan` + catálogo con `get()`; `BookRoom` precio vía plan; `Booking` guarda `includedHalfHours`.
4. Estrategias de precio: `PercentageDiscount`, `IncludedHours` (+ `forCustomer`).
5. Estados y cancelación en el dominio: `BookingStatus`, `Booking::cancel`, errores, evento,
   `BookingDateTime`, `SlotIsAvailable` con activas; `NoticeBasedFee`, `NoFee`.
6. `CancelBooking` + `BookingView.fee`.
7. `Api::cancel`, registro de planes en `ApiFactory`, smoke `Paso2Test`.
8. Cierre: `/code-review high` + `review-checklist`, fixes, README (principio de contrato
   D75, planes), bitácora.

## Verificación
- `composer check` (Pint, PHPStan max, Rector, Pest con coverage ≥ 90 %) en cada paso.
- `vendor/bin/pest tests/Smoke` reproduce los ejemplos del Notion de los pasos 1 y 2.
- `PAO_DISABLE=1 vendor/bin/pest --coverage` para el reporte.
