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
| T3 | S3 | delegado (W-Prod, base `sigpap_e2e_w1`) | hecho | E2E-02, E2E-03, E2E-06 (`34db41b`, `7c113eb`); corrida aislada 8/8, exit 0 |
| T4 | S3 | delegado (W-Abast, base `sigpap_e2e_w2`) | hecho | E2E-04, E2E-05 (`3b2063a`); corrida aislada 7/7, exit 0 |
| T5 | S3 | delegado (W-Ger, base `sigpap_e2e_w3`) | hecho | E2E-07, E2E-08 (`34db41b`); corrida 11/11, exit 0 |
| T6 | S4, S5 | inline | hecho | job `e2e` en `.github/workflows/ci.yml` (`e4f58d6`); **no verificado en GitHub Actions** (sin push) |
| T7 | S3, S7 | inline | hecho | corrida completa desde cero en `sigpap_e2e`, commit `8c54372` (código final, tras las revisiones): 22 passed (20,0 min), exit 0 |

## Log

- **L1** (2026-12-02): objetivo del usuario, fases 3, 4 y 5 sin preguntas intermedias; dudas en "Preguntas pendientes".
- **L2**: diseño. La base `sigpap_e2e` se reconstruye en cada corrida (`migrate:fresh --seed` + `ReinicioDeDatosSeeder`: catálogo base y dos meses de historial). Cada flujo que necesita un escenario Demo lo prepara con `EscenariosDeDemoService::preparar` vía `tests/e2e/support/preparar.php`. Un usuario E2E por rol con contraseña aleatoria por corrida (`tests/e2e/.auth/`, excluido de git). El servidor es el de PHP sobre `public/` con variables de entorno propias (`APP_ENV=testing`, cola `sync`, mail `log`, motor ML del virtualenv, directorio de modelos temporal); en Laravel las variables reales pisan `.env`.
- **L3**: no hace falta cambiar código de la aplicación para la infraestructura. `preparar.php` vive en `tests/e2e/support/` y solo corre en local/testing.
- **L4**: E2E-01: cada rol inicia sesión por el formulario y abre una pantalla por área; la matriz esperada es la de `PermissionSeeder`. Más un caso con credenciales inválidas. Corrida: 11/11, exit 0 (4,4 min, casi todo el setup de datos).
- **L5**: tres escritores en paralelo, cada uno con su base (`sigpap_e2e_w1`, `w2`, `w3`) y su puerto. Las sesiones y los reportes se separaron por base para que no se pisaran (`1034bbe`). Dos escritores se cortaron por el límite de uso y se reanudaron. Preparar un escenario Demo tarda hasta ~5 min con la máquina cargada, así que el timeout del helper se subió a 900 s.
- **L6**: E2E-02 a E2E-08 implementados sin cambios en el código de la aplicación. Ajustes propios:
  - E2E-07 usa el helper compartido.
  - E2E-08 elige un valor distinto del actual, para que funcione aunque se reutilice la base.
  - E2E-06 espera las filas del historial y verifica el recálculo de la proyección en lugar del banner de conflicto, que depende del margen del escenario y del modelo entrenado.
- **L7**: hallazgo de E2E-08, verificado con validación directa: los parámetros que la pantalla muestra como numéricos pero no tienen regla numérica propia (por ejemplo `prod_umbral_calidad`) se rechazan con "must be a string". Queda fijado como falla esperada (DEF-19). El escritor había informado que fallaba "cualquier parámetro numérico", pero `compras_ranking_ventana_meses` sí se guarda: lo comprobé.
- **L8**: incidente recurrente: cada revisión de gga que no estaba en caché dejó el índice de git con entradas sin objeto, y el commit fallaba. La causa probable es que `opencode run` hereda `GIT_INDEX_FILE` del hook de pre-commit y escribe nuestro índice desde sus snapshots. Se recuperó cada vez con `git read-tree HEAD` y un reintento con la revisión en caché; `git fsck` quedó limpio después de cada commit. No se usó `--no-verify`.
- **L9**: primera corrida completa: 21/22, falló E2E-06 por una carrera al leer el historial. Arreglado en `7c113eb`.
- **L10**: corrida final completa desde cero (commit `7c113eb`): 22 passed, exit 0. El CI de GitHub Actions **no se verificó**: no hubo push.
- **L11**: en local, la aplicación usa el servidor de Vite del desarrollador si existe `public/hot` (`npm run dev` corriendo). En CI no hay `public/hot`, así que usa los assets compilados del paso `npm run build`.
- **L12**: revisión nativa acotada al commit del CI (`e4f58d6`, lineage `review-f2f1597c1e5ee95c`): aprobada y reconocida. La lente de riesgo no tuvo hallazgos; la de resiliencia dejó 2 advertencias, aplicadas: `timeout-minutes: 60` en el job `e2e`, y `DB_DATABASE`/`E2E_DB` explícitos en su entorno.
- **L13**: la revisión de la rama completa vuelve a dar `lens_context_budget_exceeded`, así que se revisó por tramos con tu consentimiento. Los tres tramos quedaron aprobados y reconocidos:
  - **A** (infraestructura, `e7defc3` + `1034bbe`, lineage `review-cb6d10765e26a26d`). Aplicado:
    - el setup se niega a correr si `E2E_DB` no es una base `…_e2e`, porque corre `migrate:fresh`;
    - el directorio de modelos se vacía al reconstruir;
    - sesión y caché van a la base E2E (`database`) en lugar de archivos compartidos.

    No aplicado:
    - la reutilización de sesiones por rol, porque el revisor vio solo ese tramo y los specs de B sí la usan;
    - el reconstruir siempre el build;
    - el enmascarar la contraseña de la traza, porque es aleatoria por corrida.
  - **B** (specs, `3b2063a`..`7c113eb`, `review-2766a532a803c7a5`). Aplicado:
    - E2E-05 espera a que termine la adjudicación antes de navegar;
    - E2E-03 espera el envío del parte;
    - E2E-04 deja de mirar el estado de la primera fila, que podía ser otra orden; los deltas de stock prueban la reserva;
    - E2E-02 lee los números con formato es-AR;
    - E2E-06 compara la proyección de las barras sin el % de avance y saca la precondición del banner.

    No aplicado:
    - la repetibilidad de E2E-05 con `E2E_REUSE_DB`: la corrida completa reconstruye la base;
    - restaurar los parámetros que cambia E2E-08;
    - el mensaje de error de JSON.
  - **C** (`00d1db5`, `review-909e4d61aaa0ac2f`): sin hallazgos.

  No se revisaron los commits de documentación generada: son casos, tablas y logs en Markdown.
- **L14**: tramo D (`955001f`, correcciones de la revisión, lineage `review-5c9bcd47b3cce010`): aprobado y reconocido. Observación válida: `waitForLoadState('networkidle')` no espera los envíos XHR de Inertia. E2E-03 y E2E-05 ahora esperan la respuesta del `POST` (`8c54372`; 7/7, exit 0 en `sigpap_e2e_w1`). El parser de números de E2E-02 trata `.` como separador de miles solo si hay coma decimal: hoy las pantallas muestran `2229.00` o enteros.

## Preguntas pendientes

- **P1**: el plan nombra el escenario Demo "Un día normal", pero ese escenario vive en el PR #115, que todavía no está mergeado en `main`. La Fase 4 usa `ReinicioDeDatosSeeder` (catálogo y dos meses de historial) y los escenarios Demo que sí están en `main` (cuello de botella, abastecimiento, pedido urgente, recomendaciones, reentrenamiento). ¿Se mantiene así o se espera al #115?
- **P2**: el supervisor recibe 403 en `/predictivo/tablero` (`predictivo.consultar` lo tienen solo el Administrador y el Gerente). E2E-06 verifica el recálculo en el Gantt de Producción. ¿El supervisor también debería ver el tablero predictivo?
- **P3**: DEF-19 (los parámetros numéricos sin regla propia se rechazan) quedó fijado como falla esperada. ¿Se corrige ahora, en un PR aparte, o se deja para después de la entrega?
- **P4**: cada revisión de gga que no está en caché daña el índice de git (L8). ¿Lo revisás en la configuración de gga/opencode (por ejemplo, que opencode no herede `GIT_INDEX_FILE`), o seguimos recuperando el índice después de cada commit?
- **P5**: la revisión nativa (receipt-driven development) de toda la rama no entra en el presupuesto de contexto del revisor (`lens_context_budget_exceeded`). Se hizo una revisión acotada al commit del job de CI (`e4f58d6`): aprobada (L12). El resto del código se revisó por tramos (L13).
