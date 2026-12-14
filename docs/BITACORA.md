# Bitácora de construcción — Flexi (prueba técnica Assist 365)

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
- Fuente: Notion "Assist 365" (3 pasos: reservas → planes/cancelación → pago/notificaciones).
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
