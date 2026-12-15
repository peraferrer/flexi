# Bitácora de construcción — Flexi (prueba técnica)

Registro cronológico de pasos, decisiones técnicas, patrones, skills y forma de trabajo
con Claude Code. Se actualiza a medida que avanzamos; al final se usa para el resumen
y el `docs/AGENTS-WORKFLOW.md` entregable.

## Forma de trabajo (acordada)

1. **Conversar el feature** antes de escribir código.
2. **Armar un plan** de implementación (Plan Mode de Claude Code).
3. **Tests primero**: unit tests + smoke tests (Pest) para cada paso.
4. **Implementar** hasta que los tests pasen, con coverage medido.
5. **Code review** al cierre de cada plan (`/code-review`) y ajustes.
6. **Actualizar esta bitácora** con decisiones, resultados de tests y review.

## Contexto del reto

- Stack pedida: Laravel 13 · PHP 8.3.
- Fuente: enunciado en Notion (3 pasos: reservas → planes/cancelación → pago/notificaciones).
- Entregables: README con decisiones técnicas y patrones; `.md` de cómo trabajamos con agentes.
- `App\Api` es la fachada usada por los tests; la lógica vive en dominio/aplicación/infra
  bajo `src/`. Todo en memoria, sin base de datos.

---

## Registro

### 2026-12-14 · Sesión 0 — Preparación del entorno

**Hallazgos iniciales**
- Repo `flexi` vacío (sin commits). Sin PHP ni Composer en la máquina.
- El Notion asume archivos de inicio (`App\Api`, `tests/paso-1.php`, `docs/payflow.md`,
  `docs/mailer.md`) que **no existen** → no hay starter.

**Decisiones**
| # | Decisión | Alternativas | Motivo |
|---|----------|--------------|--------|
| D1 | Laravel 13 completo; dominio puro en `src/` (namespace `App\`) | PHP puro; paquetes Illuminate sueltos | Cumple la stack pedida y mantiene el dominio desacoplado del framework |
| D2 | Pest 4 como framework de tests | PHPUnit 12 | Default de Laravel moderno, coverage y *arch tests* integrados |
| D3 | Crear `App\Api` y `tests/paso-1.php` desde los ejemplos del Notion | Esperar starter | No hay starter; los docs de PayFlow/Mailer se definen al llegar al paso 3 |
| D4 | PHP 8.3 + Composer vía Homebrew, `pcov` para coverage | Herd, Docker/Sail | Instalación local mínima y rápida |
| D5 | Bitácora viva en `docs/BITACORA.md` | Notas sueltas | Pedido explícito: trazabilidad del trabajo con Claude Code |

**Instalación**
- `brew install php@8.3 composer` → PHP 8.3.37, Composer 2.11.4.
- Composer de Homebrew trae PHP 8.6 como `php` por defecto; 8.3 es keg-only →
  se antepone `/opt/homebrew/opt/php@8.3/bin` al PATH (documentado en `CLAUDE.md`).
- `pecl install pcov` falló dos veces: (1) faltaba `pcre2.h` → `CPPFLAGS=-I$(brew --prefix pcre2)/include`;
  (2) symlink `pecl` de Homebrew apuntaba a dir inexistente → `mkdir -p /opt/homebrew/lib/php/pecl/20230831`.
  Resultado: pcov 1.0.12 habilitado.

**`CLAUDE.md` (configuración de trabajo con el agente)**
| # | Decisión | Motivo |
|---|----------|--------|
| D6 | `CLAUDE.md` antes de cualquier código | Fija flujo, estándares y límites desde el inicio |
| D7 | Flujo obligatorio: conversar → plan (Plan Mode) → tests rojos → verde → `composer check` → review → bitácora | Práctica habitual del usuario, explícita para el agente |
| D8 | Lista blanca de comandos; dependencias y scripts nuevos requieren aprobación | Restricción pedida: no ejecutar scripts arbitrarios |
| D9 | Secretos/env solo vía `config/` + `env()`; prohibido leer `.env` | Restricción pedida: no valores de entorno en código |
| D10 | Coverage mínimo 90 % (100 % objetivo en Domain); arch tests Domain sin Illuminate | Calidad medible y desacople verificable |
| D11 | Dinero sin float (centavos/bcmath), half-up centralizado en `Money` | El spec exige redondeo exacto al centavo |
| D12 | `/security-review` en reviews con I/O externo/pagos | Paso 3 integra pasarela de pago |
| D13 | Permisos reforzados en `.claude/settings.json` (deny `.env`, `curl`, `git push`, `rm -rf`; ask para deps) | `CLAUDE.md` es guía; los permisos lo **imponen**. El agente no puede escribir su propia config de permisos → lo aplica el usuario |

**Pendiente en esta sesión**
- [x] Instalar PHP 8.3, Composer, pcov
- [x] `CLAUDE.md`
- [x] `.claude/settings.json` — primer intento bloqueado por el clasificador de auto mode
  (el agente no edita sus propios permisos sin autorización); el usuario lo autorizó
  explícitamente y se escribió. Lección: los cambios de permisos pasan por el humano.
- [x] `.env.example` legible: deny de `.env.*` reemplazado por lista explícita
  (`.env`, `.env.local`, `.env.production`, …).
- [x] Proyecto Laravel 13 (framework 13.17) creado en scratch y mergeado (el repo no
  estaba vacío). Se descartaron `CLAUDE.md`/`AGENTS.md` del skeleton (guías genéricas
  de Laravel Boost) en favor del nuestro.
- [x] Tooling y scripts de Composer.
- [x] Skills de proyecto.
- [x] Primer commit (`chore: bootstrap Laravel 13 project with quality tooling`)

**Scaffolding y tooling**
| # | Decisión | Alternativas | Motivo |
|---|----------|--------------|--------|
| D14 | `app/` → `src/` con `$app->useAppPath()`; PSR-4 `App\` → `src/` | `App\` en dos carpetas (`app/` + `src/`) | El spec exige `src/` con namespace `App\`; una sola raíz evita ambigüedad |
| D15 | `config.platform.php = 8.3.37` | — | Evita que Composer resuelva paquetes para PHP 8.6 (el `php` por defecto) |
| D16 | Pest 4 + pest-plugin-laravel; PHPUnit del skeleton removido | — | D2 |
| D17 | PHPStan/Larastan nivel max **solo sobre `src/`** | Incluir `tests/` | PHPStan no entiende la API dinámica de Pest (`$this`, `arch()`): 21 falsos positivos |
| D18 | Rector (PHP 8.3 sets + deadCode/codeQuality/typeDeclarations/earlyReturn + Laravel 13) en dry-run dentro de `check` | Solo Pint | Detecta modernizaciones; se aplicó a `routes/` del skeleton |
| D19 | Pint preset laravel + `declare_strict_types`, `strict_comparison`, `strict_param` | Preset puro | Refuerza estándares de `CLAUDE.md` automáticamente |
| D20 | Arch tests: presets `php` y `security`, strict types global, Domain sin Illuminate/Application/Infrastructure, Application sin Infrastructure, Domain/Application `final`, `env()` prohibido en `App` | Solo convención | La arquitectura se verifica en cada `composer check` |
| D21 | Coverage sobre `src/` excluyendo `Models`, `Http`, `Providers` (código del framework) | Incluir todo | Medir lo que escribimos |
| D22 | `composer check` = lint → analyse → rector → test:coverage (`--min=90`) | — | Un único gate de calidad |

**Hallazgos**
- `laravel/pao` (dev del skeleton) convierte la salida de Pest/PHPStan/Pint a JSON compacto
  cuando corre un agente: ahorra tokens pero oculta el reporte de coverage →
  `PAO_DISABLE=1` para verlo (documentado en `CLAUDE.md`).
- `pest --coverage --min=90` hoy falla: "source filter does not match any files" — `src/`
  solo tiene código excluido. Esperado; se resuelve con el primer código del paso 1.

**Resultado** — `composer check`: Pint ✅ · PHPStan max ✅ (0 errores) · Rector ✅ ·
Pest 8/8 ✅ (17 assertions: 7 arch + 1 smoke `/up`) · coverage ⏳ (sin código propio aún).

**Skills de proyecto creadas** (`.claude/skills/`)
| Skill | Propósito |
|---|---|
| `feature-plan` | Plantilla de plan: reglas en orden, diseño, casos unit/smoke, riesgos |
| `tdd-cycle` | Rojo → verde → refactor → `composer check`; bordes obligatorios |
| `review-checklist` | Checklist spec/diseño/PHP/tests/seguridad; complementa `/code-review` y `/security-review` |
| `php83-best-practices` | VOs readonly, enums, `#[\Override]`, constantes tipadas, dinero y fechas |
| `laravel13-conventions` | Laravel como infraestructura; `Api::create` como composition root |
| `bitacora-entry` | Formato de entrada de esta bitácora |

Skills/comandos de Claude Code usados en la sesión: Notion MCP (lectura del spec),
AskUserQuestion (decisiones D1–D3), tareas en background (instalación brew), memoria
persistente (flujo de trabajo del usuario).

### 2026-12-14 · Restricción: commits solo con OK explícito

**Qué pasó** — El commit inicial (`3526c5e`) se hizo interpretando un "sí" al plan
general como autorización. El usuario lo corrigió: commit/push siempre con OK explícito.

**Decisiones**
| # | Decisión | Motivo |
|---|----------|--------|
| D23 | `git commit`, `merge`, `rebase`, `tag`, `checkout`, `restore` pasan a `ask` en `.claude/settings.json`; `git push` sigue en `deny` | Control humano sobre el historial, impuesto por permisos y no solo por convención |
| D24 | `CLAUDE.md`: el agente *propone* commit (status + mensaje) y espera OK; aprobar un plan no autoriza commitear | Evitar interpretar aprobaciones genéricas como autorización |

**Claude Code** — Regla guardada también en la memoria persistente del agente.

**Aprendizaje** — Las autorizaciones deben ser específicas por acción irreversible o
visible hacia afuera; ante la duda, preguntar.

### 2026-12-14 · Decisiones de diseño — Bloque A (estructura general)

**Forma de trabajo** — Cada decisión de diseño se presenta como opciones de patrones
(pros/contras, impacto en desacople, escalabilidad y mantenibilidad) con una
recomendación; **el usuario decide**. Las 5 dudas iniciales del paso 1 se reformularon
como 9 decisiones de patrones en 4 bloques (A estructura, B modelo, C reglas/errores,
D infraestructura/extensibilidad), de lo estructural a lo específico.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D25 · A1 | Estilo de arquitectura | **Hexagonal (Ports & Adapters)** | Capas clásicas; Clean Architecture | El paso 3 integra clientes externos no modificables → adapters naturales; dominio testeable sin infraestructura. Clean = ceremonia excesiva |
| D26 · A2 | Orquestación | **Un caso de uso por clase** (`BookRoom`, `CancelBooking`, `PayBooking`) con DTO de entrada tipo Command, **sin bus** | Command Bus; Service Layer | SRP y tests aislados; el bus se puede sumar sin reescribir. Service Layer tiende a clase dios |
| D27 · A3 | Composición de dependencias | **Composition Root manual** (`ApiFactory` invocada por `Api::create`) | Contenedor de Laravel; Builder | Explícito y sin magia; `Api` no depende de que Laravel arranque → Laravel es capa de entrega reemplazable |

**Claude Code** — AskUserQuestion con opciones + recomendación por decisión; memoria
persistente actualizada ("el usuario decide los patrones").

**Pendiente** — Bloques B (modelo), C (reglas/errores), D (infra/extensibilidad) y huecos
del spec.

### 2026-12-14 · Decisiones de diseño — Bloque B (modelo de dominio)

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D28 · B1 | Representación de conceptos | **Value Objects para todo**, incluidos IDs tipados (`BookingId`, `RoomId`, `CustomerId`) | VOs solo donde hay reglas; primitivos | Propuesta del usuario (se apartó de la recomendación inicial): `book()` recibe 3 ids string consecutivos → con IDs tipados PHPStan/PHP detectan argumentos cruzados. `Api` sigue recibiendo strings y convierte en la frontera |
| D29 · B2 | Dinero | **`Money` propio en centavos (`int`)**, half-up centralizado | `bcmath`; `brick/money`/`moneyphp` | El float de PHP (IEEE 754) no es exacto; Laravel no tiene tipo money (`Number::currency()` solo formatea); se evitan librerías para mostrar diseño propio. Tarifa(2 dec) × medias horas ÷ 2 y porcentajes son exactos en aritmética entera |
| D30 · B3 | Ubicación de la lógica | **Modelo rico**: `Booking` agregado raíz con estado enum; `Room::accepts($people)` etc. | Modelo anémico | Invariantes protegidos por las propias entidades (DDD) |
| D31 · B4 | Domain Events | **Desde el paso 1**: `Booking` acumula eventos (`BookingConfirmed`; luego `BookingCancelled`, `BookingPaid`) y el caso de uso los publica | Recién en paso 3; sin eventos | Evita refactor cuando lleguen los avisos (paso 3) |

**Evidencia D29** (verificado en PHP 8.3.37):
- `1.15 * 1.5` = `1.72499999999999986677` → `round()` da `1.73` solo por su pre-redondeo interno.
- `33.30 * 0.15` = `4.99499999999999921840` → `sprintf('%.2f')` da `4.99`; el spec exige `5.00`.
- `0.1 + 0.2 == 0.3` → `false`.
Conclusión: con float, el resultado depende de la función de formateo usada → bug latente.

**Aprendizaje** — El usuario cuestionó B1 con un argumento del spec y se adoptó;
la verificación empírica de B2 se hizo antes de cerrar la decisión.

### 2026-12-14 · Decisiones de diseño — Bloque C (reglas y errores)

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D32 · C1 | Validación de `book()` en orden | **Híbrido VO + Specification**: reglas intrínsecas en VOs (`TimeSlot` valida formato, mismo día, :00/:30, 1–8 h, 08–20); reglas con contexto como Specifications (`RoomHasCapacity`, `SlotIsFree`); **orden explícito** en `BookRoom` | Chain of Responsibility; Specification puro; ifs secuenciales | Cada regla vive donde corresponde; `SlotIsFree` se reutiliza (cancelación libera horario); el orden del spec queda legible en un solo lugar |
| D33 · C2 | Comunicación de errores | **Excepciones de dominio tipadas** con código de un enum `BookingError`; `Api` las traduce a `['ok' => false, 'error' => …]` | Result/Either; Notification | Camino feliz limpio y corte natural en el primer error; Notification no encaja (spec pide solo el primero) |

### 2026-12-14 · Decisiones de diseño — Bloque D (infraestructura y extensibilidad)

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D34 · D1 | Persistencia en memoria | **Repository** por agregado (`RoomRepository`, `CustomerRepository`, `BookingRepository`) + implementaciones `InMemory*` en Infrastructure | Repository + Unit of Work; arrays en `Api` | Cambiar a DB no toca el dominio; overlap como consulta del repo. UoW es sobrediseño en memoria |
| D35 · D2 | Punto de extensión de precio (paso 1) | **Interfaz `PricingPolicy`** con una implementación `ListPrice` | Strategy + Registry ya; cálculo directo (YAGNI) | Deja el gancho para los planes sin anticipar el diseño del paso 2 (Strategy+Registry / Plan polimórfico / Decorator se decide con el spec del paso 2 delante) |
| D36 · D3 | Ubicación de puertos (Hexagonal) | **Repos en Domain**; puertos de servicios externos en **Application/Port** (`PaymentGateway`, `Notifier`) | Todos en Domain; todos en Application | Repos son lenguaje de negocio; pasarela/mailer son necesidades de los casos de uso → el dominio no conoce integraciones |

**Diferidas a su paso** — Patrón de planes/cancelación (paso 2); Adapter/Outbox/Retry/
Idempotency para PayFlow y Mailer (paso 3).

### 2026-12-14 · Huecos del spec (decisiones de negocio)

| # | Hueco | Elegida | Alternativas descartadas | Motivo |
|---|-------|---------|--------------------------|--------|
| D37 | Id repetido en `addRoom`/`addCustomer` | **Rechazar**: `addRoom` lanza excepción (no tiene canal de error); `addCustomer` devuelve `['ok' => false, 'error' => 'duplicate_id']` | Upsert; ignorar | No pisar datos en silencio (alteraría capacidad/tarifa de reservas futuras) |
| D38 | Validación de `addRoom` | **Sí, vía VOs**: `Capacity` ≥ 1, `Money` con formato `NN.NN` y > 0 | No validar | Coherente con D28: los VOs se autovalidan; invariantes fuertes |
| D39 | Plan en `addCustomer` en paso 1 | **Validar desde el paso 1** (`unknown_plan`) | Esperar al paso 2 | No aceptar datos inválidos; coherente con D28 |

**Corrección de D39** — La recomendación original ("Plan como enum") contradecía el paso 2
("sumar planes nuevos sin tocar los que ya existen"): un enum obliga a modificarse por
cada plan nuevo → viola Open/Closed. Detectado por el agente antes de implementar.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D40 | Modelado del plan | **`PlanCode` VO + `PlanCatalog`** (catálogo inyectado con los planes registrados; `unknown_plan` si no está) | Enum `Plan`; enum ahora + refactor en paso 2 | Sumar un plan = registrarlo en el Composition Root, sin tocar clases existentes. En el paso 2 el catálogo evoluciona a Registry de políticas por plan |

**Aprendizaje** — Revisar cada recomendación contra los pasos futuros del spec, no solo
contra el paso actual.

### 2026-12-14 · Paso 1 — Plan aprobado

**Qué se hizo** — Plan del paso 1 armado en Plan Mode con la skill `feature-plan` y
aprobado por el usuario. Copia en [`docs/plans/paso-1-reservas.md`](plans/paso-1-reservas.md).
Al bajar el diseño al detalle surgieron 3 decisiones más, consultadas antes de cerrar el plan:

| # | Decisión | Elegida | Alternativa descartada | Motivo |
|---|----------|---------|------------------------|--------|
| D41 | Regla de capacidad (`invalid_people`) | **`Room::accepts($people)`** | Specification `RoomHasCapacity` | Dato intrínseco de la sala → método del agregado (modelo rico, D30). Specification queda para `SlotIsAvailable`, que necesita el repo |
| D42 | Forma de las excepciones (D33) | **Base abstracta `DomainRuleViolation` + una clase `final` por error** | Una clase + enum con named constructors | Tipado fuerte y `catch` específico posible; el arch test se ajusta para permitir la base abstracta |
| D43 | `addCustomer` con id repetido y plan inexistente | **`duplicate_id` primero** | `unknown_plan` primero | Mismo criterio que `book()`: identidad antes que datos |

**Estructura** — 8 pasos TDD, cada uno cierra con `composer check` verde y propuesta de
commit (espera OK del usuario).

**Claude Code** — Plan Mode (`EnterPlanMode`/`ExitPlanMode`), skill `feature-plan`,
AskUserQuestion para D41–D43.

### 2026-12-14 · Paso 1 · 1/8 — `Money`

**Qué se hizo** — VO `App\Domain\Shared\Money` (`final readonly`, `int $cents`) con TDD.
- 🔴 Rojo: 31 casos en `tests/Unit/Domain/Shared/MoneyTest.php`; fallaban por
  `Class "App\Domain\Shared\Money" not found` (razón correcta).
- 🟢 Verde: `fromString` (regex `^\d+\.\d{2}$`), `fromCents`, `zero`, `multiplyByFraction`,
  `isPositive`, `equals`, `toString`.

**Patrones** — Value Object inmutable; named constructors; constructor privado que
protege el invariante (no negativo).

**Detalle técnico** — Half-up exacto en enteros: `round(c·n/d) = intdiv(2·c·n + d, 2·d)`
para valores ≥ 0. Cubre los dos casos del spec que el float rompe: `1.15 × 3/2 = 1.73`
(172.5 ¢) y `33.30 × 15/100 = 5.00` (499.5 ¢), más bordes 0.4 ¢ → 0 y 0.5 ¢ → 1.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 39/39 ✅
(52 assertions) · coverage **100 %** (`Money` 100 %). El gate de coverage quedó activo.

### 2026-12-14 · Paso 1 · 2/8 — Decisiones sobre identificadores

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D44 | Tipo de los IDs (`RoomId`, `CustomerId`, `BookingId`) | **string** (VO) | `int`; string + surrogate `int` en repos | **Lo impone el spec**: `cancel(string $bookingId)`, sala `'A'` en los ejemplos, y `duplicate_id` implica IDs asignados por el cliente (con autoincremental no podría haber duplicados) |
| D45 | Código compartido entre IDs | **Trait `StringIdentifier`** | Clase base abstracta `StringId`; duplicar | Sin herencia: cada ID sigue `final` y es un tipo distinto (`RoomId::equals(CustomerId)` es error de tipos) |
| D46 | Normalización de IDs/códigos (`trim`, minúsculas) | **No normalizar en el dominio** (`'PRO'` ≠ `'pro'` → `unknown_plan`) | Normalizar en dominio; normalizar en `Api` | **No está especificado**; normalizar en silencio puede ocultar errores del cliente |

**Postura del usuario para un escenario real** (a defender en la entrevista):
- **IDs numéricos**: en un sistema real se inclina por IDs numéricos. Gracias al VO (D28),
  cambiar la representación interna no impacta al dominio ni a los casos de uso.
- **Normalización como regla de negocio**: el formato de un identificador (mayúsculas,
  espacios, longitud, caracteres válidos) es una **definición de negocio** → debería vivir
  en el dominio, dentro del VO, y no en la frontera. Acá no se implementa porque el spec
  no la define.

### 2026-12-14 · Paso 1 · 2/8 — Identificadores, `Capacity`, `PlanCatalog`

**Qué se hizo** (TDD)
- 🔴 Rojo: tests de IDs (dataset sobre `RoomId`, `CustomerId`, `BookingId`, `PlanCode`),
  `Capacity`, `InMemoryPlanCatalog` y arch test (`PlanCatalog` es interfaz). Fallaron por
  clases inexistentes.
- 🟢 Verde: trait `Domain\Shared\StringIdentifier` (no vacío, sin normalizar, `equals`
  por valor) usado por los 4 VOs; `Capacity` (≥ 1); puerto `Domain\Customer\PlanCatalog`;
  adapter `Infrastructure\Catalog\InMemoryPlanCatalog` (planes por constructor).

**Patrones** — Value Object; trait para comportamiento compartido sin herencia (D45);
Port (interfaz en Domain) + Adapter (InMemory en Infrastructure), base del Registry de
planes del paso 2.

**Tests destacados** — `RoomId::equals(CustomerId)` lanza `TypeError` (tipos distintos,
objetivo de D28); `'PRO'` ≠ `'pro'` y `'a'` ≠ `'a '` (D46).

**Incidente** — Un loop de shell usó la variable `path`; en zsh está ligada a `PATH`, así
que pisó el PATH y fallaron los comandos siguientes. Se rehízo con otro nombre. Lección:
no usar `path` como variable en zsh.

**Review menor** — Rector pidió `::class` en vez de string en el arch test; se renombró el
test para no prometer más de lo que verifica.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 65/65 ✅
(93 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 3/8 — Decisiones de `TimeSlot`

Fijado por el spec (no son decisiones): formato estricto `AAAA-MM-DD HH:MM` (round-trip
para rechazar `2026-02-30`, `9:00`, segundos, `T` ISO), mismo día, `:00`/`:30`,
fin > inicio, 1–8 h, 08:00–20:00, intervalo semiabierto `[inicio, fin)` (contiguas no se cruzan).

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D47 · T1 | Representación interna | **`DateTimeImmutable`** (inicio/fin); `halfHours()` derivado | Fecha + slots de media hora (int); minutos desde epoch | Natural para el paso 2: mes calendario (enterprise) y "faltan 24 h / 2 h" (cancelación) |
| D48 · T2 | Zona horaria | **UTC fija en el dominio** (hora "de pared" sin DST) | Zona de `config/app.php`; zona por sala/sede | Evitar sobrediseño: el spec no lo pide. UTC elimina saltos de DST (que "24 h antes" no dé 23 o 25 h) |
| D49 · T3 | Ubicación de reglas de horario (08–20, 1–8 h) | **Todo en `TimeSlot`**, con constantes tipadas | `TimeSlot` (forma) + `BookingWindow` (política inyectable) | **Mantenerlo simple y evitar sobrediseño**: no hay requisito de horarios variables |
| D50 · T4 | Error de `TimeSlot` | **Lanza `InvalidTime` de dominio** (código `invalid_time`) con mensaje que explica el motivo | `InvalidArgumentException` + mapeo en `BookRoom` | El código de error vive en el dominio; el mensaje ayuda a depurar; `Api` solo expone el código |

**Postura del usuario para un escenario real** (a defender en la entrevista):
- **Zona horaria (D48)**: una sala pertenece a una **location** (sede) y la location tiene
  su **zona horaria**; todas las salas la heredan. Así el modelo escala a múltiples sedes
  en distintos países sin tocar `TimeSlot`.
- **Reglas de horario (D49)**: con una especificación más detallada (horarios por sala,
  por día, feriados) tendría sentido extraer la validación a una política separada
  (`BookingWindow`). Hoy sería sobrediseño.

**Impacto en el plan** — D50 adelanta al paso 3/8 la base de excepciones (planeada para
el 4/8): `DomainRuleViolation` (abstracta), el enum de códigos y `InvalidTime`. Como los
códigos abarcan salas, clientes y reservas (`room_not_found`, `unknown_plan`, …), el enum
se ubica en `Domain\Shared\Exception\ErrorCode` en lugar de `BookingError` como decía el plan.

### 2026-12-14 · Paso 1 · 3/8 — `TimeSlot` + base de excepciones

**Qué se hizo** (TDD)
- 🔴 Rojo: 35 casos en `tests/Unit/Domain/Booking/TimeSlotTest.php`; fallaban por
  `Class "App\Domain\Booking\TimeSlot" not found`.
- 🟢 Verde: `TimeSlot` (`final readonly`, `DateTimeImmutable` en UTC, constantes tipadas
  `OPENS_AT_MINUTE`, `CLOSES_AT_MINUTE`, `MIN/MAX_MINUTES`, `GRANULARITY_MINUTES`);
  `halfHours()`, `overlaps()` semiabierto, `startString()`/`endString()`.
- Base de excepciones adelantada (D50): `DomainRuleViolation` (abstracta, extiende
  `DomainException`, `errorCode(): ErrorCode`), enum `ErrorCode` con los 7 códigos del
  spec, `InvalidTime::because($reason)`.

**Patrones** — Value Object con validación en named constructor; excepciones de dominio
tipadas con jerarquía (D42); named constructor en la excepción para mensajes con motivo.

**Arch tests nuevos** — la regla `final` ignora la base abstracta; nueva regla: toda
clase en `App\Domain\*\Exception` extiende `DomainRuleViolation`. Se verificó que **no es
vacía**: se agregó temporalmente una excepción que la violaba, el test falló, y se borró.
Primer intento con `->that->extend()` falló (no existe en Pest); se resolvió con wildcard
de namespace.

**Casos borde cubiertos** — 08:00 inicio y 20:00 fin válidos; 20:00 inicio inválido;
1 h y 8 h exactas; `:45`; distinto día; `2026-02-30`, 29/02 en año no bisiesto (y sí en
2028); `9:00`, segundos, `T` ISO, `24:00`, basura, vacío; overlap simétrico en 8 casos
(contiguas antes/después no se cruzan).

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 101/101 ✅
(154 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 3/8 — Revisión: códigos de error por módulo

**Contexto** — Al cerrar `TimeSlot`, el agente había cambiado por su cuenta el enum
`BookingError` del plan por un `ErrorCode` central en `Shared` (porque `unknown_plan` o
`room_not_found` no son errores de reservas) y lo señaló para validación. El usuario pidió
ejemplos (qué operación dispara cada código y qué concepto lo valida) y una vista previa
del código de la opción B antes de decidir.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D51 | Organización de los códigos de error | **Un enum por módulo + interfaz común**: `Shared\Exception\ErrorCode` (interfaz, `code(): string`); `BookingError`, `CustomerError`, `RoomError` (y `PaymentError` en el paso 3) la implementan | A: enum central `ErrorCode` en `Shared`; C: strings sin enum | Cada módulo es dueño de sus errores; sumar un módulo no modifica los existentes (Open/Closed, desacople por módulo). C pierde tipado |

**Trade-offs aceptados** — `duplicate_id` existe en `BookingError` y `CustomerError` (dos
reglas distintas que comparten texto; un test verificará que coincidan en el paso 4/8);
la lista completa de códigos se documenta en una tabla del README.

**Cambios** — `ErrorCode` pasa de enum a interfaz; nuevo `Booking\BookingError`
(`duplicate_id`, `invalid_time`, `overlap`); `InvalidTime` devuelve
`BookingError::InvalidTime`. `RoomError` y `CustomerError` nacen en el paso 4/8 con sus
excepciones (sin código sin uso).

**Arch tests nuevos** — (1) ningún módulo usa el enum de error de otro; (2) todo
`src/Domain/*/*Error.php` es un enum que implementa `ErrorCode`. Ambos **validados contra
violaciones reales** (un `RoomError` sin la interfaz y una clase de Booking usándolo):
fallaron los 2, se borraron los archivos temporales.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ (pidió `::class` en
el arch test) · Pest 103/103 ✅ (169 assertions) · coverage **100 %**.

**Aprendizaje** — Un cambio de diseño respecto del plan, aunque parezca un detalle de
nombre, se presenta como decisión; mostrar código de ejemplo ayudó a decidir.

### 2026-12-14 · Paso 1 · 4/8 — Decisiones de entidades y eventos

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D52 · E2 | Referencias de `Booking` a sala y cliente | **Por ID** (`RoomId`, `CustomerId`) | Por objeto (`Room`, `Customer`) | Regla DDD: los agregados se referencian por identidad; el caso de uso busca sala/cliente y calcula el precio antes de crear la reserva |
| D53 · E3 | Contenido de `BookingConfirmed` | **Datos sin timestamp**: `bookingId`, `roomId`, `customerId`, `slot`, `price` | Con `occurredAt` + puerto `Clock`; solo `bookingId` | **No agregar sobrediseño sin spec**: no hay reloj en el enunciado |
| D54 · E4 | `addRoom` con id repetido | **`RoomAlreadyExists`** de dominio (`RoomError::DuplicateId`); `Api::addRoom` la deja propagar | `InvalidArgumentException` | Consistente con `CustomerAlreadyExists` y el resto de errores de negocio |

**Postura del usuario para un escenario real (D53)** — En un sistema real la decisión
podría ser distinta: fechar eventos (`occurredAt` con un `Clock` inyectable) suele ser
necesario para auditoría, ordenamiento y reintentos. Acá no se agrega por no estar en la spec.

**E1 (`Capacity::allows()` vs `Room::accepts()`)** — en discusión: el usuario señaló una
posible contradicción entre "mantenerlo simple" y "arquitectura escalable".

| # | Decisión | Elegida | Alternativa descartada | Motivo |
|---|----------|---------|------------------------|--------|
| D55 · E1 | Regla "las personas entran en la sala" (1..capacidad) | **`Capacity::allows($people)`**; `Room::accepts()` delega | `Room::accepts()` compara contra `capacity->value()` | **Coherencia con D49**: las reglas viven en el VO que tiene el dato (*Information Expert* / *Tell, Don't Ask*). La regla se testea en `CapacityTest` sin construir una sala |

**Discusión** — El usuario detectó una posible contradicción entre "mantenerlo simple"
(D48, D49, D53) y "arquitectura escalable". Conclusión:
- El criterio aplicado hasta ahora es **no agregar piezas sin requisito** (clases,
  interfaces, dependencias). Acá ninguna opción agrega piezas: `Capacity` ya existe; solo
  cambia en qué clase vive una línea → no hay sobrediseño en ninguna.
- El agente **retiró su argumento inicial** ("si la capacidad tuviera matices, como aforo
  reducido, cambia un solo lugar"): justificaba con un requisito imaginario, el mismo
  razonamiento que se venía descartando.
- Lo que define la elección es la **consistencia** con D49; la opción 2 dejaría a
  `Capacity` como contenedor tonto mientras `TimeSlot` valida sus propias reglas.
- Costo aceptado: un salto de indirección (`Room` → `Capacity`).

**Aprendizaje** — Separar "agregar piezas" (sobrediseño) de "ubicar responsabilidades"
(diseño). Y descartar argumentos basados en requisitos hipotéticos, también los propios.

### 2026-12-14 · Paso 1 · 4/8 — Entidades, eventos y excepciones

**Qué se hizo** (TDD)
- 🔴 Rojo: tests de `Capacity::allows`, `Room`, `Customer`, `Booking`, excepciones
  (dataset con las 8 violaciones: código + mensaje) y consistencia de `duplicate_id`.
  Fallaron por clases/métodos inexistentes.
- 🟢 Verde:
  - `Capacity::allows()` (D55); `Room::register()` (tarifa > 0, D38) con `accepts()` que delega.
  - `Customer::register()` (id + plan; el plan se valida contra el catálogo en el caso de uso).
  - `Booking::confirm()` (agregado raíz, referencias por ID, D52) registra `BookingConfirmed`
    (sin timestamp, D53); enum `BookingStatus::Confirmed`.
  - `DomainEvent` (interfaz) + trait `RecordsDomainEvents` (`record()` privado, `pullEvents()`
    entrega y vacía).
  - Enums `RoomError` (`duplicate_id`, `room_not_found`, `invalid_people`) y `CustomerError`
    (`duplicate_id`, `customer_not_found`, `unknown_plan`) (D51).
  - 8 excepciones `final` con named constructors y mensaje explicativo: `RoomNotFound`,
    `RoomAlreadyExists` (D54), `InvalidPeople`, `CustomerNotFound`, `CustomerAlreadyExists`,
    `UnknownPlan`, `DuplicateBookingId`, `SlotOverlaps`.

**Patrones** — Aggregate Root; referencias entre agregados por identidad; Domain Events
registrados por el agregado y publicados por el caso de uso; Information Expert (D55);
named constructors en entidades y excepciones.

**Hallazgo de PHPStan (YAGNI)** — `Booking::isActive()` comparaba el estado contra
`Confirmed`, el único caso del enum → *"will always evaluate to true"*. Era lógica sin
sentido en el paso 1. En lugar de silenciarlo (`@phpstan-ignore` está prohibido) se quitó
`isActive()` y el estado quedó `readonly`. **Desvío del plan:** el repo expondrá las
reservas de una sala sin filtrar por estado; el filtro "qué reservas bloquean el horario"
se agrega en el paso 2, cuando exista `cancelled`.

**Coverage** — bajó a 99 % (`Room::capacity()` sin cubrir); se agregó la aserción.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 126/126 ✅
(225 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 5/8 — Decisiones de persistencia, disponibilidad, precio y eventos

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D56 · R1 | Repo cuando no encuentra | **`find(): ?Entity`**; el caso de uso lanza `*NotFound` | `get()` que lanza; ambos | El caso de uso controla el orden de errores (D32); el repo no conoce reglas de negocio |
| D57 · R2 | Detección de cruces | **Repo filtra por sala (`forRoom`), `SlotIsAvailable` decide** con `TimeSlot::overlaps()` | Repo con consulta `overlapping()` | La regla queda en el dominio, sin duplicarse; en una DB real `forRoom` sería una consulta indexada por sala y día |
| D58 · R3 | Firma de `PricingPolicy` | **`price(Room, Customer, TimeSlot): Money`** | `price(Room, TimeSlot)`; Parameter Object `PriceRequest` | El requisito es **real** (el spec del paso 2 hace depender el precio del plan): evita modificar la interfaz y sus implementaciones en el paso 2. No es anticipar un requisito imaginario (ver D55) |
| D59 · R4 | Publicador de eventos | **Solo acumula** (`InMemoryDomainEventPublisher`) | Dispatcher con suscriptores (Observer) ya | Hoy nadie consume eventos; el Observer llega con los avisos del paso 3 (mismo criterio que D53) |

### 2026-12-14 · Paso 1 · 5/8 — Repositorios, `SlotIsAvailable`, `ListPrice`, eventos

**Qué se hizo** (TDD)
- 🔴 Rojo: tests de los 3 repos InMemory (puerto implementado, `find` → `null` si falta,
  `forRoom` filtra por sala en orden de inserción), `SlotIsAvailable` (6 casos + sala
  vacía), `ListPrice` (precios del spec: 40.00, 30.00, 1.73; y 8 h → 160.00) y el
  publicador. Fallaron por clases inexistentes.
- 🟢 Verde:
  - Puertos en Domain (D36): `RoomRepository`, `CustomerRepository`, `BookingRepository`
    (`find`, `save`, `forRoom`); adapters `Infrastructure\Persistence\InMemory*Repository`.
  - `Domain\Booking\Specification\SlotIsAvailable` (D32, D57).
  - `Domain\Booking\Pricing\PricingPolicy` (`price(Room, Customer, TimeSlot)`, D58) +
    `ListPrice` (`hourlyRate × halfHours / 2` vía `Money::multiplyByFraction`).
  - Puerto `Application\Port\DomainEventPublisher` + `InMemoryDomainEventPublisher` (D59).

**Patrones** — Repository (Port & Adapter), Specification, Strategy (`PricingPolicy`,
una sola estrategia por ahora), Domain Event publisher.

**Ajuste de tests** — El helper `bookingFor()` vivía en un archivo y lo usaban tres:
funcionaba con la suite completa pero fallaba al correr un archivo suelto. Se movió a
`tests/Pest.php` (helpers compartidos).

**Gate** — Pint reordenó imports y quitó uno sin uso (generado por script); se aplicó
`lint:fix`. `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 148/148 ✅
(251 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 6/8 — Decisiones de casos de uso

**Forzado por el spec (no es decisión)** — Los commands llevan **primitivos**, no VOs: si
`Api` construyera el `TimeSlot` antes de llamar al caso de uso, `invalid_time` saltaría
antes que `room_not_found` y se rompería el orden del spec. Cada caso de uso arma los VOs
en el orden correcto.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D60 · U1 | Retorno de `BookRoom` | **El precio (`Money`)** | Nada (CQS estricto) + consulta; `BookingView` | Pragmático: `Api` necesita el precio para responder; un solo llamado |
| D61 · U2 | Retorno de `GetBooking` | **DTO `BookingView`** (readonly, datos formateados) | Entidad `Booking` | `Api` no toca entidades del dominio: frontera hexagonal limpia |
| D62 · U3 | Id vacío de sala/cliente en `book()` | **`room_not_found` / `customer_not_found`**; `bookingId` vacío → excepción | Excepción para todos | Ningún registro tiene id vacío → "no existe" es cierto y respeta el orden del spec |
| D63 · U4 | Método de entrada | **`handle(Command)`** | `__invoke`; `execute` | Explícito y coherente con Command/Handler (D26) |

### 2026-12-14 · Paso 1 · 6/8 — Casos de uso

**Qué se hizo** (TDD)
- 🔴 Rojo: 30 tests en `tests/Unit/Application/` (repos InMemory reales, sin mocks).
  Fallaron por clases inexistentes.
- 🟢 Verde:
  - `RegisterRoom` (+ command): duplicado → `RoomAlreadyExists`; datos inválidos →
    `InvalidArgumentException` (D38).
  - `RegisterCustomer` (+ command): `duplicate_id` antes que `unknown_plan` (D43).
  - `BookRoom` (+ command con primitivos): orden explícito del spec → precio vía
    `PricingPolicy` → `Booking::confirm` → `save` → `publish(...pullEvents())` → devuelve
    `Money` (D60).
  - `GetBooking` → `BookingView` (D61), `null` para id desconocido o vacío.
- `RoomNotFound`/`CustomerNotFound::withId()` pasan a recibir **string**: un id vacío no
  es un `RoomId` válido, pero "no existe" es cierto (D62).

**Tests destacados** — dataset de **pares de errores simultáneos** que verifica el orden
del spec (duplicate → room → customer → time → people → overlap); una reserva rechazada
no se guarda ni publica eventos; ids vacíos (D62).

**Fricción de herramientas** — `lint:fix` y `rector:fix` corridos seguidos se pisaron el
formato (Rector reescribe y Pint vuelve a formatear); se resolvió con un segundo
`lint:fix`. Quedó un FQN inline (`\App\Domain\Booking\Booking`) que Pint no importó: se
corrigió a mano. Lección: correr Rector antes que Pint.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 178/178 ✅
(295 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 7/8 — Decisiones de `Api` y smoke tests

| # | Decisión | Elegida | Alternativa descartada | Motivo |
|---|----------|---------|------------------------|--------|
| D64 · A2 | Claves desconocidas en `Api::create($deps)` | **Rechazar** (`InvalidArgumentException`) | Ignorarlas | Fail fast: un typo (`'payment'` por `'payments'`) no deja un adapter sin inyectar en silencio |
| D65 · A3 | Smoke tests de `Api` | **Sin bootear Laravel** (`tests/Smoke/`) | `tests/Feature` con Laravel | Demuestra que `Api` no depende del framework (D27) y corre más rápido; el test de `/up` sigue en Feature |
| D66 · A4 | Traducción de excepciones en `Api` | **Helper privado `respond(callable)`** | `try/catch` por método | Un solo lugar para el mapeo; lo reusan `addCustomer`, `book` y luego `cancel`/`pay` |

**A1 (ubicación de `ApiFactory`)** — el usuario eligió `src/Infrastructure/` pero cuestionó
si "Infrastructure" es el nombre más apropiado; en discusión.

| # | Decisión | Elegida | Alternativas evaluadas | Motivo |
|---|----------|---------|------------------------|--------|
| D67 · A1 | Nombre de la capa de adapters y ubicación de `ApiFactory` | **Mantener `Infrastructure/`**; `ApiFactory` en `src/Infrastructure/` | **`Adapter/` + `Bootstrap/`** (vocabulario hexagonal: adapters de puertos + *configurator* de Cockburn); `Adapter/Driving` + `Adapter/Driven`; `Infrastructure/Adapter/` | Se evaluó seriamente la opción hexagonal, pero se priorizó el nombre **más conocido en el mundo PHP/Laravel**: cualquier desarrollador entiende `Infrastructure/` sin explicación. En la entrevista: "es Hexagonal; los adapters viven en `Infrastructure/` por convención del ecosistema" |

**Seguimiento de D67 (ubicación de `ApiFactory`)** — Se evaluó `Infrastructure/Bootstrap/ApiFactory`
(recomendación inicial del agente: "cada pieza en su carpeta") frente a la raíz de
`Infrastructure/`. El usuario preguntó si se estaba sobrediseñando; el agente **retiró su
recomendación**: una carpeta para un solo archivo, sin requisito que anticipe más, es
estructura por las dudas (mismo argumento descartado en D49).
→ **`src/Infrastructure/ApiFactory.php`** en la raíz. Moverla después es trivial.

Aclaración de estructura: `Infrastructure/` ya está organizada por responsabilidad técnica
(`Persistence/`, `Catalog/`, `Event/`; en el paso 3, `Payment/` y `Notification/`), así que
agregar algo distinto de persistencia no se mezcla. `InMemoryPlanCatalog` queda en
`Catalog/`: describe *qué* es, no *cómo* se guarda.

### 2026-12-14 · Revisión de sobrediseño y regla de decisiones

**Pregunta del usuario** — "¿No estamos sobrediseñando?". Se hizo el ejercicio de
trazabilidad: ~40 clases, cada una contrastada con el spec.

| Pieza | ¿Requisito real? |
|---|---|
| Punto de extensión de precio, `PlanCatalog` | ✅ "sumar planes sin tocar los existentes" (paso 2) |
| Puertos + adapters | ✅ PayFlow/Mailer "no se pueden modificar" (paso 3) |
| Domain Events | ✅ avisos al pagar/cancelar (paso 3) |
| Orden explícito de validaciones | ✅ "se devuelve el primer error, en este orden" |
| `Money` en centavos | ✅ half-up exacto; el float falla con ejemplos del spec |
| IDs tipados | 🟡 sin requisito explícito; justificado por 3 strings consecutivos en `book()` |
| Enums de error por módulo | 🟡 extensibilidad; los pasos 2 y 3 suman errores |

Descartado explícitamente: Command Bus, Unit of Work, `Clock`, `BookingWindow`, zona por
location, Driving/Driven, `Bootstrap/`.
**Conclusión** — diseño rico pero defendible: casi todo responde al spec y lo que no, se
cortó. Esa trazabilidad es el argumento central para la entrevista.

**Riesgo real detectado** — no en el código sino en el **costo de decidir detalles chicos
y reversibles** con el mismo rigor que la arquitectura.

| # | Decisión | Regla adoptada |
|---|----------|----------------|
| D68 | Qué decisiones se consultan | **Patrones, arquitectura, reglas de negocio y contratos** → el agente presenta opciones y **decide el usuario**. **Detalles reversibles de bajo impacto** (nombres, carpetas, helpers de tests) → el agente aplica el criterio de simplicidad acordado, lo **registra en la bitácora y lo informa en el resumen del paso**; el usuario puede revertirlo |

### 2026-12-14 · Paso 1 · 7/8 — `ApiFactory`, `Api` y smoke tests

**Qué se hizo** (TDD)
- 🔴 Rojo: `tests/Smoke/Paso1Test.php` (20 casos, **sin bootear Laravel**, D65) + arch test
  "`Api` no usa Illuminate". Fallaron por `Class "App\Api" not found`.
- 🟢 Verde:
  - `Infrastructure\ApiFactory` (Composition Root, D27/D67): arma repos, catálogo
    (`basic`, `pro`, `enterprise` en una constante: sumar un plan = registrarlo, D40),
    casos de uso; rechaza claves desconocidas en `$deps` (D64).
  - `App\Api` (`final readonly`): `create`, `addRoom` (propaga excepciones, D54),
    `addCustomer`, `book`, `booking`; helper privado `respond()` mapea
    `DomainRuleViolation` → `['ok' => false, 'error' => código]` (D66).
- Nueva suite `Smoke` en `phpunit.xml`.

**Cobertura del spec** — Tabla completa del Notion en orden (40.00 → overlap → 30.00 →
invalid_time ×2 → invalid_people), 1.73 con tarifa 1.15, forma exacta de `booking()`,
`null` para inexistente y rechazada, los 6 códigos de `book` vía fachada, otra sala y
contiguas OK, los 3 planes, `unknown_plan`/`duplicate_id`, errores de `addRoom`, `$deps`.

**Hallazgos de PHPStan** — (1) el tipado genérico de `respond()` (`@template` +
intersección de shapes) era "unresolvable": se simplificó a `array<string, bool|string>`
documentando la forma en el PHPDoc; (2) comparar la constante vacía `KNOWN_DEPENDENCIES`
con `[]` "siempre es true" en el paso 1: se simplificó el mensaje. Nada silenciado.

**Detalles resueltos por el agente (D68)** — nombre de la suite `Smoke`; mensaje de error
de `$deps`; mapeo `BookingView` → array dentro de `Api`.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 198/198 ✅
(325 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 1 · 8/8 — Code review y cierre

**Review** — dos fuentes complementarias:
- `/code-review high` sobre `7018f94..HEAD` (en background): 2 hallazgos **importantes**.
- Skill `review-checklist` (spec, diseño, PHP 8.3, tests, seguridad), hecha en paralelo y
  verificada con código: 4 hallazgos, uno coincidente con la review.
- `/security-review` **no** se corrió: el paso 1 no tiene I/O externo, pagos ni secretos;
  queda para el paso 3, como exige `CLAUDE.md`.

| # | Sev. | Hallazgo | Fuente | Resolución |
|---|------|----------|--------|------------|
| 1 | 🔴 | `addCustomer('c2', '')` lanzaba `InvalidArgumentException` en vez de `unknown_plan`: `respond()` solo captura `DomainRuleViolation`. Igual con ids vacíos de cliente/reserva | code-review | **D69** (usuario) |
| 2 | 🔴 | Overflow en `Money`: tarifas enormes → `TypeError`; tarifa grande aceptada + `book()` de 8 h → `TypeError` desde `Api::book` | code-review + checklist | **D70** (usuario) |
| 3 | 🟡 | Regex de `Money` con `$` aceptaba `"20.00\n"` | checklist | `\z` + test (agente, D68) |
| 4 | 🟡 | `CLAUDE.md` y 3 skills apuntaban a `tests/Feature/` para smoke | checklist | Actualizados (agente, D68) |
| 5 | ⚪ | Restos del skeleton de Laravel (User, migraciones, DB, welcome) | checklist | **D71** (usuario) |

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D69 | Inputs vacíos en métodos de `Api` que devuelven array | **Plan `''` → `unknown_plan`; ids vacíos de cliente/reserva siguen lanzando** (D62), documentado en el README | Mapear todo a códigos del spec; nuevo código `invalid_input` | Un plan vacío no está en el catálogo: `unknown_plan` es correcto. Para ids vacíos el spec no tiene código; inventar uno extendería el contrato |
| D70 | Overflow de `Money` | **Tope de 12 dígitos enteros** en `fromString` + **guarda de overflow** en `multiplyByFraction` (ambos `InvalidArgumentException`) | Solo guarda; `bcmath` | Con el tope, tarifa × 16 medias horas no desborda; `bcmath` revertiría D29 |
| D71 | Limpieza del skeleton | **Diferida al cierre del reto** | Limpiar ahora | No rompe nada; no mezclar cambio de alcance con fixes |

**TDD de los fixes** — 🔴 13 tests nuevos (8 fallaron por la razón esperada) → 🟢.
Casos: `"20.00\n"`, 13 dígitos, monto absurdo, `PHP_INT_MAX × 3/2`, tarifa máxima × 8 h =
`7999999999999.92`, plan vacío vía unidad y vía fachada, ids vacíos como input corrupto.
**Límite conocido**: la guarda calcula `2 × numerator`, que desbordaría con numeradores
> `PHP_INT_MAX / 2`; hoy los numeradores son chicos e internos (medias horas, porcentajes).

**README** — Sección "Decisiones técnicas" completa: arquitectura, patrones y dónde se
usan, dinero, tiempo, errores (tabla de códigos por módulo), contrato ante input inválido,
lo descartado por sobrediseño.

### Resumen del paso 1

| Métrica | Valor |
|---|---|
| Clases de producción (Domain + Application + Infrastructure + Api) | 52 |
| Archivos de test | 22 |
| Tests / assertions | 211 / 340 |
| Coverage | 100 % |
| PHPStan | nivel max, 0 errores, sin ignores ni baseline |
| Decisiones registradas | D25–D71 (47 en el paso 1) |
| Commits del paso | 8 (+ el de cierre) |

**Qué funcionó**
- Decidir patrones con opciones + recomendación y que el usuario elija; el usuario
  cuestionó varias recomendaciones y en 3 casos el agente retiró argumentos débiles
  (D55 aforo, D67 `Bootstrap/`, `ErrorCode` central).
- TDD estricto con "rojo por la razón correcta" y arch tests validados contra
  violaciones reales.
- PHPStan max como revisor: detectó lógica inútil (`isActive()`) y tipos irresolubles.
- Review doble (code-review + checklist propio): encontraron cosas distintas.

**Fricciones**
- Variables de zsh (`path`), Pint vs Rector, salida JSON de `laravel/pao`.
- El agente hizo el primer commit sin OK explícito → regla D23/D24.
- Decidir detalles chicos con el mismo rigor que la arquitectura → regla D68.

---

## Paso 2 del reto — Planes y cancelación

### 2026-12-14 · Paso 2 — Ambigüedades del spec

| # | Ambigüedad | Elegida | Alternativa descartada | Motivo |
|---|------------|---------|------------------------|--------|
| D72 · A1 | Consumo de horas incluidas de enterprise | **Por media hora** (9,5 h usadas + reserva de 1 h → 0,5 h incluida + 0,5 h excedente) | Solo horas enteras | Coherente con "las medias horas cuentan" (paso 1) y con `halfHours()` como unidad de precio |
| D73 · A3 | `fee` en `booking()` | **Solo en reservas canceladas** | Siempre (`'0.00'` o `null`) | El spec lo muestra "al cancelar"; una confirmada conserva la forma del paso 1 |
| D74 · A4 | Formato de `$at` en `cancel()` | **`AAAA-MM-DD HH:MM` estricto, cualquier hora y minuto** | Mismas reglas que las reservas (08–20, :00/:30) | Las reglas de horario son de la reserva, no del momento de cancelar |

**A2 (`$at` mal formado)** — en discusión: el usuario preguntó si lanzar una excepción
respeta la firma del Notion (`cancel(...): array` → `['ok' => true, 'fee' => …]` o
`['ok' => false, 'error' => '…']`).

| # | Ambigüedad | Elegida | Alternativas descartadas | Motivo |
|---|------------|---------|--------------------------|--------|
| D75 · A2 | `$at` mal formado en `cancel()` | **`['ok' => false, 'error' => 'invalid_time']`**. Orden: `booking_not_found` → `already_cancelled` → `invalid_time` → `too_late` | Excepción (input corrupto); nuevo código `invalid_at` | La firma del Notion promete **siempre un array**; `Api` es "como si fuera la capa HTTP", donde un input mal formado devuelve error con cuerpo (400/422), no un crash. `invalid_time` ya existe en el spec y significa exactamente "fecha inválida": no se inventa vocabulario |

**Revisión de la recomendación** — El agente había recomendado la excepción por coherencia
con D62/D69. Al preguntar el usuario si eso respetaba la firma del Notion, se reconoció que
**no**: rompe la promesa de devolver siempre un array. Se cambió la recomendación.

**Principio de contrato de `Api` (une D62, D69 y D75)**
> Si un código del spec describe el problema, se usa ese código. Si ninguno lo describe,
> es input corrupto y se lanza una excepción.

| Caso | Código que lo describe | Resultado |
|---|---|---|
| `$at` mal formado en `cancel()` | `invalid_time` | array con error (D75) |
| Plan vacío en `addCustomer()` | `unknown_plan` | array con error (D69) |
| Sala/cliente vacío en `book()` | `room_not_found` / `customer_not_found` | array con error (D62) |
| `bookingId`/`customerId` vacío como identidad propia | ninguno | excepción (D62, D69) |

Se incorporará al README en el cierre del paso 2.

### 2026-12-14 · Paso 2 — Decisiones de patrones

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D76 · B2 | Estados de la reserva (`confirmed` → `cancelled`; en el paso 3, `paid`) | **Enum `BookingStatus` con reglas de transición**; `Booking::cancel()` las usa | Patrón State (una clase por estado) | Ver abajo |
| D77 · B3 | Cuenta de horas incluidas de enterprise | **Derivar de las reservas**: cada reserva guarda las medias horas incluidas que consumió; el uso del mes = suma de las reservas activas del cliente en ese mes | Saldo mensual por cliente (`IncludedHoursBalance`) | Sin estado extra que sincronizar: cancelar "devuelve" las horas solo, porque la reserva cancelada deja de sumar |
| D78 · B4 | Resultado de `PricingPolicy` | **VO `Quote(price, includedHalfHours)`** | Servicio aparte solo para enterprise; recalcular al cancelar | Cualquier plan informa su desglose sin que `BookRoom` conozca a enterprise. **Cambia la interfaz de D58 una vez** (y `ListPrice`): D58 anticipó al cliente pero no el desglose. El servicio aparte violaría Open/Closed; recalcular es frágil |

**Por qué no el patrón State (D76)** — State conviene cuando cada estado tiene
**comportamiento propio distinto** (algoritmos diferentes, efectos al entrar/salir de un
estado, muchas transiciones). Acá:
- Hay 3 estados (con `paid` en el paso 3) y las transiciones son triviales:
  `confirmed → cancelled`, `confirmed → paid`, `paid → cancelled`.
- El único "comportamiento" por estado es **permitir o no** una acción. Eso es una tabla de
  transiciones, no un algoritmo.
- Con State serían 3 clases casi vacías y la lógica repartida entre ellas; con el enum,
  las reglas se leen en un solo lugar y PHPStan verifica que un `match` cubra todos los casos.

**Cuándo se cambiaría a State**: si los estados ganaran comportamiento propio (por ejemplo,
penalidades o precios que dependan del estado, efectos al entrar en un estado) o si
aparecieran muchos estados más (`pending`, `refunded`, `no_show`…).

**B1 (modelado de planes)** — el usuario se inclina por la composición de estrategias y
pidió validar que cumpla "sumar planes nuevos sin tocar los que ya existen".

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D79 · B1 | Modelado de planes | **Plan = composición de estrategias parametrizadas**: `Plan(code, PricingPolicy, CancellationPolicy)`; estrategias reutilizables `ListPrice`, `PercentageDiscount(%)`, `IncludedHours(usage, horas, %)`, `NoticeBasedFee(horas, %)`, `NoFee`; `PlanCatalog` evoluciona a Registry (`get(PlanCode): Plan`, D40) | Una clase por plan; dos registros separados | Cumple con fuerza "sumar planes nuevos sin tocar los que ya existen" (validado abajo); basic y pro comparten la forma de la regla de cancelación sin duplicarla |

**Validación del requisito de Open/Closed (D79)**

| Escenario | Qué se toca | ¿Modifica clases existentes? |
|---|---|---|
| Plan nuevo con reglas conocidas | Una línea de registro en `ApiFactory` | No; cero clases nuevas |
| Plan nuevo con regla nueva | Una estrategia nueva + registro | No |
| Cambiar condiciones de un plan | Un número en el registro | No |
| Regla que necesita datos que la firma no recibe | Se inyectan por constructor (como `IncludedHours` recibe el uso mensual) | No |

Matices para defenderlo:
- El registro del Composition Root se edita en cualquier opción: Open/Closed aplica a las
  clases con comportamiento; `ApiFactory` es configuración.
- `PlanCatalog` se amplía una vez (`get()`), evolución anticipada en D40.
- **Criterio de estabilidad de la firma**: datos de la reserva por parámetro, dependencias
  por constructor. El límite real es una regla que necesite cambiar la firma.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D80 · M1 | Ubicación de `Plan`, `PlanCatalog` y estrategias | **Nuevo módulo `Domain/Plan/`** (`Plan`, `PlanCatalog`, `Pricing/`, `Cancellation/`); se mueven `PlanCatalog` (desde Customer), `PricingPolicy` y `ListPrice` (desde Booking) | Todo dentro de Booking; `PlanCatalog` en Customer + registro aparte en Booking | Si `PlanCatalog` devolviera un `Plan` (que usa Booking) desde Customer, habría ciclo Customer ↔ Booking. En `Domain/Plan` las reglas comerciales quedan juntas; Plan depende de Booking/Room/Customer y **ningún módulo de dominio depende de Plan** (arch test). Para no crear el ciclo por otro lado, `Booking` no conoce `Quote` ni `CancellationPolicy`: recibe precio, horas incluidas y fee ya calculados |

### 2026-12-14 · Paso 2 — Plan aprobado

Plan armado en Plan Mode con la skill `feature-plan`; copia en
[`docs/plans/paso-2-planes-y-cancelacion.md`](plans/paso-2-planes-y-cancelacion.md).
8 pasos TDD: refactor a `Domain/Plan` → `Money` + `Quote` → `Plan` en `BookRoom` →
estrategias de precio → cancelación en el dominio → `CancelBooking` → `Api::cancel` +
smoke → cierre con review.

### 2026-12-14 · Paso 2 · 1/8 — Refactor: módulo `Domain/Plan`

**Qué se hizo** — Refactor sin cambio de comportamiento (tests verdes antes y después):
`git mv` de `Customer/PlanCatalog` → `Plan/PlanCatalog`, `Booking/Pricing/{PricingPolicy,
ListPrice}` → `Plan/Pricing/`, y su test. Imports actualizados en 10 archivos (casos de
uso, `ApiFactory`, `InMemoryPlanCatalog`, tests, arch test).

**Arch test nuevo** — ningún módulo de dominio (Booking, Room, Customer, Shared) usa
`App\Domain\Plan` (D80).

**Hallazgo: regla de arquitectura vacía** — La primera versión,
`expect([...array de namespaces...])->not->toUse('App\Domain\Plan')`, **pasaba aunque
hubiera una violación**. Un test de sondeo con una clase "filtrada" mostró que en Pest
`not->toUse` sobre un array de namespaces no verifica nada, mientras que con un namespace
suelto sí. Se reescribió con `->and()` encadenado (forma ya validada en el paso 1) y se
validó contra violaciones reales: detecta la de Customer (tercer eslabón). La otra regla
con array (`classes()->toBeFinal()`) sí funcionaba (validada con una clase no final).
**Lección**: toda regla de arquitectura nueva se valida contra una violación real antes de
darla por buena; un verde puede ser vacío.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 212/212 ✅ ·
coverage **100 %**.

### 2026-12-14 · Paso 2 · 2/8 — `Money` con porcentajes y `Quote`

**Qué se hizo** (TDD)
- 🔴 Rojo: 16 casos nuevos (porcentajes, resta, descuento, `Quote`, `ListPrice` devuelve
  `Quote`). Fallaron por métodos/clase inexistentes.
- 🟢 Verde:
  - `Money::percentage(int)` (0..100, half-up vía `multiplyByFraction`), `subtract(Money)`
    (nunca negativo), `discountedBy(int)` = fórmula del spec `monto − redondeo(monto × %)`.
  - VO `Domain\Plan\Pricing\Quote(Money $price, int $includedHalfHours = 0)` (D78).
  - `PricingPolicy::price()` devuelve `Quote` (cambio de interfaz anticipado en D78);
    `ListPrice` devuelve `Quote(lista)`; `BookRoom` toma `->price`. PHPDoc de
    `PricingPolicy` documenta el criterio de estabilidad de la firma (D79).

**Casos destacados** — 15 % de 33.30 = 5.00 (4.995 ¢ → half-up); 25 % de 0.10 = 0.03
(2.5 ¢); 33.30 − 15 % = 28.30 y 40.00 − 10 % = 36.00 (ejemplos del spec); resta negativa
rechazada.

**Detalles resueltos por el agente (D68)** — nombres `percentage`/`subtract`/`discountedBy`;
`percentage` acepta 0..100; `Quote` rechaza medias horas negativas.

**Red de seguridad** — El smoke del paso 1 (`Paso1Test`) quedó verde sin tocarlo tras el
cambio de interfaz.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 228/228 ✅
(371 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 2 · 3/8 — El `Plan` decide el precio

**Qué se hizo** (TDD)
- 🔴 Rojo: tests de `Plan`, `get()` del catálogo (encontrado / `UnknownPlan`), `BookRoom`
  con la estrategia del plan del cliente, `Booking::includedHalfHours()`. Fallaron por
  `Plan` inexistente (29) y el método faltante (1).
- 🟢 Verde:
  - `Domain\Plan\Plan(PlanCode, PricingPolicy)` — VO; `CancellationPolicy` se suma en 5/8.
  - `PlanCatalog::get(PlanCode): Plan` (Registry, D79), lanza `UnknownPlan`.
    `InMemoryPlanCatalog` guarda `Plan`s; `has()` y `get()` comparten un `find()` privado.
  - `BookRoom` recibe `PlanCatalog` en vez de una `PricingPolicy` fija:
    `plans->get(customer->plan())->pricing()->price(...)`.
  - `Booking` guarda `includedHalfHours` (default 0); `confirm()` recibe precio y horas
    sueltos, sin conocer `Quote` (D80, evita ciclo).
  - `ApiFactory` registra los 3 planes con `ListPrice` (estrategias reales en 4/8).

**Detalles resueltos por el agente (D68)**
- Helpers globales de test en `tests/Pest.php`: `plan($code, ?PricingPolicy)` y
  `planCatalog(string|Plan ...)` (strings → plan con `ListPrice`).
- Estrategia de test como clase anónima (`Quote(1.00, 2)`), sin clases de producción falsas.
- `get()` reusa `UnknownPlan` en lugar de una excepción nueva.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 234/234 ✅
(381 assertions) · coverage **100 %**. Smoke del paso 1 sin cambios.

### 2026-12-14 · Paso 2 · 4/8 — Estrategias de precio por plan

**Qué se hizo** (TDD)
- 🔴 Rojo: 22 casos nuevos (estrategias, `forCustomer`, smoke `tests/Smoke/Paso2Test.php`
  de precios). Fallaron por clases/método inexistentes, y los 3 smoke de pro/enterprise
  por cobrar precio de lista.
- 🟢 Verde:
  - `Pricing/PercentageDiscount(int)` — lista con `discountedBy(%)`.
  - `Pricing/IncludedHours(BookingRepository, horas, %)` — uso del mes derivado de las
    reservas del cliente con inicio en el mismo `Y-m` (D77); incluidas =
    min(disponibles, medias horas) (D72); excedente = tarifa × medias horas / 2, redondeado,
    − %. El "orden de reserva" del spec sale solo: cada reserva guarda lo que consumió.
  - `BookingRepository::forCustomer(CustomerId)` + implementación en memoria.
  - `ApiFactory`: la constante `PLANS` se reemplaza por `plans()`, que compone las
    estrategias de cada plan (D79). Sumar un plan = una línea ahí.

**Casos destacados** — ejemplo del spec 9 h + 3 h = 36.00 (unit y smoke vía `Api`);
9,5 h + 1 h = media incluida + 9.00; redondeo del excedente antes del descuento
(1.725 → 1.73 − 0.17 = 1.56); cambio de mes y de año; uso de otro cliente no cuenta.

**Desvío del plan** — el test "las canceladas no suman horas" pasa a 5/8: hoy no existe
`Cancelled`, no se puede escribir de forma honesta.

**Detalles resueltos por el agente (D68)** — `IncludedHours` calcula el excedente directo
con la tarifa; valida horas ≥ 0 y % en 0..100; helper local `consumed()` en su test.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 256/256 ✅
(413 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 2 · 5/8 — Cancelación en el dominio

**Qué se hizo** (TDD)
- 🔴 Rojo: 41 casos nuevos (estados, `Booking::cancel`, `BookingDateTime`, penalidades,
  slot liberado, horas devueltas). 70 fallos, todos por piezas inexistentes.
  - Incidente: un dataset con `BookingStatus::Cancelled` (aún inexistente) rompía la
    **colección** de toda la suite (`DatasetMissing`), no solo ese test. Se pasó a strings
    + `BookingStatus::from()` para que el rojo sea por test.
- 🟢 Verde:
  - `BookingStatus` + `Cancelled`; `canBeCancelled()` y `occupiesSlot()` con `match`
    exhaustivo (D76).
  - `Booking`: `isActive()`, `fee(): ?Money`, `hasStartedBy($at)` (inicio inclusivo),
    `cancel($at, $fee)` con guardas `AlreadyCancelled` / `TooLateToCancel` como invariante;
    registra `BookingCancelled(bookingId, customerId, fee)` (sin timestamp, D53). `status`
    deja de ser `readonly` (aggregate rico, D30); el resto sigue `readonly`.
  - `BookingError` + `NotFound`, `AlreadyCancelled`, `TooLate`. La excepción
    `BookingNotFound` llega en 6/8 (la lanza el caso de uso).
  - `BookingDateTime::parse()` extraído de `TimeSlot` sin cambio de comportamiento (tests de
    `TimeSlot` intactos).
  - `SlotIsAvailable` e `IncludedHours` ignoran reservas inactivas: cancelar libera el
    horario y devuelve las horas incluidas (test pendiente del 4/8 incorporado).
  - `Plan/Cancellation/`: `CancellationPolicy`, `NoticeBasedFee(horas, %)`, `NoFee`. `Plan`
    suma `cancellation()`; `ApiFactory`: basic (24 h, 50 %), pro (2 h, 25 %), enterprise `NoFee`.

**Bordes cubiertos** — exactamente 24 h → 0; 23:59 h → 50 %; exactamente 2 h → 0; 1:59 h →
25 %; 25 % de 0.10 = 0.03; `$at` = inicio → too late; un minuto antes → se puede.

**Detalles resueltos por el agente (D68)** — nombre `BookingDateTime`; helper `plan()` con
`NoFee` por defecto; aviso calculado en minutos entre timestamps UTC.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 297/297 ✅
(467 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 2 · 6/8 — Caso de uso `CancelBooking`

**Qué se hizo** (TDD)
- 🔴 Rojo: 24 casos nuevos (errores sueltos, orden con errores simultáneos, fee por plan,
  efectos, `BookingView.fee`). Fallaron por `CancelBooking` inexistente y `fee` ausente.
- 🟢 Verde:
  - `CancelBookingCommand(bookingId, at)` con primitivos (D75: el parseo dentro del caso de uso).
  - `CancelBooking::handle(): Money` — orden explícito: find (vacío/inexistente →
    `BookingNotFound`) → `canBeCancelled` → `BookingDateTime::parse($at)` → `hasStartedBy`
    → fee vía `customer → plan → cancellation()` → `booking->cancel()` → save → publish.
  - `BookingNotFound::withId(string)` con id crudo (como `RoomNotFound`, D62).
  - Cliente de la reserva inexistente → `LogicException` (bug interno, no código del spec).
  - `BookingView` + `?string $fee` (null salvo cancelada, D73).

**Orden verificado con pares simultáneos** — not_found antes que invalid_time;
already_cancelled antes que invalid_time y too_late; invalid_time antes que too_late.

**Fee** — se calcula sobre el precio de la reserva (con el descuento del plan ya
aplicado): pro 25 % de 28.30 = 7.08. Fallar no guarda ni publica nada.

**Incidente menor** — quedó un FQN inline (`\DateTimeImmutable`) que ni Pint ni Rector
corrigen; se cambió por `use`. Ya estaba registrado como lección en el paso 1.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 320/320 ✅ ·
coverage **100 %**.

### 2026-12-14 · Paso 2 · 7/8 — `Api::cancel()` y smoke completo del paso 2

**Qué se hizo** (TDD)
- 🔴 Rojo: 17 casos smoke nuevos en `tests/Smoke/Paso2Test.php`; 16 fallaron por
  `Api::cancel()` inexistente (el de "confirmada sin `fee`" ya pasaba).
- 🟢 Verde:
  - `Api::cancel($bookingId, $at)` con la firma del Notion, vía `respond()`: `$at` mal
    formado sale como `invalid_time` sin código especial (D75).
  - `Api::booking()` agrega `'fee'` después de `'price'` solo si la reserva está cancelada
    (D73); para una confirmada la forma es idéntica al paso 1. PHPDoc con `fee?: string`.
  - `ApiFactory` arma `CancelBooking`; `BookRoom` y `CancelBooking` comparten el publisher.

**Smoke cubre** — fees por plan con bordes (24 h / 23:59 h, 2 h / 1:59 h, enterprise un
minuto antes) y redondeo sobre el precio con descuento (25 % de 37.74 = 9.44); cada código
de error y el orden con errores simultáneos; `booking()` cancelada con forma exacta y
`price` original; horario liberado y re-reservado; enterprise recupera horas (9 h − 1 h
cancelada + 3 h = 18.00) sin cambiar el precio de otras reservas. `Paso1Test` intacto.

**Detalle de interpretación** — tras cancelar, `price` conserva el precio original y `fee`
se informa aparte (el spec agrega `fee`, no modifica `price`).

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 337/337 ✅
(518 assertions) · coverage **100 %**.

### 2026-12-14 · Paso 2 · 8/8 — Cierre: review, README y resumen

**Code review** — `/code-review high 182025b..HEAD` (subagente en segundo plano):
**0 hallazgos**.

**`review-checklist`**
- Correctitud vs spec: cada regla del paso 2 con test unit + smoke; orden de errores de
  `cancel` verificado con pares simultáneos; canceladas liberan horario ✅.
- Diseño: `Api` sin lógica; Domain sin Illuminate; Open/Closed (plan nuevo = registro);
  sin ciclos entre módulos (arch test D80) ✅.
- PHP 8.3: `strict_types`, `final`, `match` exhaustivo en `BookingStatus`; dinero sin
  float, redondeo half-up solo en `Money` ✅. Sin `env()`/`dd`/`float` en `src/`.
- Hallazgo (doc, aplicado): la lista de decisiones de `CLAUDE.md` no incluía D51 ni
  D72–D80 → actualizada (es la guía que leen los agentes).
- `/security-review`: sigue diferido al paso 3 (sin I/O externo ni pagos en el paso 2).

**README** — estado del paso 2 ✅; estructura con `Plan/`; patrones (Strategy de precio y
penalidad, composición de estrategias, Registry, enum con transiciones); sección "Planes
(paso 2)"; códigos `booking_not_found`, `already_cancelled`, `too_late`; principio de
contrato de `Api` (D75).

**Resumen del paso 2**
- 8 commits TDD (`c9ecc14`…`f2df59e` + cierre), decisiones D72–D80, todas tomadas por el
  usuario salvo detalles D68 informados en cada paso.
- Tests: 211 → **337** (518 assertions), coverage **100 %**, PHPStan max sin errores.
- Lecciones: (1) `not->toUse()` sobre un array de namespaces en Pest no verifica nada →
  toda regla de arquitectura se valida contra una violación real; (2) un dataset que
  referencia un enum case inexistente rompe la colección de toda la suite; (3) los FQN
  inline no los corrigen ni Pint ni Rector.

### 2026-12-15 · Paso 3 — Contrato externo faltante y decisiones

**Qué se hizo** — Se releyó el spec del paso 3 (Notion). El spec remite a `docs/payflow.md`
y `docs/mailer.md` para ver cómo se usan los clientes de PayFlow y Mailer, pero **no
están en el repo ni en el Notion**. Los pidió el usuario y todavía no llegaron. Se analizó
si convenía avanzar con un contrato supuesto y cuánto costaría cambiarlo después.

**Análisis de impacto** — Los puertos (`PaymentGateway`, `Notifier`) salen del spec, no de
los docs que faltan: dominio, casos de uso y tests unitarios no conocen a los clientes.

| Si los docs reales difieren en… | Qué se toca | Costo |
|---|---|---|
| Nombres/firmas, formato del monto o de la respuesta | 2 adapters + fakes de smoke | Bajo |
| Cómo señalan rechazo vs timeout | Traducción dentro del adapter | Bajo |
| PayFlow acepta (o no) clave de idempotencia | Adapter; si no la acepta, riesgo documentado | Bajo |
| PayFlow asíncrono (pending/webhook) | Puerto, estado y caso de uso | Medio/alto (el spec no lo sugiere) |
| Mailer exige destinatario/email | `Customer` no tiene email: mapeo nuevo | Medio |

**Decisiones**

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D81 | Docs de PayFlow/Mailer ausentes | **Avanzar con clientes y adapters supuestos**, marcados `ASSUMPTION`, tratados como si fueran los reales; al llegar los docs se reemplazan | Esperar los docs | El paso 3 es el de más peso; la arquitectura hexagonal confina el supuesto a 2 adapters + fakes. Reemplazarlo demuestra el aislamiento |
| D82 · A1 | `booking()` de una reserva pagada y luego cancelada | **Conserva `transaction`**: aparece si la reserva se pagó alguna vez (con `status cancelled` y `fee`) | Solo mientras `status = paid` | Rastro del cobro realizado (base para un reembolso futuro, fuera del reto) |
| D83 · A2 | `pay()` / `flushNotifications()` sin `payments` / `mailer` | **Excepción al usar la dependencia faltante** (`LogicException`); `create()` sigue funcionando sin deps | Gateway nulo que devuelve `payment_unavailable`; exigirlas en `create()` | Principio D75: un error de configuración no es un código del spec. Exigirlas rompería los tests de los pasos 1 y 2 |
| D84 · A3 | Aviso al cancelar una reserva no pagada | **Siempre** se genera `booking_cancelled` | Solo si estaba pagada | Lectura literal ("al cancelar"); el cliente se entera de la penalidad |
| D85 · A4 | Aviso al pagar con precio `0.00` | **Sí**, `booking_paid` con `amount '0.00'` | Sin aviso | Queda pagada como cualquier otra: regla uniforme |
| D86 · B1 | Origen de los avisos pendientes (outbox) | **Suscriptor de Domain Events**: `Booking` registra `BookingPaid`/`BookingCancelled`, el publisher los entrega a un suscriptor que los encola | El caso de uso escribe en el outbox | Usa lo preparado en D31; los casos de uso no conocen los avisos (SRP) y un aviso nuevo no toca casos de uso |
| D87 · B2 | Cómo informa el gateway rechazo y timeout | **Excepciones tipadas** `PaymentRejected` / `PaymentUnavailable` (`DomainRuleViolation`) | Result object | Consistente con D33: `Api` las traduce sin lógica nueva; un solo mecanismo de errores |
| D88 · B3 | Idempotencia de `pay` | **Estado de la reserva + `bookingId` como clave de idempotencia** hacia PayFlow | Solo estado | El estado evita recobrar una reserva pagada; la clave cubre el timeout tras un cobro exitoso (que PayFlow la acepte es parte del supuesto D81) |
| D89 · B4 | Ubicación de los clientes supuestos | **`external/` con namespaces `PayFlow\` y `Mailer\`** en el `autoload` de `composer.json`, fuera de `App\` | `src/External` (`App\External\…`) | Se tratan como código del proveedor: quedan fuera de la app (hexagonal), fuera de coverage/PHPStan de `src/`, y reemplazarlos solo ajusta los adapters. Arch test: solo `Infrastructure` los usa |

**Interpretación (D68)** — "`flushNotifications()` los envía en orden": FIFO por orden de
creación; un aviso que falló conserva su lugar y sale primero en el próximo flush.

**Claude Code** — `notion-search` confirmó que los docs no están en el Notion;
`AskUserQuestion` para los bloques A (ambigüedades) y B (patrones). El usuario aprobó
editar el `autoload` de `composer.json` y correr `composer dump-autoload` (no es una
dependencia nueva).

### 2026-12-15 · Paso 3 — Plan aprobado

Plan armado en Plan Mode con la skill `feature-plan`; copia en
[`docs/plans/paso-3-pago-y-notificaciones.md`](plans/paso-3-pago-y-notificaciones.md).
7 pasos TDD: clientes supuestos en `external/` + autoload → `Paid` en el dominio →
`PayBooking` → avisos (outbox por suscriptor de eventos) → adapters PayFlow/Mailer →
`Api::pay` / `flushNotifications` + smoke → cierre con `/code-review`, `review-checklist`
y `/security-review`.

**Detalles D68** — clientes supuestos como interfaces (`PayFlow\PayFlowClient`,
`Mailer\Mailer`) para que los tests entreguen fakes; `TransactionId` como VO; errores de
pago en el módulo Booking; `NotificationFailed` es una excepción técnica (no
`DomainRuleViolation`); `Missing*` como null objects que lanzan `LogicException` (D83).

### 2026-12-15 · Paso 3 · 1/7 — Clientes supuestos en `external/`

**Qué se hizo**
- `external/PayFlow/` (`PayFlowClient` interface, `ChargeResult`, `TimeoutException`) y
  `external/Mailer/` (`Mailer` interface, `MailerException`), todos con docblock
  `ASSUMPTION (D81)`, más `external/README.md` que explica el supuesto y cómo reemplazarlo.
- `composer.json`: `PayFlow\` y `Mailer\` en `autoload.psr-4`; `composer dump-autoload`
  (autorizado por el usuario).
- `tests/ArchTest.php`: los clientes cargan desde `external/`; `App\Domain`,
  `App\Application` y `App\Api` no usan `PayFlow` ni `Mailer`.

**Contrato supuesto** — `PayFlowClient::charge(string $amount, string $idempotencyKey): ChargeResult`
(lanza `TimeoutException`); `Mailer::send(string $template, array $data): void` (lanza
`MailerException`). Interfaces para que los tests entreguen fakes (D68).

**TDD** — rojo: el test de autoload falló antes de `dump-autoload` ("Failed asserting that
false is true") → verde tras regenerarlo. La regla arch se probó con una violación real
(`LeakProbe` temporal en `Domain/Shared` y `Application/Port`): falló en ambos casos;
archivos borrados.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 339/339 ✅
(532 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 2/7 — Pago en el dominio

**Qué se hizo**
- `BookingStatus::Paid`: se puede cancelar y ocupa el horario; nuevo `canBePaid()` (solo
  `Confirmed`). Los `match` siguen exhaustivos (D76: la tabla de transiciones crece una fila).
- `TransactionId` (VO con `StringIdentifier`, como los demás ids).
- `Booking::markPaid(?TransactionId)`: guarda `canBePaid` → `InvalidBookingState`; queda
  `Paid`, recuerda que se pagó (`hasBeenPaid()`, también después de cancelar, D82) y
  registra `BookingPaid(bookingId, customerId, amount = price)`.
- `BookingError`: `invalid_state`, `payment_rejected`, `payment_unavailable`, con sus
  excepciones (`InvalidBookingState::cannotPay`, `PaymentRejected::forBooking`,
  `PaymentUnavailable::forBooking`, D87).

**Detalles D68** — `markPaid` recibe el cobro ya hecho: un rechazo o un timeout nunca tocan
la reserva. Pagar dos veces se rechaza en el agregado; devolver el mismo resultado
(idempotencia) es responsabilidad de `PayBooking`.

**TDD** — rojo: `ValueError` por el caso `paid` inexistente (datasets con strings, lección
del paso 2) y clases/métodos faltantes → verde.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 356/356 ✅
(568 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 3/7 — `PaymentGateway` y `PayBooking`

**Qué se hizo**
- Puerto `Application/Port/PaymentGateway::charge(BookingId $reference, Money): TransactionId`
  (`@throws PaymentRejected|PaymentUnavailable`, D87); la referencia es la clave de
  idempotencia (D88).
- `PayBooking` + `PayBookingCommand`, en orden: `booking_not_found` → ya pagada (devuelve
  su transacción, sin cobrar ni publicar, D88) → `invalid_state` → precio `0.00` sin llamar
  al gateway (D85) → cobro → `markPaid` → save → publish. El cobro va **antes** de mutar
  la reserva: un rechazo o timeout la deja `confirmed` y reintentable.
- `BookingView`: `paid` y `transaction` (se conservan tras cancelar, D82).

**Detalles D68**
- `tests/Support/ScriptedPaymentGateway`: doble del puerto que aprueba con `txn_<n>`,
  falla con la excepción que se le guionice y registra cada cobro (referencia y monto).
- `bookingOf()` se movió de `CancelBookingTest` a `tests/Pest.php` para reutilizarlo
  (Pint quitó los imports que quedaron sin uso).
- `findBooking()` queda repetido en `CancelBooking` y `PayBooking` (3 líneas): extraerlo
  agregaría una pieza sin requisito; se revisa en el code review del cierre.

**TDD** — rojo: clases `PayBooking`/`PayBookingCommand` y propiedades de `BookingView`
inexistentes → verde. Casos: not found (desconocido/vacío), cobro con referencia y monto,
evento, idempotencia (un solo cobro y un solo evento), `0.00`, `invalid_state` sin cobrar
(confirmada→cancelada y pagada→cancelada), rechazo y timeout dejan `confirmed` y el
reintento usa la misma referencia.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 368/368 ✅
(607 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 4/7 — Avisos: outbox, suscriptor y flush

**Qué se hizo**
- Puertos en `Application/Port`: `DomainEventSubscriber`, `NotificationOutbox`
  (`add`, `pending()` FIFO con claves estables, `markDelivered`) y `Notifier`
  (`@throws NotificationFailed`).
- `Application/Notification`: `Notification(type, data)`; `QueueBookingNotifications`
  (suscriptor, D86) traduce `BookingPaid` → `booking_paid {booking, amount}` y
  `BookingCancelled` → `booking_cancelled {booking, fee}`, e ignora el resto;
  `FlushNotifications` entrega en orden, cuenta las entregas, deja pendiente la que falla
  (conserva su lugar) y sigue; una entregada no se reenvía.
- `InMemoryDomainEventPublisher` recibe suscriptores y les entrega cada evento en orden,
  de forma síncrona (sigue guardando `published()`); `InMemoryNotificationOutbox`.

**Detalles D68**
- `Notification` vive en Application, no en Domain: el aviso es un mecanismo de entrega,
  no una regla de negocio (la regla es el evento).
- `NotificationFailed` es una excepción técnica (`RuntimeException`), no
  `DomainRuleViolation`: nunca llega a `Api` como código de error.
- `tests/Support/ScriptedNotifier`: entrega y registra; falla para los ids de reserva que
  se le indiquen (`failFor()`; sin argumentos vuelve a entregar todo).

**TDD** — rojo: clases inexistentes (15 tests) → verde. Casos: mapeo de cada evento,
eventos ignorados, flush vacío, orden y conteo, sin reenvío, fallo intermedio, reintento
del fallido primero, Mailer caído (0 entregados, todo pendiente), claves estables del
outbox, publisher con dos suscriptores.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 383/383 ✅
(630 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 5/7 — Adapters de PayFlow y Mailer

**Qué se hizo**
- `Infrastructure/Payment/PayFlowPaymentGateway(PayFlowClient)`: cobra con el monto como
  string de 2 decimales y el `bookingId` como clave de idempotencia (D88);
  `TimeoutException` → `PaymentUnavailable`, rechazo → `PaymentRejected` (D87); aprobado
  sin id de transacción → `UnexpectedValueException` (respuesta inválida del proveedor, no
  es un código del spec, D75).
- `Infrastructure/Notification/MailerNotifier(Mailer)`: envía `type` como template con
  sus datos; captura **solo** `MailerException` → `NotificationFailed` (conserva la causa);
  cualquier otro error es un bug y sale.
- `MissingPaymentGateway` / `MissingNotifier`: null objects que lanzan `LogicException`
  indicando qué dependencia pasar a `Api::create()` (D83).
- `tests/Support/FakePayFlowClient` y `FakeMailer`: implementan los clientes supuestos.
  El fake de PayFlow respeta la clave de idempotencia y permite guionar rechazo, timeout,
  **timeout después de cobrar** y aprobación sin id. El de Mailer puede estar caído o
  fallar para ciertas reservas.

**Prueba de D88** — `timeoutAfterChargingNext()`: el primer intento cobra pero da
timeout (`payment_unavailable`); el reintento devuelve la misma transacción y PayFlow
cobró **una sola vez**.

**TDD** — rojo: adapters inexistentes (11 tests) → verde. Rector propuso 2 cambios de
estilo en tests (`??` en el fake, tipo de retorno en una arrow fn): `rector:fix` y luego
`lint:fix`.

**Fricción** — Rector avisa que `withPreparedSets(earlyReturn: true)` está deprecado (sus
reglas pasaron a `codeQuality`/`codingStyle`). Es un cambio de configuración: se propone
en el cierre del paso, sin tocarlo ahora.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 394/394 ✅
(646 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 6/7 — `Api::pay`, `Api::flushNotifications` y smoke

**Qué se hizo**
- `Api::pay()` vía `respond()` → `['ok' => true, 'status' => 'paid', 'transaction' => …]`
  (`null` si no se cobró); `Api::flushNotifications()` delega; `booking()` agrega
  `transaction` una vez pagada, también después de cancelar (D82), antes de `fee`.
- `ApiFactory`: `KNOWN_DEPENDENCIES = ['payments', 'mailer']`; adapta `PayFlowClient` y
  `Mailer` (otro tipo → `InvalidArgumentException`); sin la dependencia usa `Missing*`
  (D83); un único publisher con el suscriptor de avisos y el outbox en memoria.
- `tests/Smoke/Paso3Test.php` (25 tests): ejemplos del spec de pago (aprobado, idempotente,
  `0.00`, cada error, rechazo/timeout reintentables, timeout tras cobro sin cobro doble),
  reservas pagadas (cancelar con reglas del paso 2, ocupan horario), avisos (Mailer caído,
  orden, fallo parcial y reintento, sin reenvío, `0.00` y cancelación sin pago, pagos
  fallidos/repetidos no avisan) y `create()` (sin deps, deps faltantes, tipos inválidos).

**PHPStan** — ampliar `respond()` a `string|null` debilitaba el tipo de `addCustomer`,
`book` y `cancel` (3 errores). En vez de ampliar sus firmas, `respond()` pasó a ser
genérico: `@template TValue of string|null`, `callable(): array<string, TValue>` →
`array<string, bool|string|TValue>`. Cada método conserva su tipo exacto.

**TDD** — rojo: `Unknown dependencies: payments, mailer.` → verde. `Paso1Test` y
`Paso2Test` sin cambios y en verde.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 417/417 ✅
(712 assertions) · coverage **100 %**.

### 2026-12-15 · Paso 3 · 7/7 — Cierre: reviews, fixes, README

**Reviews**
- `/code-review high 2118610..HEAD` (subagente en segundo plano): 4 hallazgos importantes.
- `/security-review`: el comando falla sin `origin/HEAD`, que no existe hasta el primer
  push (`git diff origin/HEAD...`; el remoto sí estaba configurado);
  se reemplazó por un subagente con el mismo foco sobre `2118610..HEAD`: 1 medio, 2 bajos.
- `review-checklist`: sin `env()`/`dd`/`dump`/`float` en `src/` ni `external/`; sin
  mensajes ni trazas expuestos; los 4 `catch` son específicos.

| Hallazgo | Origen | Resolución |
|---|---|---|
| Tras un rechazo, reintentar con la misma clave devuelve el mismo rechazo para siempre (el fake lo escondía) | code review | **D90**: clave por intento; el fake ahora guarda los rechazos por clave |
| `bookingId` como clave solo es único dentro de una instancia en memoria | ambos | Documentado como límite (D90) |
| Timeout que cobró y luego se cancela: el cobro queda sin rastro | code review | **D91**: la reserva queda "pago por verificar", también cancelada |
| Aprobación sin transacción sale de `Api` como excepción cruda | ambos | **D91**: `payment_unavailable` |
| Avisos: entrega "al menos una vez" | security | Documentado en el README |

**Decisiones**

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|----------|---------|--------------------------|--------|
| D90 | Clave de idempotencia (refina D88) | **Por intento: `PaymentReference` `{bookingId}#{n}`**; `Booking` guarda `n`; rechazo → `n+1`; incierto → misma clave | + referencia única generada (puerto `IdGenerator`); mantener `bookingId` | Un gateway responde una clave usada con su primer resultado: con una sola clave, un rechazo sería definitivo. La referencia única global agrega un puerto sin requisito en un sistema en memoria |
| D91 | Resultado incierto (timeout, aprobado sin transacción) | **`payment_unavailable` + reserva `confirmed` marcada "pago por verificar"** (`hasPaymentToVerify`), conservada al cancelar | Solo mapear la aprobación sin id; dejarlo como estaba | Cumple el spec (sigue `confirmed` y reintentable), no expone excepciones internas y un cobro oculto deja rastro. Conciliación/reembolso fuera de alcance |

**Detalles D68** — `PayBooking` guarda la reserva también cuando el cobro falla (registra el
intento); el principio "el cobro no cambia el estado" se mantiene: sigue `confirmed`.
`PaymentRejected`/`PaymentUnavailable` pasan a construirse con la referencia del intento.

**Pendiente de aprobación** — `rector.php`: `withPreparedSets(earlyReturn: true)` está
deprecado (Rector avisa que sus reglas pasaron a `codeQuality`/`codingStyle`).

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 431/431 ✅
(744 assertions) · coverage **100 %**.

**Resumen del paso 3**
- 7 commits TDD (`5aed531`…`a639c4b` + cierre), decisiones D81–D91, todas tomadas por el
  usuario salvo detalles D68 informados en cada paso.
- Tests: 337 → **431**, coverage **100 %**, PHPStan max sin errores.
- Lecciones: (1) un fake demasiado amable esconde bugs: el de PayFlow no guardaba los
  rechazos por clave y ocultó que el reintento era imposible; los fakes deben cumplir el
  contrato completo, no solo el camino feliz. (2) Ampliar un tipo compartido (`respond()`)
  debilita a todos sus usuarios: `@template` lo resolvió sin tocar firmas. (3) Dos reviews
  independientes (código y seguridad) se solaparon en 2 hallazgos y cada uno encontró algo
  que el otro no.

### 2026-12-15 · Configuración de Rector

**Qué se hizo** — Se reemplazó el set deprecado `withPreparedSets(earlyReturn: true)` por
`codingStyle: true`, que incluye sus reglas (aprobado por el usuario). El aviso de
deprecación desapareció.

**Detalles D68**
- `codingStyle` trae 3 reglas con cambios: comillas simplificadas en nombres de tests,
  salto de línea antes de asignaciones con `new`, y renombrar variables de `catch` según
  el tipo. Se aplicaron las 2 primeras (cosméticas, 10 archivos de tests) y se **saltea**
  `CatchExceptionNameMatchingTypeRector`: `$rejected`/`$unknown` dicen más que
  `$paymentRejected`/`$paymentUnavailable`.
- `SeparateMultiUseImportsRector` partía el `use HasFactory, Notifiable` del modelo `User`
  del skeleton y perdía su `@use HasFactory<UserFactory>` (PHPStan falló con
  `missingType.generics`). Se restauró el archivo y la regla se saltea solo ahí; el modelo
  se va con la limpieza D71.

**Lección** — Un dry-run con una copia de la configuración en otra carpeta "pasó" porque
las rutas no apuntaban al código (0 archivos procesados): un resultado vacío también hay
que verificarlo.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 431/431 ✅
(744 assertions) · coverage **100 %**.

### 2026-12-15 · Limpieza del skeleton (D71) y rol de Laravel

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|---|---|---|---|
| D92 | Restos del skeleton de Laravel | **Repo limpio**: se elimina lo que el reto no usa (DB, `User`, frontend, rutas de ejemplo, config de servicios no usados) y queda lo mínimo para que Laravel arranque y responda `/up` | Dejar el skeleton intacto | Lo que queda en el repo es lo que hay que leer: cada archivo responde a un requisito. Hay menos superficie para revisar en seguridad (auth, sesión, DB sin uso). No quedan pistas falsas, como `config/mail.php` al lado del Mailer del paso 3 o migraciones en un sistema que vive en memoria |
| D93 | Rol de Laravel | **Capa de entrega y tooling, no base del dominio**: `Domain` y `Application` son PHP puro; Laravel aporta arranque, health check y herramientas (Larastan, Pint, Rector-Laravel, plugin de Pest) | Laravel-first: modelos de Eloquent como entidades, el contenedor como composition root, facades en los casos de uso | Ver abajo |

**Por qué no depender al 100 % de Laravel en este escenario (D93)**
- **El spec lo define así.** `App\Api` es la puerta de entrada "como si fuera la capa HTTP" y todo vive en memoria. No hay HTTP real, DB, colas ni mail de Laravel que aprovechar: usarlos sería agregar piezas sin requisito.
- **Clientes externos no modificables.** PayFlow y Mailer se integran con puertos y adapters propios. Acoplarlos a facades o al contenedor no suma y complica los tests.
- **Tests rápidos y que prueban la independencia.** Dominio, aplicación y smoke corren sin arrancar el framework (D65); solo `/up` lo arranca. Un arch test impide que `Domain` use `Illuminate`.
- **Reemplazable y extensible.** Si mañana hay HTTP, un controller de Laravel llama a los casos de uso sin tocar el dominio. Si hay DB, Eloquent es un adapter más de `BookingRepository`. El framework se suma por los bordes, no desde el centro.
- **Qué no se pierde.** El stack sigue siendo Laravel 13 y su contenedor queda disponible para la capa de entrega.
- **Costo aceptado.** Hay wiring manual en `ApiFactory` (D27) y no se usan conveniencias de Laravel (validación, Mail, Queue), que este reto no necesita.

**Qué se hizo** (texto de D92/D93 aprobado por el usuario antes de escribirlo)
- `git rm`: `src/Models/User.php`, `src/Http/Controllers/Controller.php`,
  `src/Providers/AppServiceProvider.php` (vacío), `database/` (migraciones, factory, seeder),
  `resources/`, `vite.config.js`, `package.json`, `.npmrc`, `routes/web.php`,
  `routes/console.php` y `config/{auth,database,mail,queue,session,cache,filesystems,services}.php`
  (Laravel trae defaults). Se borró también `database/database.sqlite`, local y sin
  versionar, que creó `composer create-project`.
- `bootstrap/app.php`: solo `withRouting(health: '/up')`; `bootstrap/providers.php` vacío.
- `composer.json`: sin `Database\` en el autoload; `setup` y `post-create-project-cmd` sin
  `migrate` ni `npm`; sin el script `dev`.
- `.env.example` y `phpunit.xml`: solo `APP_*`, `LOG_*` y `CACHE_STORE`/`SESSION_DRIVER`
  (los defaults del framework usan `database`); `phpunit.xml` ya no excluye carpetas borradas.
- `rector.php`: sin `routes` ni el `skip` del modelo `User`.
- **Dependencias** (aprobado por el usuario): `composer remove laravel/tinker` y
  `composer remove --dev fakerphp/faker laravel/pail mockery/mockery`. Se fueron además 3
  transitivas (`psy/psysh`, `nikic/php-parser`, `hamcrest/hamcrest-php`); ningún paquete
  cambió de versión. `composer audit`: sin vulnerabilidades (el paquete abandonado
  `symplify/rule-doc-generator-contracts` ya estaba, viene de Rector).
- README (arquitectura y estructura) y skill `laravel13-conventions` actualizados.

**Fricciones**
- `composer remove` sin `--dev` no quita paquetes de `require-dev`: informa "Removal
  failed … still present".
- El hook `prePackageUninstall` de Laravel tiró avisos al desinstalar; no frenó nada.
- Se agregó `bootstrap` a las rutas de Rector y se revirtió: incluiría `bootstrap/cache`,
  que es generado.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 431/431 ✅
(744 assertions) · coverage **100 %**; `/up` responde (Feature) y `php artisan --version`
arranca (Laravel 13.46.0).

### 2026-12-15 · Validación por el evaluador: smoke, cobertura del spec y README

**Pregunta del usuario** — "Si soy el evaluador, ¿cómo valido que funcione según el
Notion?". Diagnóstico: cada regla tenía tests, pero no había una vía rápida para el
evaluador: el README mezclaba el uso con 93 decisiones, no había una matriz regla → test,
dos reglas estaban cubiertas solo con unit tests y no se sabía cómo correría el evaluador
sus `tests/paso-N.php`.

**Qué se hizo**
- **Smoke de los huecos** (`Paso1Test`, 23 casos vía `App\Api`): tabla completa de
  `invalid_time` (4 válidos, 14 inválidos) y orden de errores de `book()` con 5 pares.
  Pasaron en verde de entrada (el código ya cumplía); se verificó que pueden fallar
  rompiendo temporalmente el máximo de 8 h → 1 falla, y se restauró.
- **Tests del evaluador**: un `tests/paso-1.php` temporal confirmó que
  `vendor/bin/pest tests/paso-1.php` lo corre y que la suite completa no lo toma (busca
  `*Test.php`). Documentado en el README; archivo borrado.
- **`docs/SPEC-COVERAGE.md`**: cada regla del Notion (pasos 1–3) → smoke y unit que la
  verifican; se comprobó que existen todos los archivos citados.
- **README corto** (pedido del usuario): estado, cómo validarlo, **advertencia del paso 3**
  (con los clientes reales `Api::create` hoy lanza `InvalidArgumentException`, y qué se
  reemplaza), arquitectura con diagrama, 10 decisiones clave en una línea, estructura y
  mapa de docs. El detalle por tema pasó a **`docs/DECISIONES.md`**.

**Detalles D68** — nombres de los docs (`SPEC-COVERAGE.md`, `DECISIONES.md`) y formato de
la matriz (regla → smoke → unit).

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 454/454 ✅
(767 assertions) · coverage **100 %**.

### 2026-12-15 · `docs/AGENTS-WORKFLOW.md`

**Qué se hizo** — Entregable "cómo trabajamos con agentes", con la estructura acordada con
el usuario: configuración previa (`CLAUDE.md`, permisos, memoria, skills), ciclo por
paso, quién decide qué (D68), controles humanos e incidentes, herramientas de Claude Code,
calidad como red de seguridad, qué funcionó y qué no, números y cómo seguir (incluido el
reemplazo de los clientes supuestos). Remite a esta bitácora para el detalle.

---

## Resumen final del reto

| Métrica | Valor |
|---|---|
| Pasos | 3 (reservas → planes y cancelación → pago y avisos), 2026-12-14 a 2026-12-15 |
| Commits | 36, con OK explícito del usuario (salvo el primero, origen de D23/D24) |
| Decisiones | D1–D95: patrones, arquitectura, reglas y contratos decididos por el usuario; detalles D68 informados |
| Tests | 459 (786 assertions): unit, smoke por paso contra `App\Api`, arch tests y `/up` |
| Calidad | coverage 100 %, PHPStan max sin ignores ni baseline, Pint, Rector |
| Reviews | `/code-review` + `review-checklist` por paso; revisión de seguridad en el paso 3 |
| Entregables | [README](../README.md), [`DECISIONES.md`](DECISIONES.md), [`REQUERIMIENTOS.md`](REQUERIMIENTOS.md), [`SPEC-COVERAGE.md`](SPEC-COVERAGE.md), [`AGENTS-WORKFLOW.md`](AGENTS-WORKFLOW.md), esta bitácora |

**Pendientes conocidos**
- Reemplazar los clientes **supuestos** de PayFlow y Mailer cuando lleguen
  `docs/payflow.md` y `docs/mailer.md` (D81): `external/`, 2 adapters y 2 fakes. Hasta
  entonces, `Api::create()` con los clientes reales lanza `InvalidArgumentException`.
- Límites documentados: la clave de idempotencia parte del `bookingId`, único solo dentro
  de una instancia en memoria (D90); los avisos se entregan "al menos una vez"; la
  conciliación de pagos por verificar y los reembolsos quedan fuera del alcance (D91).

### 2026-12-15 · Auditoría de seguridad del repo público

**Contexto** — El evaluador pidió el repo público. `/security-review` revisa la diferencia
contra `origin/HEAD`, que después del push está vacía, así que se auditó el **repo
completo y su historial**.

**Qué se revisó**
- Agente principal: historial completo (29.482 líneas de `git log -p`) sin secretos (solo
  claves vacías del skeleton y lecturas `env()`); `.env`, claves, `auth.json`, SQLite y
  `settings.local.json` nunca se commitearon; sin `APP_KEY` real; sin datos personales en
  archivos. El email de autor de los commits es visible, como en todo repo público.
  `rtk` filtraba la salida de `git log`: se repitió con `rtk proxy` para no auditar a ciegas.
- Subagente independiente (todo `git ls-files`): sin hallazgos altos ni medios; 3 bajos.

| Hallazgo | Sev. | Resolución |
|---|---|---|
| La marca "pago por verificar" (D91) no se veía desde afuera: los docs decían que dejaba rastro | baja | **D94** (usuario) |
| `.env.example` con `APP_DEBUG=true`; `setup` lo copia como `.env` | baja | Comentario: solo desarrollo local, y qué valores usar en producción |
| La bitácora nombraba a una persona de la empresa evaluadora | baja | Reemplazado por "el evaluador" |

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|---|---|---|---|
| D94 | Visibilidad de "pago por verificar" | **`booking()` agrega `'payment' => 'to_verify'` solo cuando la reserva está marcada**, también cancelada; desaparece cuando un reintento resuelve el resultado | Solo corregir los docs | El rastro de un cobro posiblemente hecho tiene que poder consultarse; aditivo como `fee` y `transaction`: la forma del spec no cambia para las demás reservas |

**TDD** — rojo: `BookingView` sin `paymentToVerify` (4 tests) → verde. Smoke: timeout que
cobró → `to_verify` visible, se cancela y sigue visible; un reintento exitoso lo limpia;
las reservas sin pago incierto no tienen la clave.

**Tests** — `composer check`: Pint ✅ · PHPStan max ✅ · Rector ✅ · Pest 459/459 ✅
(786 assertions) · coverage **100 %**.

### 2026-12-15 · Validación desde un clon limpio

**Qué se hizo** — Se clonó el repo en una carpeta temporal, sin `.env`, y se siguieron los
pasos del README como un evaluador.
- Solo con `composer install`: 458 tests pasan y 1 warning (el test de `/up` no encuentra
  `.env`; exit 0).
- Con `composer setup` (install + `.env` desde `.env.example` + `APP_KEY`), `composer check`
  pasa con 459/459 y coverage 100 %, sin warnings. Smoke: Paso1 46, Paso2 21, Paso3 26.
- README: "Cómo validarlo" pasa de `composer install` a `composer setup` y aclara el warning.

### 2026-12-15 · Requerimientos en el repo (`docs/REQUERIMIENTOS.md`)

**Pedido del usuario** — Sumar el contenido del Notion como documento de requerimientos.

| # | Decisión | Elegida | Alternativas descartadas | Motivo |
|---|---|---|---|---|
| D95 | Cómo llevar el enunciado al repo | **Resumen con palabras propias**, que remite al Notion como texto oficial y aclara que no es copia | Copia textual (con permiso del evaluador o con el repo privado); resumen ahora y copia después | El repo es público y el enunciado es material de la empresa evaluadora: copiarlo lo publica entero, incluso para futuros candidatos. El usuario pidió dejar la decisión explícita: figura en el propio documento, en `DECISIONES.md` y en `CLAUDE.md` |

**Qué se hizo** — Se leyó el Notion con el MCP y se reescribió: marco, API, errores en el
orden del spec, ejemplos, tabla de planes y reglas de pago y avisos. Señala que
`docs/payflow.md` y `docs/mailer.md` no se recibieron (D81). Enlazado desde el README y
`SPEC-COVERAGE.md`. Sin cambios de código.

### 2026-12-15 · Sin nombres de la empresa evaluadora en el repo público

**Pedido del usuario** — Quitar del repo toda mención a la empresa evaluadora, porque el
repo es público.

**Qué se hizo** — 10 archivos: README, `CLAUDE.md`, `composer.json` (description), esta
bitácora, `REQUERIMIENTOS.md`, `SPEC-COVERAGE.md`, los 3 planes y la skill
`feature-plan`. Se reemplazó por "prueba técnica", "el evaluador", "la empresa
evaluadora" o "el enunciado (Notion)". `git grep` no encuentra menciones.

**Límite** — Las versiones anteriores siguen en el historial de git (19 líneas). Borrarlas
exige reescribir la historia y hacer `push --force`, que `CLAUDE.md` prohíbe: queda a
decisión del usuario, o se resuelve al pasar el repo a privado.

### 2026-12-15 · `CLAUDE.md` y skills al día

**Qué se hizo** — Revisión de la configuración del agente publicada en GitHub (idéntica a la
local; sin datos sensibles: `settings.local.json` nunca se subió). Se corrigió lo
desactualizado:
- `CLAUDE.md` y `php83-best-practices`: los errores ya no dicen "excepciones o result
  objects, a decidir"; dicen lo decidido (D33, D51).
- `CLAUDE.md`: se suman D92 y D93 a la lista de decisiones; el entorno se describe como
  requisito (PHP 8.3 + coverage) y la ruta de Homebrew queda como ejemplo de la máquina
  donde se construyó.
- `laravel13-conventions`: `config/flexi.php` no existe; queda en condicional.
- `bitacora-entry`: las entradas van al final del archivo.
- `CLAUDE.md` y `review-checklist`: `/security-review` solo revisa lo no subido; para el
  repo completo, un subagente.

Sin cambios de código.
