# Pruebas — Fase 3 (aceptación)

Objetivo: implementar la Fase 3 de `docs/4-implementacion/plan-de-pruebas.md` (§5.3, §8 y §9), sin Beta. Rama `test/fases-3-5-aceptacion-e2e-docs` desde `main` (`453e642`). Entrega: `ask-on-risk`. Runners: PHPUnit, Vitest, pytest y Playwright (código de salida verificado).

## Specs

- **S1** — cita: "Especificá los casos de aceptación de los 91 CU de docs/1-requisitos/casos-de-uso/, usando docs/4-implementacion/pruebas/casos/_plantilla.md. Cada CU tiene al menos un caso de su secuencia normal. Los CU de prioridad Alta tienen además un caso negativo por cada excepción."
- **S2** — cita: "Ejecutá Alfa en el entorno de pruebas. Lo que pueda automatizarse se corre con E2E (fase 4) o con tests; lo que no, queda registrado como pendiente. No inventes resultados ni marques como aceptado algo que no corriste."
- **S3** — cita: "Actualizá docs/4-implementacion/pruebas/registro-de-ejecucion.md y el informe de pruebas."
- **S4** — cita: "Beta queda FUERA de este objetivo, porque depende del cliente. Dejá preparado el protocolo y los casos para Beta, y marcala como pendiente con el acta sin firmar."
- **S5** — cita: "Si al empezar ves que algo de la fase 2 sigue abierto, anotalo como pendiente y seguí con la fase 3."

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1 | inline (script) | hecho | 185 casos en `docs/4-implementacion/pruebas/casos/*.md` (91 de secuencia normal y 94 negativos), generados desde los CU |
| T2 | S2 | delegado (4 exploradores, solo lectura) | hecho | mapeo caso → tests: 118 completa, 40 parcial, 27 ninguna |
| T3 | S4 | inline | hecho | `docs/4-implementacion/pruebas/protocolo-beta.md`, acta sin firmar |
| T4 | S2, S3 | inline | hecho | PHPUnit 1.278, Vitest 342, pytest 68 (`2d43e59`) y Playwright 22 (`8c54372`), todos con exit 0. Casos: 116 Pasa, 24 Pasa parcial, 1 Falla, 23 No conforme, 21 Pendiente manual |
| T5 | S3 | inline (Fase 5) | hecho | `registro-de-ejecucion.md` e `informe-de-pruebas.md` generados desde JUnit (Fase 5) |

## Log

- **L1** (2026-12-02): objetivo del usuario: fases 3, 4 y 5 sin preguntas intermedias; las dudas van a "Preguntas pendientes".
- **L2**: los 91 CU se parsearon desde `docs/1-requisitos/casos-de-uso/*.md`: 524 pasos de secuencia normal y 113 excepciones. Prioridad por módulo según el plan §1: Alta para Producción (`CU-PROD`), Inventario, Compras y Usuarios; Media para Mantenimiento, Predictivo y Reportes; Baja para Auditoría. Los casos negativos salen de las excepciones de los CU de prioridad Alta: 47 en Producción, 26 en Compras, 13 en Inventario y 8 en Usuarios.
- **L3**: los casos se generan con un script, no a mano: Dado = Precondición, Cuando = Secuencia normal (en las excepciones, hasta el paso de la excepción), Entonces = Postcondición o el texto de la excepción. Los IDs son `CP-<MOD>-<NN>-N` para la secuencia normal y `CP-<MOD>-<NN>-E<k>` para la excepción k.
- **L4**: mapeo a tests existentes con 4 exploradores en paralelo, que leyeron cada test antes de citarlo. Cobertura: 118 completa, 40 parcial y 27 ninguna.
- **L5**: comportamientos de los CU que la aplicación **no implementa** o implementa distinto (los informaron los exploradores con su ubicación en el código). Son hallazgos de aceptación:
  - Compras:
    - No hay OC manual sin licitación ni regla de cota de compra directa (CU-COM-11).
    - Anular una solicitud no invalida los enlaces del portal (CU-COM-07).
    - Anular una OC no avisa al proveedor (CU-COM-12).
    - El rechazo de una OC no dispara una alerta urgente (CU-COM-17-E1).
    - El ranking no tiene detalle por proveedor ni puntaje de riesgo (CU-COM-18).
    - No existe la acción "Descartar" borrador (CU-COM-06-E2).
    - No hay notificación interna cuando el proveedor envía su cotización (CU-COM-16).
    - "Sin stock" sugiere el siguiente proveedor pero no dispara la consulta (CU-COM-20-E1).
    - La búsqueda de proveedores no distingue "sin resultados" (CU-COM-05-E1).
  - Producción:
    - Un parte que supera la cantidad se rechaza; no hay doble confirmación (CU-PROD-13-E1).
    - Los recursos se asignan por orden, no por etapa (CU-PROD-11).
    - El listado de planificaciones no muestra columna de estado (CU-PROD-04) y la búsqueda no tiene rango de fechas (CU-PROD-05).
    - No existe el mensaje "No se encontraron … para los criterios especificados" (CU-PROD-05-E1, CU-PROD-20-E1 y CU-PROD-28-E1).
  - Inventario:
    - No hay pantalla propia de umbrales: los umbrales se editan en el formulario del artículo (CU-INV-08).
    - Una entrega corta es un error de validación, no una alerta no restrictiva (CU-INV-06-E1).
  - Mantenimiento: el listado de maquinarias no muestra el umbral crítico (CU-MANT-04).
  - Predictivo:
    - No se guarda la "fecha del último entrenamiento" (CU-PRED-01).
    - El tablero no tiene el filtro "alertas críticas de esta semana" (CU-PRED-05).
  El detalle de cada uno está en la nota del caso, en `casos/<modulo>.md`.

- **L6**: Alfa ejecutada. El estado de cada caso se calcula con un script desde los reportes JUnit; ningún caso se marca a mano. Un caso de un defecto observado figura como "No conforme" aunque sus tests pasen, porque esos tests verifican el comportamiento actual, no el que pide el CU. Resultado: 116 Pasa, 24 Pasa parcial, 1 Falla (`CP-USR-07-N`, DEF-19), 23 No conforme y 21 Pendiente manual. CU: 40 aceptados en Alfa, 21 rechazados y 30 pendientes. Beta pendiente.

## Pendientes heredados de la Fase 2 (S5)

- La Fase 2 la cierra el usuario. Quedan abiertos:
  - el hallazgo de que la autorización se aplica solo en Form Requests y Policies (`odd/tasks/pruebas-fase-2.md`, L5 c);
  - el control de "bombas de tiempo" en CI, que el usuario dejó para más adelante.
- El PR #115 (escenario Demo "Un día normal") sigue abierto (ver la Fase 4, P1).

## Preguntas pendientes

- **P1**: los comportamientos de L5 que no están implementados, ¿se registran como defectos a corregir antes de la entrega, o como desvíos aceptados de los CU? Por ahora, los casos afectados quedan **sin aceptar** en el registro.
- **P2**: el script que genera los casos y la matriz (parseo de CU, mapeo, resultados JUnit) quedó fuera del repositorio, en el scratchpad de la sesión, para no crear una carpeta base nueva sin aprobación (regla de Laravel Boost). ¿Se versiona, y dónde?
