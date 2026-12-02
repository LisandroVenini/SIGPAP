# Pruebas — Fase 2 (integración)

Objetivo: implementar la Fase 2 de `docs/4-implementacion/plan-de-pruebas.md` (§5.2 y §9). Rama `test/fase-2-integracion` desde `main` (`976e166`). Entrega: `ask-on-risk`. Runner: `vendor/bin/phpunit` contra PostgreSQL; los escritores en paralelo usan bases aisladas con `LARAVEL_PARALLEL_TESTING=1 TEST_TOKEN=<token>`.

## Specs

- **S1** — Plan §9, Fase 2, cita: "Matriz de contratos de §5.2 cruzada con los tests existentes. Tests para las operaciones sin cobertura. Contrato con `ml-engine` verificado para las cuatro operaciones."
- **S2** — Criterio de finalización, cita: "Cada operación de contrato tiene al menos un test de integración."
- **S3** — Plan §5.2, cita: "Cada operación que cruza una frontera tiene al menos un test que verifica su efecto observable en el módulo proveedor".
- **S4** — Plan §5.2, cita: "**Contrato Laravel ↔ `ml-engine`.** Se verifica contra el proceso Python real (`ProcesoMLEngine`, stdin/stdout JSON) para cada operación del motor: `entrenar`, `predecir_trr`, `evaluar_riesgo` y `resolver_disponibilidad`. El `FakeMLEngine` se usa solo en los tests que no prueban ese contrato."
- **S5** — Plan §5.2: PostgreSQL dedicada con `RefreshDatabase`; no SQLite. Estructura AAA (AGENTS.md).
- **S6** — Los tests de integración nuevos cubren comportamiento existente (*test-after*). Si un test revela un defecto, se informa; no se corrige código de la aplicación sin decisión.

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1, S4 | delegado (W-ML, token w1) | hecho | `ContratoMLEngineRealTest` (14) + `GestionDisponibilidadMotorFallaTest` (3); w1: 17 en verde |
| T2 | S1–S3 | delegado (W-Ing, token w2) | hecho | `ConsultaProveedoresServiceTest` (5) + `RecepcionDeCompraActualizaInventarioTest` (3); w2: 8 en verde |
| T3 | S1–S3 | delegado (W-Res, token w3) | hecho | `ReservaDeInsumosEnOrdenTest` (4) + `ParteDiarioConsumeInsumosTest` (5); w3: 9 en verde |
| T4 | S1–S3 | delegado (W-Usr, token w4) | hecho | `ParametroGlobalAfectaConsumidoresTest` (3) + `AutorizacionEntreModulosTest` (10 casos); w4: 13 en verde |
| T5 | S4 | inline | hecho | ci.yml: setup-python + `ml-engine/.venv` antes de PHPUnit |
| T6 | S1, S2 | inline | hecho | matriz en plan §5.2; PHPUnit 1.268/1.268, exit 0, 96,25% |

- T1: contrato real con `ml-engine` para las 4 operaciones + error de `resolverDisponibilidad` en Compras.
- T2: `datosDeProveedores` (lado proveedor) + `registrarIngreso` (recepción de OC → stock, estado de OC, auditoría, rollback).
- T3: `reservar`/`liberarReserva` (Vigente → Liberada, stock intacto, rollback) + `consumir` con falla desde el parte diario.
- T4: `parametro`/`actualizar` observado por consumidores + `autorizar` denegado en varios módulos.
- T5: CI — Python y el virtualenv del motor en el job `quality`, para que los tests con el motor real no se salteen.
- T6: matriz contrato → test en el plan §5.2, suites completas, documentación.

## Log

- **L1** (2026-12-01): "okey, mergea todo y luego comenza con la fase 2". PR #116 mergeado (`12faf8b`), PR #117 retargeteado a `main` y mergeado (`976e166`).
- **L2**: mapa del explorador. 15 de 19 operaciones tienen cobertura directa y cruzada. Hallazgos: `ProcesoMLEngineTest` usa un stub, no el motor real; los 3 tests Demo con motor real se saltean en CI (no hay `.venv`); `resolver_disponibilidad` nunca corre contra el motor real. Desajustes doc ↔ código: `datosDeCompras`, `predicciones` y `evaluarRiesgoProveedor` no existen en el código; `definirParametro` se llama `ParametroGlobalService::actualizar`; `registrarIngreso` lo inicia Inventario (que llama a Compras), al revés de la matriz.
- **L3**: rutas. T1–T4 son cuatro unidades independientes con superficies disjuntas y varios minutos cada una → escritores en paralelo, cada uno con su base aislada (`TEST_TOKEN`). T5 y T6 inline. Los desajustes de L2 sobre contratos no implementados quedan como decisión del usuario.
- **L4**: los cuatro escritores respetaron sus superficies; ninguno modificó código de la aplicación. Pint ajustó imports en un archivo. El escritor de T1 escribió por error dos modelos (`trr_7`, `trr_9`) en `ml-engine/models` antes de aislar `PREDICTIVO_MODEL_DIR` y los borró; el directorio quedó con sus seis archivos originales.
- **L5**: hallazgos (sin corregir, S6): (a) si el motor falla cuando un proveedor responde en el portal de disponibilidad, la respuesta se revierte entera y el proveedor recibe un 500 sin alerta para Compras (`Compras/Controllers/PortalDisponibilidadController.php:33-45`, `GestionDisponibilidadService.php:77-98`); (b) una falla del motor rompe todo el listado de disponibilidad de Compras (`GestionDisponibilidadService.php:~441`); (c) la autorización se aplica en Form Requests y Policies, no dentro de los Services de escritura (`GestionProveedoresService::crear` y similares): seguro mientras toda escritura entre por un Controller protegido.
- **L6**: matriz contrato → test agregada al plan §5.2. Quedan sin test tres operaciones que el documento de contratos lista pero el código no implementa: `datosDeCompras`, `predicciones`, `evaluarRiesgoProveedor` → decisión del usuario (implementarlas o corregir el documento de contratos).
- **L7**: primera corrida completa: 1 falla intermitente en un test preexistente, `HistorialProduccionSeederTest::test_running_it_twice_does_not_duplicate_the_history` (48 órdenes en lugar de 24). Se reprodujo 3 veces entre las 23:05 y las 23:22 (hora local) con los tests nuevos de autorización, motor y parámetros corriendo antes, y no se reprodujo después (3 corridas en verde, también la suite completa a las 23:37). Ningún par de esos archivos lo dispara; el seeder decide la idempotencia por `articulo_id` + `cantidad_requerida`, sin depender de la hora. Causa no determinada → seguimiento aparte.
- **L8**: la segunda corrida completa dio 1.268/1.268, pero `composer test:coverage` salió con código 1: `AutorizacionEntreModulosTest` tenía un proveedor de datos con 6 argumentos para métodos que aceptaban 5 y 3, y PHPUnit 12 lo trata como aviso que falla el proceso. El formato de salida para agentes (`AI_AGENT`) mostraba `"result":"passed"` y ocultaba el aviso; los escritores no lo vieron. Corregido aceptando los 6 argumentos y usándolos en aserciones; 47/47 con código de salida 0. Lección: verificar el código de salida, no solo el resultado.
- **L9**: verificador independiente: S1–S6 PASS, sin bloqueos. Revisión nativa (lentes risk + reliability, lineage `review-3a5873b912f523ff`): aprobada y reconocida; risk sin hallazgos, reliability con 3 no bloqueantes. R3-002 (restaurar `$_SERVER`/`$_ENV` de `PREDICTIVO_MODEL_DIR` en tearDown) y R3-003 (afirmar el redirect en la escritura autorizada) corregidos. R3-001 (fechas fijas en disponibilidad) no aplica: `GestionDisponibilidadService` no valida fechas contra hoy y el motor compara la fecha prometida con la requerida, ambas fijas en el test; el test hermano existente usa el mismo patrón.
