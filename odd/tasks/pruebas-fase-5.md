# Pruebas — Fase 5 (documentación)

Objetivo: implementar la Fase 5 de `docs/4-implementacion/plan-de-pruebas.md` (§8 y §9). Rama `test/fases-3-5-aceptacion-e2e-docs`. Entrega: `ask-on-risk`.

## Specs

- **S1** — cita: "Completá el registro de ejecución, el informe de pruebas y la matriz de trazabilidad: CU → caso → test automatizado → último resultado. La matriz tiene que cubrir los 91 CU."
- **S2** — Plan §9, Fase 5, cita: "Completar el registro de ejecución, el informe de pruebas y la matriz de trazabilidad (§8). Los totales se arman a partir de los reportes JUnit XML y de cobertura, no a mano."
- **S3** — cita: "No inventes resultados ni marques como aceptado algo que no corriste."

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1–S3 | inline (script) | hecho | `registro-de-ejecucion.md`: 185 casos con estado calculado desde JUnit y corridas con código de salida |
| T2 | S1–S3 | inline (script) | hecho | `informe-de-pruebas.md`: resumen, cobertura, aceptación por módulo, 20 defectos, matriz de los 91 CU (185 filas) y desvíos |
| T3 | S1 | inline | hecho | plan §3.4, §6, §6.1 y §9 actualizados |

## Log

- **L1** (2026-12-02): objetivo del usuario: fases 3, 4 y 5 sin preguntas intermedias.
- **L2**: los documentos se generan con un script que lee:
  - los reportes JUnit (`coverage/junit/php.xml`, `js.xml`, `ml.xml`, `e2e-sigpap_e2e.xml`);
  - el mapeo caso → test de la Fase 3;
  - el vínculo caso → flujo E2E de la Fase 4.

  El estado de un caso nunca se escribe a mano: sale del resultado de sus tests en la corrida registrada.

- **L3**: los 91 CU quedan cubiertos en la matriz: 185 filas, todos los tests vinculados encontrados en los reportes y 0 sin resultado. DEF-20 (fecha UTC en Mantenimiento) sale de leer el código y no se reprodujo: figura como "Potencial, no reproducido" y no cambia el estado de ningún caso.

## Preguntas pendientes

- **P1**: igual que en la Fase 3 (P2), el generador está fuera del repositorio. ¿Se versiona?
