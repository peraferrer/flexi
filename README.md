# Flexi — Sistema de reservas de salas

Prueba técnica Assist 365. Núcleo de reservas por hora para un coworking, en memoria.
**Stack:** Laravel 13 · PHP 8.3 · Pest 4.

| Paso del reto | Estado |
|---|---|
| 1 · Reservas | ✅ |
| 2 · Planes y cancelación | ✅ |
| 3 · Pago y notificaciones | ✅ (con clientes de PayFlow y Mailer supuestos, ver abajo) |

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
  Application/         Casos de uso (uno por clase), Notification/ (avisos) + Port/ (puertos de salida)
  Infrastructure/      Adapters en memoria (Persistence/, Catalog/, Event/, Notification/),
                       Payment/ y Notification/ sobre PayFlow y Mailer + ApiFactory
external/              Clientes de PayFlow y Mailer (supuestos, fuera de App\, D81, D89)
bootstrap/, public/,   Lo mínimo de Laravel para arrancar y responder /up (D92, D93):
config/, storage/      sin DB, modelos, rutas web ni frontend
tests/
  Unit/                Por clase de dominio, aplicación e infraestructura
  Smoke/               Contra App\Api, sin Laravel: tablas de ejemplos del spec
  Feature/             Solo lo que necesita el framework (health check)
  Support/             Dobles: fakes de PayFlow/Mailer y de los puertos de pago y aviso
  ArchTest.php         Reglas de arquitectura verificadas en cada build
```

## Decisiones técnicas

Resumen para lectura rápida. Cada decisión, con alternativas descartadas y motivo, está
numerada (D1…D93) en [`docs/BITACORA.md`](docs/BITACORA.md).

### Arquitectura

- **Hexagonal (Ports & Adapters)** (D25). El dominio define puertos (repositorios,
  catálogo de planes); los casos de uso definen los de servicios externos (publicador de
  eventos, `PaymentGateway`, `Notifier`, `NotificationOutbox`). Los adapters viven en `Infrastructure/`, el
  nombre más reconocido en PHP/Laravel (D67).
- **Un caso de uso por clase**, con un command de entrada y sin bus (D26).
- **Composition Root manual**: `Api::create()` delega en `Infrastructure\ApiFactory`, que es
  el único lugar que conoce implementaciones concretas (D27).
- **Laravel como capa de entrega, no como base del dominio** (D93): `Domain` y
  `Application` son PHP puro; Laravel aporta arranque, `/up` y tooling (Larastan, Pint,
  Rector-Laravel, Pest). El spec define `App\Api` como entrada y todo en memoria: no hay
  HTTP, DB, colas ni mail de Laravel que aprovechar. Si mañana hay HTTP, un controller llama
  a los casos de uso; si hay DB, Eloquent es un adapter más de un repositorio. Los arch tests
  verifican que el dominio no use `Illuminate`.
- **Repo limpio** (D92): del skeleton se quitó todo lo que el reto no usa (DB, `User`,
  frontend, rutas de ejemplo, config de servicios y 4 dependencias). Cada archivo que queda
  responde a un requisito.

### Patrones y dónde se usan

| Patrón | Dónde | Por qué |
|---|---|---|
| Value Object | `Money`, `TimeSlot`, `Capacity`, IDs tipados | Reglas en un solo lugar, inmutables; `RoomId` y `CustomerId` no se pueden cruzar (D28) |
| Aggregate Root | `Booking` (referencia sala y cliente por ID) | Protege sus invariantes; agregados desacoplados (D30, D52) |
| Specification | `SlotIsAvailable` | La regla de disponibilidad necesita el repositorio (D32, D57) |
| Strategy | `PricingPolicy` (`ListPrice`, `PercentageDiscount`, `IncludedHours`) y `CancellationPolicy` (`NoticeBasedFee`, `NoFee`) | Cada regla de precio o penalidad es una estrategia parametrizada y reutilizable (D35, D78) |
| Composición de estrategias | `Plan(code, pricing, cancellation)` registrado en `ApiFactory` | Un plan nuevo es una línea de registro; con reglas nuevas, una clase nueva. Ninguna clase existente cambia (D79) |
| Repository | `*Repository` + `InMemory*Repository` | El dominio no sabe cómo se guarda (D34, D56) |
| Domain Events + suscriptor | `Booking` registra `BookingConfirmed`, `BookingPaid` y `BookingCancelled`; el caso de uso los publica y `QueueBookingNotifications` los convierte en avisos | Los casos de uso no conocen los avisos; un aviso nuevo no toca casos de uso (D31, D86) |
| Outbox | `NotificationOutbox` + `FlushNotifications` | `pay` y `cancel` solo encolan: responden aunque Mailer esté caído; el envío es FIFO y reintentable (D86) |
| Adapter | `PayFlowPaymentGateway`, `MailerNotifier` | Los clientes externos no se modifican: se adaptan a puertos propios (D36, D81) |
| Null Object | `MissingPaymentGateway`, `MissingNotifier` | `Api::create()` sin dependencias sigue sirviendo a los pasos 1 y 2; usar la que falta es un error de configuración (D83) |
| Registry | `PlanCatalog` (`has`, `get`) en vez de un enum de planes | Sumar un plan es registrarlo, no modificar código existente (D40, D79) |
| Enum con transiciones | `BookingStatus` (`canBeCancelled`, `canBePaid`, `occupiesSlot`) | Con pocos estados y sin comportamiento propio, State serían clases vacías (D76) |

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

### Pago y avisos (paso 3)

- **Contrato supuesto** (D81): `docs/payflow.md` y `docs/mailer.md` no se compartieron.
  Los clientes se modelaron en `external/` (namespaces `PayFlow\`, `Mailer\`, fuera de
  `App\`, D89) y solo `Infrastructure` los usa (arch test). Cuando lleguen los reales se
  reemplazan esa carpeta, los 2 adapters y los 2 fakes; dominio, casos de uso y sus tests no
  cambian. Ver `external/README.md`.
- **`pay()`**, en orden: `booking_not_found` → ya pagada devuelve el mismo resultado sin
  cobrar → `invalid_state` si está cancelada → precio `0.00` queda pagada sin llamar a
  PayFlow (`transaction => null`) → cobro (`payment_rejected` / `payment_unavailable`).
  El cobro ocurre **antes** de tocar la reserva: si falla, sigue `confirmed` y reintentable.
- **Sin cobro doble** (D88, D90): la reserva pagada responde con su resultado, y cada
  intento de pago viaja a PayFlow con una clave de idempotencia `{bookingId}#{n}`. Tras un
  **rechazo** se usa una clave nueva (un gateway responde una clave usada con el mismo
  rechazo); tras un **resultado incierto** se reusa la misma, así un timeout que ocultó un
  cobro exitoso no se cobra dos veces (probado en el smoke). Que PayFlow acepte la clave es
  parte del supuesto.
- **Resultado incierto** (D91): timeout o aprobación sin transacción → `payment_unavailable`
  (nunca una excepción fuera de `Api`); la reserva sigue `confirmed` y queda marcada
  "pago por verificar", también si después se cancela. Conciliación y reembolso quedan
  fuera del alcance (el spec excluye reembolsos).
- **Límite conocido**: la clave parte del `bookingId`, único dentro de una instancia en
  memoria; si se reutilizara entre reinicios con el mismo PayFlow, la clave chocaría. En un
  sistema persistido el id es único.
- Una reserva pagada se cancela con las reglas del paso 2 y `booking()` conserva su
  `transaction` (D82). Toda cancelación y todo pago (también `0.00`) generan aviso (D84, D85).
- **Avisos**: `pay` y `cancel` no llaman a Mailer; `flushNotifications()` entrega en orden,
  deja pendiente el que falla (conserva su lugar) y nunca reenvía uno entregado. El adapter
  solo captura la falla propia de Mailer: cualquier otro error es un bug y sale. La entrega
  es **al menos una vez**: si Mailer entregara y después fallara, el aviso se reintenta (el
  contrato supuesto no tiene clave de deduplicación).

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
  `booking_not_found` → `already_cancelled` → `invalid_time` → `too_late` (D75);
  `PayBooking`, el de la sección de pago.
- Los errores de pago son excepciones tipadas como las demás (D87). Las fallas técnicas
  (`NotificationFailed`, respuesta inválida del proveedor) no son códigos del spec.

| Código | Método | Módulo |
|---|---|---|
| `duplicate_id` | `book`, `addCustomer` (y `addRoom` como excepción) | Booking, Customer, Room |
| `room_not_found` | `book` | Room |
| `customer_not_found` | `book` | Customer |
| `invalid_time` | `book`, `cancel` | Booking |
| `invalid_people` | `book` | Room |
| `overlap` | `book` | Booking |
| `unknown_plan` | `addCustomer` | Customer |
| `booking_not_found` | `cancel`, `pay` | Booking |
| `already_cancelled` | `cancel` | Booking |
| `too_late` | `cancel` | Booking |
| `invalid_state` | `pay` | Booking |
| `payment_rejected` | `pay` | Booking |
| `payment_unavailable` | `pay` | Booking |

### Contrato de `Api` ante input inválido

Principio (D75): **si un código del spec describe el problema, se usa ese código; si
ninguno lo describe, es input corrupto y se lanza una excepción.**

- `addRoom` no devuelve nada: un id repetido o datos inválidos lanzan excepción (D37, D38, D54).
- Ids vacíos de cliente o reserva son **input corrupto** y lanzan `InvalidArgumentException`
  (D62, D69). Excepciones: una sala o un cliente vacío en `book()` dan `*_not_found`, y un
  plan vacío da `unknown_plan`, porque "no existe" es cierto. En `cancel()`, un id vacío da
  `booking_not_found` y un `$at` mal formado da `invalid_time` (D75).
- `Api::create()` rechaza dependencias desconocidas, para que un typo no pase en silencio (D64),
  y `payments` / `mailer` de otro tipo. Sin ellas, `pay()` que necesite cobrar o un flush con
  avisos pendientes lanzan `LogicException` (D83).
- En `pay()`, un id vacío da `booking_not_found` (D75).

### Lo que se descartó por sobrediseño

Command Bus, Unit of Work, un `Clock` inyectable, una política de horarios separada
(`BookingWindow`), zona horaria por sede, adapters Driving/Driven y una carpeta
`Bootstrap/`. Criterio: no agregar piezas sin un requisito del spec que las pida (D68).
Cada pieza que sí existe se puede rastrear hasta el enunciado (ver la revisión de
sobrediseño en la bitácora).

## Trabajo con agentes

Ver [`CLAUDE.md`](CLAUDE.md) y `docs/AGENTS-WORKFLOW.md` (al final del reto).
