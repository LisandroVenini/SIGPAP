# Pruebas — Fase 0 (base de cobertura)

Objetivo: implementar la Fase 0 de `docs/4-implementacion/plan-de-pruebas.md`. Rama `test/fase-0-cobertura` (desde `main` en `7d044c2`). Entrega: `ask-on-risk`. Runners: `php artisan test`, `npm run test:js`, `pytest` (en `ml-engine/`).

## Specs

- **S1** — Fase 0 del plan (§9), cita: "Aprobar e instalar las dependencias de cobertura. Habilitar `--coverage` en PHPUnit, Vitest y pytest. Agregar pytest y los reportes de cobertura al CI. Crear `tests/Unit/` y `docs/4-implementacion/pruebas/` con las plantillas de §8."
- **S2** — Criterio de finalización, cita: "El CI publica la cobertura de las tres capas y corre pytest."
- **S3** — Dependencias aprobadas por el usuario, cita: "Las dependencias nuevas tambien estan aprobadas asi que las podes instalar". Para la Fase 0 aplican PCOV, `@vitest/coverage-v8` y `pytest-cov`; Playwright corresponde a la Fase 4.
- **S4** — Registro por corrida de CI (§8.3), cita: "Para cada corrida se guardan los reportes JUnit XML y de cobertura como artefactos."
- **S5** — Plantillas de §8: especificación de casos (`pruebas/casos/`), registro de ejecución y informe de pruebas.
- **Supuesto A1** — La Fase 0 publica la cobertura sin exigir un mínimo; el umbral de 70% se aplica al cerrar la Fase 1 (criterio de salida §7).

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1, S3 | inline | hecho | `@vitest/coverage-v8@5.0.5`, `pytest-cov==7.1.0` instalados; PCOV disponible (ver L4) |
| T2 | S1, S4 | inline | hecho | scripts `test:coverage` / `test:js:coverage` + pytest `--cov`; los tres generan cobertura y JUnit localmente |
| T3 | S1, S2, S4 | inline | hecho | CI: `coverage: pcov`, job `ml-engine`, resumen y artefactos; YAML parsea; comandos de resumen probados localmente |
| T4 | S1, S5 | inline | hecho | `docs/4-implementacion/pruebas/` (3 plantillas) + plan §3.1 y §6.1 |

- T1: instalar `@vitest/coverage-v8` y `pytest-cov`; verificar PCOV.
- T2: scripts de cobertura + JUnit para PHPUnit, Vitest y pytest; ignorar `coverage/` en git.
- T3: CI con job de pytest y artefactos de cobertura y JUnit de las tres capas.
- T4: `docs/4-implementacion/pruebas/` con plantillas y plan actualizado. `tests/Unit/` ya estaba versionado (vacío, commit `7c0081e`).

## Log

- **L1** (2026-12-01): "perfecto, ya lei el plan y esta todo aprobado. Empecemos con la fase 0. Las dependencias nuevas tambien estan aprobadas asi que las podes instalar"
- **L2**: ruta inline para todas las tareas: son cambios de configuración acotados, sin unidades paralelas. Risk: item 5 (CI y dependencias) → verificador independiente al cierre.
- **L3**: TDD no aplica a esta fase: es configuración y CI, sin regla de negocio con RED ejecutable. Verificación por ejecución local de cada comando de cobertura.
- **L4**: PCOV está instalado en la máquina local pero `pcov.ini` no tiene la línea `extension=pcov.so`, así que la CLI no lo carga. Corregirlo requiere sudo; las corridas locales usan `php -d extension=pcov`.
- **L5**: suite PHP completa con cobertura: 1.084 tests en verde, 96,05% de líneas (7 min). Vitest 335 en verde, 84,28%. pytest 49 en verde, 88%.
- **L6**: el reporte de texto de PHPUnit salía con códigos ANSI (colores) y ensuciaba el resumen del CI; se agregó `--colors=never` al script.
- **L7**: verificador independiente (item 5): S1–S5 PASS, sin bloqueos. Revisión nativa: riesgo alto (`shell_source` en ci.yml + escalada item 5), `review_due: true`; lentes risk + resilience; consentimiento pendiente del usuario.
- **L8**: el usuario aprobó la revisión nativa (lineage `review-707838796967b537`, lentes risk + resilience). Las dos capturas fallaron en preflight sin mutar nada: primero `claude` no estaba en el PATH; con el binario de la app de escritorio, "Not logged in". La revisión queda abierta (estado `reviewing`), sin veredicto, a la espera de que el usuario tenga la CLI `claude` en el PATH con sesión iniciada.
- **L9**: el usuario instaló la CLI `claude`, inició sesión y corrigió `pcov.ini` (PCOV ya carga en la CLI local). Revisión nativa retomada sobre el mismo lineage: lentes risk y resilience sin hallazgos, estado `approved`, reconocida (`gentle-ai.review-acknowledged/v1`). Fase 0 cerrada.
