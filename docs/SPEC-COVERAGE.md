# Cobertura del spec

Cada regla del Notion "Assist 365" y el test que la verifica. Los **smoke tests**
(`tests/Smoke/PasoNTest.php`) usan `App\Api` igual que los tests del evaluador, sin
arrancar Laravel. Los **unit tests** cubren los mismos casos regla por regla, con más bordes.

```bash
vendor/bin/pest tests/Smoke                 # aceptación: los 3 pasos
vendor/bin/pest tests/Smoke --filter=Paso2  # un paso
```

Las reglas, resumidas, están en [`REQUERIMIENTOS.md`](REQUERIMIENTOS.md). Las interpretaciones de huecos del spec (D-números) están en
[`DECISIONES.md`](DECISIONES.md) y el porqué de cada una, en la [bitácora](BITACORA.md).

## Paso 1 · Reservas — `tests/Smoke/Paso1Test.php`

| Regla del spec | Smoke (describe → caso) | Unit |
|---|---|---|
| Tabla de ejemplos (40.00, `overlap`, 30.00, `invalid_time` ×2, `invalid_people`) | spec examples → *replays the Notion table in order* | `BookRoomTest` |
| Redondeo half-up: tarifa 1.15 × 1,5 h = 1.73 | spec examples → *rounds half up* | `MoneyTest`, `ListPriceTest` |
| `booking()` con la forma exacta, o `null` | booking() → *exact spec shape* / *returns null* | `GetBookingTest` |
| 1 · `duplicate_id` | book() errors → *every error code* `duplicate_id` | `BookRoomTest` |
| 2 · `room_not_found` / `customer_not_found` | book() errors → *every error code* | `BookRoomTest` |
| 3 · `invalid_time`: formato `AAAA-MM-DD HH:MM`, mismo día, `:00`/`:30`, fin > inicio, 1 a 8 h, 08:00–20:00 (puede terminar 20:00) | book() time rules → *accepts every valid slot* (4) / *rejects every invalid slot* (14) | `TimeSlotTest` (34 casos), `BookingDateTimeTest` |
| 4 · `invalid_people`: < 1 o > capacidad | book() errors → *every error code*; spec examples | `CapacityTest`, `BookRoomTest` |
| 5 · `overlap`; reservas seguidas permitidas | book() errors → *every error code* / *contiguous bookings* | `TimeSlotTest`, `SlotIsAvailableTest` |
| Orden: se devuelve el primer error que aplique | book() error order → *first error in spec order* (5 pares) | `BookRoomTest` |
| `addCustomer` con planes `basic`, `pro`, `enterprise` | addCustomer() → *every offered plan* | `RegisterCustomerTest` |

## Paso 2 · Planes y cancelación — `tests/Smoke/Paso2Test.php`

| Regla del spec | Smoke (describe → caso) | Unit |
|---|---|---|
| `basic`: precio de lista | pricing by plan → *basic the list price* | `ListPriceTest` |
| `pro`: −15 %, `monto − redondeo(monto × %)`: 33.30 → 28.30 | pricing by plan → *pro 15 % off* | `PercentageDiscountTest`, `MoneyTest` |
| `enterprise`: 10 h por mes calendario; excedente −10 %; ejemplo 9 h + 3 h = 36.00 | pricing by plan → *enterprise with 9 h used pays 36.00* | `IncludedHoursTest` |
| Mes según la fecha de inicio | pricing by plan → *fresh 10 h allowance in the next month* | `IncludedHoursTest` |
| Cancelar devuelve las horas incluidas sin cambiar otros precios | after cancelling → *gives enterprise its included hours back* | `IncludedHoursTest` |
| `cancel()` → `['ok' => true, 'fee' => …]` | cancel() fees by plan | `CancelBookingTest` |
| Errores en orden: `booking_not_found`, `already_cancelled`, `too_late` (`$at` ≥ inicio) | cancel() errors → *each spec error code* / *cancelling twice* / *invalid_time before too_late* | `CancelBookingTest`, `BookingTest` |
| Penalidad basic: 0 con ≥ 24 h, si no 50 % | cancel() fees → *basic: exactly 24 h* / *23:59 h* | `CancellationPoliciesTest` |
| Penalidad pro: 0 con ≥ 2 h, si no 25 % | cancel() fees → *pro: exactly 2 h* / *1:59 h* | `CancellationPoliciesTest` |
| Penalidad enterprise: siempre 0 | cancel() fees → *enterprise: a minute before* | `CancellationPoliciesTest` |
| Porcentajes redondeados half-up | cancel() fees → *25 % of 37.74 = 9.44* | `MoneyTest` |
| `booking()` cancelada: `status cancelled` + `fee` | after cancelling → *cancelled with its fee* | `GetBookingTest` |
| El horario queda libre | after cancelling → *frees the slot* | `SlotIsAvailableTest` |
| `addCustomer` con plan inexistente → `unknown_plan` | (paso 1) addCustomer() → *rejects unknown plans* | `RegisterCustomerTest` |
| Sumar planes sin tocar los existentes | — (diseño) | `PlanTest`, `InMemoryPlanCatalogTest`; ver D79 |

## Paso 3 · Pago y notificaciones — `tests/Smoke/Paso3Test.php`

Usa fakes de los clientes **supuestos** de PayFlow y Mailer (`tests/Support/`), ver
[la advertencia del README](../README.md#paso-3-clientes-de-payflow-y-mailer-supuestos).

| Regla del spec | Smoke (describe → caso) | Unit |
|---|---|---|
| `Api::create(['payments' => …, 'mailer' => …])` | Api::create() with step 3 dependencies | `MissingDependenciesTest` |
| `pay()` aprobado → `status paid` + `transaction`; `booking()` lo muestra | pay() → *pays through PayFlow* | `PayBookingTest`, `PayFlowPaymentGatewayTest` |
| `booking_not_found` | pay() → *booking_not_found for unknown or blank ids* | `PayBookingTest` |
| `invalid_state` si está cancelada | pay() → *invalid_state for a cancelled booking* | `PayBookingTest`, `BookingTest` |
| `payment_rejected` / `payment_unavailable` → sigue `confirmed` y se puede reintentar | pay() → *confirmed and retryable when PayFlow rejects or times out* | `PayBookingTest`, `PayFlowPaymentGatewayTest` |
| Ya pagada → mismo resultado sin cobrar otra vez | pay() → *same result without charging again*; *timeout hid a successful charge* | `PayBookingTest` |
| Precio 0.00 → pagada sin PayFlow, `transaction => null` | pay() → *0.00 booking … without calling PayFlow* | `PayBookingTest` |
| Pagada se cancela con reglas del paso 2 | paid bookings → *cancelled with step 2 rules* | `BookingTest` |
| Aviso `booking_paid` `{booking, amount}` y `booking_cancelled` `{booking, fee}` | notifications → *delivers pending notices in order* / *every cancellation and every payment* | `QueueBookingNotificationsTest` |
| `pay`/`cancel` no llaman a Mailer y responden aunque esté caído | notifications → *only queue notices … with Mailer down* | `FlushNotificationsTest` |
| `flushNotifications()` envía en orden y devuelve cuántos | notifications → *in order and returns how many* | `FlushNotificationsTest` |
| Si Mailer falla, queda pendiente y se sigue con los demás | notifications → *keeps a failed notice pending* | `FlushNotificationsTest` |
| Un aviso entregado no se reenvía | notifications → *never sends a delivered notice again* | `FlushNotificationsTest`, `InMemoryNotificationOutboxTest` |

## Más allá del spec

Casos que el spec no pide pero el diseño protege, cada uno con su decisión:
input vacío o corrupto (D62, D69, D75), montos absurdos y overflow (D70), dependencias
desconocidas o de otro tipo (D64, D83), timeout que ocultó un cobro (D88), clave por
intento tras un rechazo (D90), resultado incierto visible en `booking()` (D91, D94), y reglas de arquitectura
verificadas en cada build (`tests/ArchTest.php`).
