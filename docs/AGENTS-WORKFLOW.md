# Cómo trabajamos con agentes

Flexi se construyó con **Claude Code** como par de programación. La regla central:
**el humano decide, el agente propone, ejecuta y documenta**. Este documento resume el
método; el detalle de cada paso, decisión e incidente está en la [bitácora](BITACORA.md).

## 1. Configuración antes de escribir código

Lo primero no fue código sino el marco de trabajo del agente (D6–D13):

| Pieza | Qué fija |
|---|---|
| [`CLAUDE.md`](../CLAUDE.md) | Flujo obligatorio, arquitectura, estándares PHP 8.3, restricciones y lista de decisiones ya tomadas. Es lo primero que lee el agente en cada sesión |
| `.claude/settings.json` | Permisos que **imponen** las reglas, no solo las sugieren: *deny* para leer `.env`, `git push`, `rm -rf`, `curl`; *ask* para commits, cambios de dependencias y `artisan`; *allow* solo para los comandos de calidad |
| Memoria persistente | Tres reglas del usuario que sobreviven entre sesiones: el flujo de trabajo, commits solo con OK explícito y que los patrones los decide el usuario |
| Skills del proyecto (`.claude/skills/`) | Procedimientos reutilizables, ver abajo |

| Skill | Cuándo se usa |
|---|---|
| `feature-plan` | Al iniciar cada paso: reglas en el orden del spec, diseño, casos de test, riesgos |
| `tdd-cycle` | Al implementar: rojo por la razón correcta → verde → refactor → `composer check` |
| `review-checklist` | Al cerrar cada paso, junto a `/code-review` y la revisión de seguridad |
| `php83-best-practices` | Al escribir clases: VOs `readonly`, enums, dinero sin float, fechas estrictas |
| `laravel13-conventions` | Al cablear: Laravel como capa de entrega, nunca dentro del dominio |
| `bitacora-entry` | Después de cada plan, ciclo de tests, review o decisión |

## 2. El ciclo de cada paso

```
 Notion (MCP) ─▶ ambigüedades y patrones ─▶ decisiones ─▶ Plan Mode ─▶ TDD en sub-pasos ─▶ cierre
                  opciones + recomendación   en la        feature-plan   rojo → verde →       /code-review
                  (AskUserQuestion)          bitácora     + docs/plans   composer check       + seguridad
                  ▲ decide el usuario                                    ▼                    + checklist
                                                                    commit con OK          → fixes → docs
```

1. **Leer el spec** directo del Notion con el MCP, sin copiarlo a mano.
2. **Conversar antes de codear**: el agente lista ambigüedades (bloque A) y decisiones de
   patrones (bloque B), cada una con opciones, pros y contras, y una recomendación.
3. **Registrar** cada decisión en la bitácora con alternativas descartadas y motivo (D1–D93).
4. **Plan Mode** con la skill `feature-plan`; aprobado el plan, se copia a [`docs/plans/`](plans/).
5. **TDD en sub-pasos chicos** (7 u 8 por paso del reto). Cada uno termina en
   `composer check` verde (Pint, PHPStan max, Rector, Pest con coverage) y una propuesta
   de commit que espera el OK.
6. **Cierre**: `/code-review high` y la revisión de seguridad corren como subagentes en
   segundo plano mientras el agente hace el `review-checklist`; luego fixes, README y bitácora.

## 3. Quién decide qué (D68)

| Lo decide el usuario | Lo resuelve el agente (y lo informa) |
|---|---|
| Patrones y arquitectura | Nombres de clases, carpetas y helpers de tests |
| Reglas de negocio y huecos del spec | Formato de documentos y mensajes |
| Contratos (`Api`, puertos, códigos de error) | Detalles reversibles de bajo impacto |
| Dependencias, permisos, commits | — |

La regla nació de un problema real: decidir detalles chicos con el mismo rigor que la
arquitectura frenaba el avance. Ejemplos de decisiones del usuario: enum con transiciones
en vez de State (D76), outbox por suscriptor de eventos (D86), clave de idempotencia por
intento (D90). El usuario cuestionó recomendaciones y en varios casos el agente **retiró
argumentos débiles** (el aforo de D55, la carpeta `Bootstrap/` de D67, un `ErrorCode`
central): proponer no es imponer.

## 4. Controles humanos

- **Commits**: el primer commit se hizo interpretando un "sí" al plan como autorización.
  Desde entonces (D23, D24) cada commit muestra estado y mensaje y espera un OK
  explícito; `git commit` está en *ask* y `git push` en *deny*.
- **Permisos**: el agente no edita su propia configuración de permisos sin autorización.
- **Dependencias**: agregar o quitar paquetes requiere aprobación (`composer remove` de 4
  paquetes en D92, con justificación).
- **Textos sensibles**: el texto de D92 y D93 se mostró y aprobó antes de escribirse.
- **Contrato faltante**: sin los docs de PayFlow y Mailer, el agente explicó el costo de
  avanzar con supuestos y el usuario eligió hacerlo, aislados en `external/` (D81, D89).

## 5. Herramientas de Claude Code y para qué sirvieron

| Herramienta | Uso |
|---|---|
| Plan Mode | Un plan aprobado por paso antes de tocar código |
| `AskUserQuestion` | Decisiones con opciones y recomendación, sin texto libre ambiguo |
| Subagentes en segundo plano | `/code-review` y revisión de seguridad en paralelo con el trabajo; una opinión no anclada en la del agente principal |
| Skills del proyecto | Mismo procedimiento en cada paso sin repetir instrucciones |
| Notion MCP | Leer el spec y buscar los docs faltantes |
| Memoria persistente | Reglas del usuario entre sesiones |
| Hooks y salida compacta | Comandos reescritos para ahorrar tokens; `laravel/pao` comprime la salida de Pest y PHPStan (`PAO_DISABLE=1` para el reporte completo) |

## 6. La calidad como red de seguridad

- **Un único gate**: `composer check`. Nunca se commiteó en rojo.
- **PHPStan max** funcionó como un revisor más: detectó lógica inútil y tipos que se
  debilitaban (resuelto con `@template` en vez de ampliar firmas).
- **Arch tests validados contra violaciones reales**: cada regla se probó con un archivo
  temporal que la rompía.
- **Smoke tests sin Laravel** contra `App\Api`, con la matriz
  [`SPEC-COVERAGE.md`](SPEC-COVERAGE.md) de regla del Notion → test.
- **Coverage 100 %**, sin `@phpstan-ignore` ni baseline.

## 7. Qué funcionó y qué no

**Funcionó**
- Decidir con opciones y recomendación: el usuario elige con contexto y la bitácora
  conserva el porqué.
- TDD con "rojo por la razón correcta", y probar que un test verde **puede** fallar.
- Dos reviews independientes: se solaparon en 2 hallazgos y cada una encontró algo que
  la otra no (paso 3).
- Avanzar con un contrato supuesto pero aislado: el costo de reemplazarlo es acotado y
  conocido.

**Fricciones y lecciones**
- Un fake demasiado amable escondió un bug: el de PayFlow no guardaba los rechazos por
  clave y ocultó que reintentar era imposible. Los fakes deben cumplir el contrato completo.
- `expect([namespaces])->not->toUse()` en Pest no verificaba nada: toda regla de
  arquitectura se valida contra una violación real.
- Un dry-run de Rector "sin cambios" no había procesado archivos: un resultado vacío
  también se verifica.
- `/security-review` compara contra `origin/HEAD`, que no existe hasta el primer push: se
  reemplazó por un subagente con el mismo foco (el diagnóstico inicial, "falta el remoto",
  era incorrecto).
- Entorno: PHP 8.3 keg-only con 8.6 por defecto, `pcov` con dos fallas de instalación,
  variables de zsh, orden Rector → Pint.

## 8. En números

| Métrica | Valor |
|---|---|
| Pasos del reto | 3, en 2 días |
| Commits | 32, todos con OK explícito salvo el primero |
| Decisiones registradas | 93 (D1–D93) |
| Tests / assertions | 454 / 767 |
| Coverage | 100 % |
| PHPStan | nivel max, 0 errores, sin ignores ni baseline |

## 9. Cómo seguir con un agente

1. Leer [`CLAUDE.md`](../CLAUDE.md), el [README](../README.md) y el último resumen de la
   [bitácora](BITACORA.md).
2. Para un cambio nuevo: mismo ciclo (conversar → plan → TDD → review → bitácora).
3. **Cuando lleguen `docs/payflow.md` y `docs/mailer.md`**: reemplazar `external/`, adaptar
   `PayFlowPaymentGateway` y `MailerNotifier`, actualizar `FakePayFlowClient` y
   `FakeMailer`, correr `composer check` y registrar las diferencias con el contrato
   supuesto. Dominio, casos de uso y sus tests no deberían cambiar.
