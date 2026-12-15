# Plan · Paso 3 — Pago y notificaciones

## Contexto
Último paso del reto Flexi (Assist 365). Las reservas se pagan con **PayFlow** y el cliente
recibe avisos por **Mailer**; los clientes PHP "ya existen y no se modifican", pero
`docs/payflow.md` y `docs/mailer.md` no llegaron. Se avanza con **clientes supuestos**
(D81) en `external/` (D89), aislados detrás de puertos, para reemplazarlos cuando lleguen
los docs. Base: commit `2118610` (337 tests, coverage 100 %). Decisiones D81–D89 ya en la
bitácora.

## Reglas del spec

**`pay(string $bookingId): array`** — orden de evaluación:
1. `booking_not_found` (inexistente o id vacío, D75).
2. Ya pagada (status `paid`) → **mismo resultado, sin cobrar ni volver a avisar**.
3. `invalid_state`: cancelada (incluye pagada y luego cancelada).
4. Precio `0.00` → pagada **sin llamar a PayFlow**, `transaction => null`.
5. PayFlow: `payment_rejected` (rechazo) / `payment_unavailable` (timeout) → la reserva
   sigue `confirmed`, se puede reintentar.
6. Aprobado → `['ok' => true, 'status' => 'paid', 'transaction' => 'txn_…']`.

`booking()` de pagada: `status paid` + `transaction`. Pagada y cancelada: `status cancelled`,
`fee` **y `transaction`** (D82). Una pagada se cancela con las reglas del paso 2 y sigue
ocupando el horario.

**Avisos** — `booking_paid` `{booking, amount}` (también con `0.00`, D85);
`booking_cancelled` `{booking, fee}` en toda cancelación (D84). `pay`/`cancel` no llaman a
Mailer. `flushNotifications(): int` envía pendientes FIFO, cuenta entregados; si uno falla
queda pendiente (conserva su lugar) y se sigue; un entregado nunca se reenvía.

**Sin dependencia** (D83) — `create()` sin deps sigue funcionando; `pay()` que necesite
cobrar sin `payments`, o un flush con pendientes sin `mailer` → `LogicException`.

## Diseño

**`external/` — clientes supuestos del proveedor (D81, D89)** · `composer.json` autoload
`"PayFlow\\": "external/PayFlow/"`, `"Mailer\\": "external/Mailer/"`; fuera de `App\`, de
PHPStan `src/` y de coverage. Cada archivo con docblock `ASSUMPTION (D81)`.
- `PayFlow\PayFlowClient` (interface): `charge(string $amount, string $idempotencyKey): ChargeResult`;
  lanza `PayFlow\TimeoutException` si no responde a tiempo.
- `PayFlow\ChargeResult` (readonly): `bool $approved`, `?string $transactionId`.
- `Mailer\Mailer` (interface): `send(string $template, array<string, string> $data): void`;
  lanza `Mailer\MailerException` si falla.

**`Domain/Booking/`**
- `BookingStatus`: `+ Paid`; `canBeCancelled` (Paid → true), `occupiesSlot` (Paid → true),
  `canBePaid()` (solo Confirmed). `match` exhaustivos (D76).
- `TransactionId` — VO string no vacío (como los demás ids, `StringIdentifier`).
- `Booking`: `bool $paid`, `?TransactionId $transaction`; `markPaid(?TransactionId)` con
  guarda `canBePaid` → `InvalidBookingState`; status `Paid`; evento
  `Event/BookingPaid(bookingId, customerId, amount)`. `hasBeenPaid()`, `transaction()`.
- `BookingError`: `+ InvalidState`, `PaymentRejected`, `PaymentUnavailable`; excepciones
  `InvalidBookingState::cannotPay(BookingId)`, `PaymentRejected`, `PaymentUnavailable`
  (`DomainRuleViolation`, D87).

**`Application/`**
- `Port/PaymentGateway`: `charge(BookingId $reference, Money $amount): TransactionId`
  (`@throws PaymentRejected|PaymentUnavailable`). La referencia es la clave de idempotencia (D88).
- `Booking/PayBooking(BookingRepository, PaymentGateway, DomainEventPublisher)` +
  `PayBookingCommand` — orden explícito de arriba; devuelve `?TransactionId`. El cobro va
  **antes** de mutar la reserva: si el gateway lanza, nada cambia.
- `BookingView`: `+ bool $paid`, `?string $transaction`.
- `Port/DomainEventSubscriber`: `handle(DomainEvent): void`.
- `Notification/Notification` (readonly: `string $type`, `array<string, string> $data`).
- `Port/NotificationOutbox`: `add(Notification)`, `pending(): array<int, Notification>`
  (FIFO), `markDelivered(int $key)`.
- `Notification/QueueBookingNotifications` implements `DomainEventSubscriber`:
  `BookingPaid` → `booking_paid`, `BookingCancelled` → `booking_cancelled`; ignora el resto (D86).
- `Port/Notifier`: `send(Notification): void` (`@throws NotificationFailed`).
- `Notification/NotificationFailed` (RuntimeException, no es error de negocio).
- `Notification/FlushNotifications(NotificationOutbox, Notifier)`: `handle(): int`.
- Hace falta `BookingCancelled` sin cambios (ya trae `fee`).

**`Infrastructure/`**
- `Event/InMemoryDomainEventPublisher(DomainEventSubscriber ...$subscribers)`: publica a
  cada suscriptor en orden (mantiene `published()`).
- `Notification/InMemoryNotificationOutbox`.
- `Payment/PayFlowPaymentGateway(PayFlowClient)`: `charge(price->toString(), bookingId)`;
  rechazo → `PaymentRejected`, `TimeoutException` → `PaymentUnavailable`; aprobado sin
  `transactionId` → `UnexpectedValueException` (respuesta inválida del proveedor).
- `Notification/MailerNotifier(Mailer)`: captura **solo** `MailerException` → `NotificationFailed`.
- `Payment/MissingPaymentGateway`, `Notification/MissingNotifier`: lanzan `LogicException` (D83).
- `ApiFactory`: `KNOWN_DEPENDENCIES = ['payments', 'mailer']`; valida tipo
  (`PayFlowClient` / `Mailer`, si no `InvalidArgumentException`); un publisher compartido
  con el suscriptor de avisos.

**`Api`** — `pay()` vía `respond()` (`transaction` puede ser `null`: se amplía el tipo);
`flushNotifications(): int` delega; `booking()` agrega `transaction` si `paid` (antes de `fee`).

**Arch tests** — `App\Domain` y `App\Application` no usan `PayFlow` ni `Mailer` (validado
contra una violación real, lección del paso 2).

## Casos de test
- Unit `BookingStatus`: transiciones de `Paid` (dataset).
- Unit `Booking`: `markPaid` con y sin transacción, evento, guarda (cancelada / ya pagada),
  cancelar una pagada conserva `transaction`.
- Unit `PayBooking` (fake de gateway que registra llamadas): cada error y su **orden**
  (pares simultáneos), idempotencia (una sola llamada), `0.00` sin llamar, rechazo/timeout
  dejan `confirmed` y permiten reintento con la misma referencia, publica `BookingPaid`.
- Unit `QueueBookingNotifications`, `FlushNotifications` (orden, fallo intermedio, reintento,
  sin reenvío, conteo), `InMemoryNotificationOutbox`, publisher con suscriptores.
- Unit adapters: `PayFlowPaymentGateway` (aprobado, rechazado, timeout, clave =
  bookingId, monto `'40.00'`, aprobado sin id), `MailerNotifier`, `Missing*`, `ApiFactory`
  (tipo inválido, dep desconocida).
- Smoke `tests/Smoke/Paso3Test.php` con `tests/Support/FakePayFlowClient` y
  `tests/Support/FakeMailer` (implementan las interfaces supuestas; resultados guionados):
  todos los ejemplos del spec de arriba, Mailer caído en `pay`/`cancel`, flush parcial y
  posterior, pagada ocupa horario, `pay` sin `payments` → excepción. `Paso1Test` y
  `Paso2Test` siguen verdes (sin `transaction` en no pagadas).

## Riesgos / decisiones abiertas
- **Contrato supuesto (D81)**: al llegar los docs se reemplazan `external/`, los 2 adapters
  y los 2 fakes; registrar la diferencia en la bitácora.
- Que PayFlow acepte la clave de idempotencia es supuesto: si no, el timeout tras cobro
  queda como riesgo documentado.
- Mailer sin destinatario: el aviso lleva solo `booking`; si el real exige email, cambia `Customer`.
- `composer dump-autoload` corre `artisan package:discover` (post-autoload-dump): esperado.

## Pasos de implementación (TDD; cada uno cierra con `composer check` y commit propuesto)
1. `external/` (clientes supuestos) + autoload + `composer dump-autoload` + arch test.
2. Dominio: `BookingStatus::Paid`, `TransactionId`, `Booking::markPaid`, `BookingPaid`, errores.
3. `PaymentGateway` + `PayBooking` + `BookingView` (`paid`, `transaction`).
4. Avisos en la aplicación: `Notification`, puertos, `QueueBookingNotifications`,
   `FlushNotifications`; publisher con suscriptores + outbox en memoria.
5. Adapters: `PayFlowPaymentGateway`, `MailerNotifier`, `Missing*`.
6. `Api::pay`, `Api::flushNotifications`, `booking()` con `transaction`, `ApiFactory`,
   fakes de soporte + smoke `Paso3Test`.
7. Cierre: `/code-review high` + `review-checklist` + **`/security-review`**, fixes, README
   (pagos, avisos, supuestos D81), `CLAUDE.md` (D81–D89), bitácora; luego limpieza D71 y
   `docs/AGENTS-WORKFLOW.md`.

## Verificación
- `composer check` (Pint, PHPStan max, Rector, Pest con coverage ≥ 90 %) en cada paso.
- `vendor/bin/pest tests/Smoke` reproduce los ejemplos de los pasos 1, 2 y 3.
- Arch test probado con una violación temporal real (y borrada).
