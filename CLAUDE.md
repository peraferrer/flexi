# CLAUDE.md — Flexi (prueba técnica)

Sistema de reservas de salas por hora para un coworking. Laravel 13 · PHP 8.3 · Pest 4.
Todo en memoria (sin base de datos). Spec completa: enunciado en Notion (pasos 1–3).
Respondé en español; código, identificadores y commits en inglés.

## Entorno

- PHP del proyecto: **8.3** (verificar con `php -v`) y una extensión de coverage (`pcov`
  o Xdebug). Si el `php` por defecto es otra versión, anteponer el PHP 8.3 al `PATH` antes
  de cualquier comando PHP/Composer. En la máquina donde se construyó (Homebrew, 8.6 por
  defecto): `export PATH="/opt/homebrew/opt/php@8.3/bin:$PATH"`.

## Comandos permitidos

Solo estos, más lectura (`ls`, `cat`, `grep`, `git status/diff/log`):

| Tarea | Comando |
|---|---|
| Tests | `composer test` (= `vendor/bin/pest`) |
| Un test | `vendor/bin/pest --filter=<nombre>` |
| Coverage | `composer test:coverage` (falla bajo el mínimo) |
| Estilo | `composer lint` (Pint) · `composer lint:fix` |
| Estático | `composer analyse` (PHPStan/Larastan, nivel max sobre `src/`) |
| Refactor | `composer rector` (dry-run) |
| Todo | `composer check` → lint + analyse + rector + test:coverage |

La salida de Pest llega en JSON compacto (`laravel/pao`). Para ver el reporte de
coverage completo: `PAO_DISABLE=1 vendor/bin/pest --coverage`.

## Restricciones (no negociables)

- **No ejecutar scripts ni binarios fuera de la tabla de arriba** sin pedir permiso
  explícito. Nada de `curl | sh`, scripts descargados, ni `php -r` con código arbitrario.
- **No instalar, quitar ni actualizar dependencias** (`composer require/update/remove`,
  `brew`, `pecl`, `npm`) sin aprobación. Al proponer una, justificar por qué.
- **No escribir secretos ni valores de entorno en el código**: nada de API keys, tokens,
  passwords, URLs de servicios ni credenciales hardcodeadas. Configuración vía `config/*.php`
  + `env()` **solo dentro de `config/`**; el código lee `config()`, nunca `env()`.
- **No leer ni modificar `.env`** (sí `.env.example`, sin valores reales).
- **Commits y push solo con OK explícito del usuario, cada vez.** Al cerrar un paso,
  *proponer* el commit (archivos + mensaje) y esperar aprobación. Un "sí" a un plan
  no autoriza commitear. `git push` está bloqueado: lo hace el usuario.
- No `git push --force`, `git reset --hard`, `git clean`, `rm -rf` ni reescribir historia.
- No tocar los clientes externos de PayFlow/Mailer (paso 3): se adaptan, no se modifican.
- No desactivar tests, bajar el umbral de coverage, ni agregar `@phpstan-ignore` /
  baseline para que algo "pase". Si hace falta, se discute.

## Skills del proyecto (`.claude/skills/`)

| Skill | Cuándo |
|---|---|
| `feature-plan` | Al iniciar un paso/feature: plantilla de plan |
| `tdd-cycle` | Al implementar: rojo → verde → refactor → `composer check` |
| `review-checklist` | Al cerrar plan/paso, junto a `/code-review` y `/security-review` |
| `php83-best-practices` | Al escribir/revisar clases PHP |
| `laravel13-conventions` | Al cablear dependencias, config o tests Feature |
| `bitacora-entry` | Tras cada plan, test run, review o decisión |

## Flujo de trabajo (obligatorio)

1. **Conversar el feature** — aclarar reglas y ambigüedades del spec antes de codear.
   Si una regla del Notion es ambigua, preguntar; no asumir.
2. **Plan** — usar Plan Mode. El plan lista: clases/archivos, patrones, casos de test
   (unit + smoke) y riesgos. Esperar aprobación antes de implementar.
3. **Tests primero** — escribir tests que fallen (rojo), luego implementar (verde),
   luego refactorizar. Ver skill `tdd-cycle`.
4. **Verificar** — `composer check` en verde antes de dar un paso por terminado.
   Reportar el resultado real (si falla, mostrar el output; no decir "debería andar").
5. **Code review** — al cerrar cada plan o paso relevante: `/code-review` + skill
   `review-checklist` + `/security-review` cuando haya I/O externo, pagos o input del usuario.
   `/security-review` compara contra `origin/HEAD`: solo revisa lo que no se subió. Para
   auditar el repo completo, usar un subagente con foco de seguridad.
   Aplicar fixes y volver a correr `composer check`.
6. **Bitácora** — agregar entrada en `docs/BITACORA.md` (ver abajo).

Pasos chicos: un plan por paso del reto (o sub-paso); no mezclar features en un cambio.

## Arquitectura

> Decisiones de diseño (D68): **patrones, arquitectura, reglas de negocio y contratos** las
> toma el usuario — presentar opciones con pros/contras + recomendación. **Detalles
> reversibles de bajo impacto** (nombres, carpetas, helpers de tests) los resuelve el agente
> con criterio de simplicidad, los registra en la bitácora y los informa en el resumen del paso.
> Criterio anti-sobrediseño: no agregar piezas (clases, interfaces, dependencias, carpetas)
> sin un requisito del spec que las pida.
> Decididas: **Hexagonal** (D25), **un caso de uso por clase sin bus** (D26),
> **Composition Root manual** `ApiFactory` (D27), **VOs para todo incl. IDs** (D28),
> **Money en centavos** (D29), **modelo rico** (D30), **Domain Events desde paso 1** (D31),
> **VO + Specification con orden explícito en el caso de uso** (D32), **excepciones tipadas + enum de códigos** (D33),
> **Repository + InMemory** (D34), **`PricingPolicy` como punto de extensión** (D35),
> **repos en Domain, puertos externos en `Application/Port`** (D36),
> **ids repetidos se rechazan** (D37), **VOs validan `addRoom`** (D38), **`PlanCode` + `PlanCatalog`, no enum** (D39–D40),
> **un enum de errores por módulo + interfaz `ErrorCode`** (D51),
> **principio de contrato de `Api`: código del spec si lo describe, si no excepción** (D75),
> **`BookingStatus` enum con transiciones, no State** (D76), **horas incluidas derivadas de las reservas** (D77),
> **`PricingPolicy` devuelve `Quote`** (D78), **Plan = composición de estrategias registradas en `ApiFactory`** (D79),
> **módulo `Domain/Plan`; ningún otro módulo de dominio depende de él** (D80),
> **clientes PayFlow/Mailer supuestos hasta tener los docs** (D81), **`transaction` se conserva al cancelar** (D82),
> **dependencia faltante → excepción al usarla** (D83), **toda cancelación y todo pago avisan** (D84–D85),
> **outbox alimentado por suscriptor de Domain Events** (D86), **errores de pago como excepciones tipadas** (D87),
> **idempotencia: estado + `bookingId` como clave** (D88), **clientes externos en `external/`, fuera de `App\`** (D89),
> **clave de idempotencia por intento de pago** (D90), **resultado incierto → `payment_unavailable` + reserva por verificar** (D91),
> **repo limpio: sin DB, modelos ni frontend del skeleton** (D92), **Laravel como capa de entrega, no base del dominio** (D93),
> **`booking()` muestra `'payment' => 'to_verify'` en ese caso** (D94),
> **requerimientos resumidos con palabras propias, no copia del Notion** (D95).

- `App\Api` (en `src/Api.php`) es la **fachada** que usan los tests: recibe y devuelve
  arrays/escalares. **Sin lógica de negocio**: solo traduce y delega a casos de uso.
- Autoload `App\` → `src/`. Una clase por archivo. Capas:
  - `src/Domain/` — entidades, value objects (`Money`, `TimeSlot`, …), reglas, interfaces
    de repositorio/puertos. **PHP puro: sin `Illuminate\*`** (lo verifica un arch test).
  - `src/Application/` — casos de uso (`BookRoom`, `CancelBooking`, `PayBooking`, …).
  - `src/Infrastructure/` — repositorios en memoria, adapters de PayFlow/Mailer, outbox.
- Dependencias apuntan hacia adentro: Infrastructure → Application → Domain.
- Extensión por planes (paso 2): Strategy + registro de planes; sumar un plan **no**
  modifica los existentes (Open/Closed).
- Errores de negocio: dentro del dominio, excepciones tipadas que extienden
  `DomainRuleViolation`, con un enum de códigos por módulo (D33, D51); `Api` las traduce a
  `['ok' => false, 'error' => 'overlap']`.

## Estándares PHP 8.3 / Laravel 13

- `declare(strict_types=1);` en todo archivo PHP.
- Clases `final` por defecto; `readonly` en value objects y DTOs; constructor promotion.
- `enum` respaldados para estados y planes (`BookingStatus`, códigos de error).
- Tipos en todo: parámetros, retornos, propiedades. Sin `mixed` salvo en la frontera `Api`.
- **Dinero nunca con float**: enteros en centavos o `bcmath` con strings; redondeo
  half-up centralizado en `Money`. Salida siempre string con 2 decimales.
- Fechas con `DateTimeImmutable` y parseo estricto (`!Y-m-d H:i`); reloj inyectable si
  hace falta "ahora".
- Inmutabilidad, métodos chicos, nombres del dominio (ubiquitous language del spec).
- Sin facades ni helpers de Laravel dentro de `Domain/`/`Application/`; inyección por
  constructor.
- Estilo: Pint (preset laravel). Estático: PHPStan nivel max sin errores.

## Testing

- Pest 4. `tests/Unit/` por clase de dominio/aplicación; `tests/Smoke/` contra `App\Api`
  **sin bootear Laravel** (D65), replicando los ejemplos del Notion (`tests/Smoke/Paso1Test.php`, etc.).
  `tests/Feature/` solo para lo que necesita el framework (ej. `/up`).
- Cada regla del spec y cada código de error tiene al menos un test; también los bordes
  (20:00 como fin, reservas contiguas, redondeo `1.15 × 1.5 = 1.73`, orden de errores).
- Arch tests (`tests/ArchTest.php`): Domain sin Illuminate, `strict_types` global,
  sin `dd/dump/var_dump`, clases de dominio `final`.
- Coverage mínimo: **90 %** líneas (objetivo 100 % en `Domain/`).
- Dobles de prueba para PayFlow/Mailer: fakes en memoria, sin red.

## Seguridad (revisar en cada review)

- Validar y normalizar todo input en la frontera (`Api`) antes de llegar al dominio.
- Sin secretos en código, tests, logs ni bitácora.
- Idempotencia en pagos (no cobrar dos veces), manejo de timeouts y fallos de terceros.
- No exponer excepciones internas ni stack traces en respuestas de `Api`.
- Dependencias: correr `composer audit` al sumar/actualizar paquetes.

## Bitácora (`docs/BITACORA.md`)

Actualizar después de cada plan aprobado, ciclo de tests, review y decisión técnica:
fecha, qué se hizo, decisiones (con alternativas y motivo), patrones, skills/comandos de
Claude Code usados, resultado de tests y coverage, hallazgos de review. Es la fuente para
el `README.md` (decisiones técnicas) y `docs/AGENTS-WORKFLOW.md` (cómo trabajamos con
agentes), ambos entregables.

## Git

- Commits chicos, Conventional Commits en inglés (`feat:`, `test:`, `refactor:`, `docs:`).
- Un commit por paso verde del plan; nunca commitear con `composer check` en rojo.
- Flujo: `composer check` verde → mostrar `git status` + mensaje propuesto → esperar OK →
  recién ahí `git commit`.
