# Pruebas — Fase 4 (E2E)

Objetivo: implementar la Fase 4 de `docs/4-implementacion/plan-de-pruebas.md` (§5.4 y §9). Rama `test/fases-3-5-aceptacion-e2e-docs` desde `main` (`453e642`). Entrega: `ask-on-risk`. Runner: `npx playwright test` (código de salida verificado).

## Specs

- **S1** — cita: "Instalá Playwright. Está previsto en el plan, así que esa dependencia está autorizada."
- **S2** — cita: "Preparé la base sigpap_e2e con los escenarios Demo que define el plan."
- **S3** — cita: "Implementá los flujos E2E-01 a E2E-08 de la tabla del plan."
- **S4** — cita: "Creá el job de CI con trazas y video como artefactos."
- **S5** — cita: "Si no podés verificar el CI desde acá, corré Playwright localmente y decí explícitamente que el CI no se verificó."
- **S6** — cita: "No cambies código de la aplicación salvo lo necesario para que las pruebas corran. Si lo hacés, decilo."
- **S7** — cita: "Verificá el código de salida de los comandos, no solo el texto "passed"."
- **S8** — Plan §5.4, cita: "Cada ejecución parte de una base `sigpap_e2e` cargada con los escenarios del módulo Demo (`app/Modules/Demo/Escenarios/`), por ejemplo "Un día normal"." y "La sesión de cada rol se prepara una sola vez y se reutiliza (`storageState`)."

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1, S2, S7, S8 | inline | hecho | Playwright 1.65.2 + Chromium; `playwright.config.ts`, `tests/e2e/support/*` (identificadores de infraestructura en inglés, AGENTS.md); corrida local 11/11, exit 0 |
| T2 | S3 | inline | hecho | E2E-01 en `tests/e2e/e2e-01-acceso-por-rol.spec.ts` |
| T3 | S3 | delegado (W-Prod, base `sigpap_e2e_w1`) | pendiente | E2E-02, E2E-03, E2E-06 |
| T4 | S3 | delegado (W-Abast, base `sigpap_e2e_w2`) | pendiente | E2E-04, E2E-05 |
| T5 | S3 | delegado (W-Ger, base `sigpap_e2e_w3`) | pendiente | E2E-07, E2E-08 |
| T6 | S4, S5 | inline | pendiente | job `e2e` en CI |
| T7 | S3, S7 | inline | pendiente | corrida completa de los 8 flujos en la base `sigpap_e2e` |

## Log

- **L1** (2026-12-02): objetivo del usuario, fases 3, 4 y 5 sin preguntas intermedias; dudas en "Preguntas pendientes".
- **L2**: diseño. La base `sigpap_e2e` se reconstruye en cada corrida (`migrate:fresh --seed` + `ReinicioDeDatosSeeder`: catálogo base y dos meses de historial). Cada flujo que necesita un escenario Demo lo prepara con `EscenariosDeDemoService::preparar` vía `tests/e2e/support/preparar.php`. Un usuario E2E por rol con contraseña aleatoria por corrida (`tests/e2e/.auth/`, excluido de git). El servidor es el de PHP sobre `public/` con variables de entorno propias (`APP_ENV=testing`, cola `sync`, mail `log`, motor ML del virtualenv, directorio de modelos temporal); en Laravel las variables reales pisan `.env`.
- **L3**: no hace falta cambiar código de la aplicación para la infraestructura. `preparar.php` vive en `tests/e2e/support/` y solo corre en local/testing.
- **L4**: E2E-01: cada rol inicia sesión por el formulario y abre una pantalla por área; la matriz esperada es la de `PermissionSeeder`. Más un caso con credenciales inválidas. Corrida: 11/11, exit 0 (4,4 min, casi todo el setup de datos).

## Preguntas pendientes

- **P1**: el plan nombra el escenario Demo "Un día normal", pero ese escenario vive en el PR #115, que todavía no está mergeado en `main`. La Fase 4 usa `ReinicioDeDatosSeeder` (catálogo y dos meses de historial) y los escenarios Demo que sí están en `main` (cuello de botella, abastecimiento, pedido urgente, recomendaciones, reentrenamiento). ¿Se mantiene así o se espera al #115?
