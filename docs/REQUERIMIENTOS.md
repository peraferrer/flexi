# Requerimientos

Resumen de lo que pide el reto, **escrito con nuestras palabras** a partir del enunciado
de Assist 365 en Notion.

> **El texto oficial es el Notion.** Este documento no es una copia: el repo es
> público y el enunciado es material del evaluador, así que no se reproduce textual
> (D95). Si hay diferencias, vale el Notion. Las interpretaciones de huecos del spec
> están en [`DECISIONES.md`](DECISIONES.md); qué test verifica cada regla, en
> [`SPEC-COVERAGE.md`](SPEC-COVERAGE.md).

## Marco

- **Stack:** Laravel 13 y PHP 8.3.
- **Entregables:** un README con las decisiones técnicas y los patrones, y un documento de
  cómo se trabajó con agentes.
- **Producto:** núcleo de reservas de salas de reunión por hora para un coworking,
  construido desde cero en `src/`.
- **Entrada:** `App\Api` es la única pieza fija. Los tests la usan como si fuera la capa
  HTTP: recibe y devuelve datos simples, y **no lleva lógica**. El resto (dominio,
  aplicación, infraestructura) va en clases propias bajo `src/`, una por archivo.
- **Persistencia:** todo en memoria, sin base de datos.
- **Formatos:** fechas como `2026-03-02 09:00`; montos como strings con 2 decimales.

## Paso 1 · Reservas

**`Api`**

| Método | Devuelve |
|---|---|
| `create(array $deps = [])` | Una instancia lista; ahí se arman las dependencias |
| `addRoom($roomId, $capacity, $hourlyRate)` | Nada; la tarifa llega como string (`"20.00"`) |
| `addCustomer($customerId, $plan)` | `['ok' => true]`; planes `basic`, `pro`, `enterprise` |
| `book($bookingId, $roomId, $customerId, $start, $end, $people)` | `['ok' => true, 'price' => …]` o `['ok' => false, 'error' => …]` |
| `booking($bookingId)` | `room`, `customer`, `start`, `end`, `people`, `status` (`confirmed`), `price`; o `null` |

**Errores de `book`, en orden** (se devuelve el primero que aplica):

1. `duplicate_id`: el id de reserva ya existe.
2. `room_not_found` / `customer_not_found`.
3. `invalid_time`: formato `AAAA-MM-DD HH:MM`; inicio y fin el mismo día; solo `:00` o
   `:30`; fin posterior al inicio; entre 1 y 8 horas; dentro de 08:00–20:00 (terminar
   a las 20:00 vale).
4. `invalid_people`: menos de 1 o más que la capacidad de la sala.
5. `overlap`: se cruza con otra reserva confirmada de la sala. Que una termine cuando la
   otra empieza está permitido.

**Precio:** tarifa × horas (las medias horas cuentan), redondeado al centavo con mitad
hacia arriba. En este paso todos los planes pagan lo mismo.

**Ejemplos** (sala con capacidad 6 y tarifa `20.00`):

| Reserva | Resultado |
|---|---|
| 09:00–11:00, 4 personas | ok, `40.00` |
| 10:00–12:00, otra reserva | `overlap` |
| 11:00–12:30 | ok, `30.00` |
| 07:30–09:00 | `invalid_time` |
| 09:15–10:00 | `invalid_time` |
| 7 personas | `invalid_people` |
| Tarifa `1.15`, 1,5 h | ok, `1.73` |

## Paso 2 · Planes y cancelación

El precio y la cancelación dependen del plan, y tiene que poder sumarse un plan nuevo
**sin modificar los existentes**. El precio de lista es el del paso 1.

| Plan | Precio | Penalidad al cancelar |
|---|---|---|
| `basic` | Precio de lista | 0 con 24 h o más de anticipación; si no, 50 % del precio |
| `pro` | 15 % de descuento | 0 con 2 h o más; si no, 25 % del precio |
| `enterprise` | 10 h incluidas por mes calendario (según el inicio); el excedente, con 10 % de descuento | Siempre 0 |

- **Descuentos:** precio = monto − redondeo(monto × %), con mitad hacia arriba. Ejemplo
  `pro`: `33.30` → descuento `5.00` → `28.30`.
- **Horas incluidas:** se consumen en el orden de las reservas. Si una se cancela, sus
  horas vuelven a estar disponibles sin cambiar el precio de las demás. Ejemplo: tarifa
  `20.00`, 9 h ya usadas en el mes, reserva de 3 h → 1 h incluida + 2 h a `36.00`.
- **Penalidad:** los porcentajes se redondean al centavo con mitad hacia arriba.

**`cancel(string $bookingId, string $at): array`** → `['ok' => true, 'fee' => …]` o error.

- Errores en orden: `booking_not_found`, `already_cancelled`, `too_late` (si `$at` es
  igual o posterior al inicio).
- Después de cancelar, `booking()` muestra `status` `cancelled` y `fee`, y el horario
  queda libre.
- `addCustomer` con un plan inexistente → `['ok' => false, 'error' => 'unknown_plan']`.

## Paso 3 · Pago y notificaciones

El pago va por **PayFlow** y los avisos por **Mailer**, dos servicios externos cuyos
clientes PHP ya existen y **no se modifican**. Los tests los inyectan con
`Api::create(['payments' => …, 'mailer' => …])`.

> El enunciado remite a `docs/payflow.md` y `docs/mailer.md` para el uso de esos
> clientes. **No se recibieron**: los clientes se modelaron como supuestos (D81); ver
> [el README](../README.md#paso-3-clientes-de-payflow-y-mailer-supuestos).

**`pay(string $bookingId): array`** → `['ok' => true, 'status' => 'paid', 'transaction' => …]` o error.

- Errores: `booking_not_found`; `invalid_state` si está cancelada; `payment_rejected` si
  PayFlow la rechaza; `payment_unavailable` si PayFlow no responde a tiempo. En los tres
  últimos la reserva sigue `confirmed` y se puede reintentar.
- Aprobado: `booking()` muestra `status` `paid` y `transaction`.
- Pagar una reserva ya pagada devuelve lo mismo **sin cobrar de nuevo**.
- Precio `0.00`: queda pagada **sin llamar a PayFlow**, con `transaction` `null`.
- Una reserva pagada se cancela con las reglas del paso 2; el reembolso queda fuera.

**Avisos y `flushNotifications(): int`**

- Al pagar: `booking_paid` con el id y el monto. Al cancelar: `booking_cancelled` con el
  id y la penalidad.
- `pay` y `cancel` **no llaman a Mailer**: dejan el aviso pendiente y responden aunque
  Mailer esté caído.
- `flushNotifications()` envía los pendientes en orden y devuelve cuántos entregó. Si uno
  falla, queda pendiente para la próxima vez y se sigue con los demás. Un aviso
  entregado no se reenvía.
