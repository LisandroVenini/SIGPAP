# Pruebas — Fase 1 (unitarias)

Objetivo: implementar la Fase 1 de `docs/4-implementacion/plan-de-pruebas.md` (§5.1 y §9). Rama `test/fase-1-unitarias`, apilada sobre `test/fase-0-cobertura` (PR #116). Entrega: `ask-on-risk`. Runners: `vendor/bin/phpunit tests/Unit` (sin BD), `php artisan test` (integración, en serie), `npm run test:js`, `pytest` en `ml-engine/`.

## Specs

- **S1** — Plan §9, Fase 1, cita: "Tests unitarios de los objetivos de §5.1, extrayendo cálculos a clases puras donde haga falta. Completar frontend y motor ML según el reporte de cobertura. Código nuevo con TDD (§4.2)."
- **S2** — Criterio de finalización, cita: "Cobertura de lógica de negocio ≥ 70% por módulo."
- **S3** — Regla de aislamiento (§5.1), cita: "El proyecto no tiene capa Repository (regla de arquitectura), por lo que **no se mockea Eloquent**. Si un cálculo está dentro de un Service que también persiste, el cálculo se **extrae a una clase pura** dentro del mismo módulo, y esa clase recibe la prueba unitaria. El Service sigue cubierto por su prueba de integración."
- **S4** — Ubicación (§5.1): `tests/Unit/Modules/<Modulo>/` y `tests/Unit/Shared/`, con `PHPUnit\Framework\TestCase`, sin `RefreshDatabase`. Estructura AAA.
- **S5** — Técnicas (§5.1): particiones de equivalencia, valores límite, tablas de decisión / transición de estados, cobertura de decisiones.
- **S6** — TDD (§4.2): todo código nuevo con lógica sigue RED → GREEN → REFACTOR; el test se commitea antes que el código con sufijo `[RED]`. Los tests sobre código existente son *test-after* y así se informan.
- **S7** — Las extracciones preservan el comportamiento: los tests de integración existentes del módulo siguen en verde.
- **Hallazgo H1** — `EstadoOrdenProduccion` no contiene reglas de transición (solo `values()`, `activos()`, `enProduccion()`); el plan §5.1 lo describía como "transiciones de estado". Se prueba lo que existe y se corrige el plan.

## Tasks

| ID | Specs | Ruta | Estado | Evidencia |
|---|---|---|---|---|
| T1 | S1, S5 | inline | hecho | `c82df96`; pytest 68 en verde, motor 88% → 99% |
| T2 | S1–S7 | delegado (W-Prod) | hecho | RED `472ba00` / GREEN `fc75337`; 19 unitarias |
| T3 | S1–S7 | delegado (W-Pred) | hecho | RED `011e109` / GREEN `c6674e3`; 23 unitarias |
| T4 | S1–S7 | delegado (W-Comp) | hecho | RED `3280f2f` / GREEN `fb14249`; 40 unitarias |
| T5 | S1, S4–S7 | inline | hecho | RED `3b55943` / GREEN `5ad4f99`; 22 unitarias |
| T6 | S1, S5 | inline | hecho | `c26e7c8`; 33 unitarias test-after |
| T7 | S2, S7 | inline | hecho | PHPUnit 1.221 en verde (96,20%), Vitest 341 (84,50%, front `6662326`), pytest 68 (99%) |

- T1: motor ML — CLI en proceso y validaciones con valores límite (test-after).
- T2: Producción — `DesgasteDeMaquinaria` (acumular, alcanzaUmbral, umbralValido) extraída de `GestionPartesDiariosService`, `GestionMantenimientosService`, `VigilanteDeAlertasService`, `GestionPlanesDeMantenimientoService` (TDD).
- T3: Predictivo — `ReglasDeUrgencia` (urgencia de reordenamiento y de pedido, filtro por tolerancia) extraída de los generadores de recomendaciones (TDD).
- T4: Compras — `CalculadoraDePuntajeDeProveedor` (ranking) y `PuntuadorMulticriterio` (informe multicriterio) (TDD).
- T5: Producción — `ParserDeCalendario` extraído de `CalendarioLaboral` (TDD).
- T6: unitarias test-after de clases puras existentes: enums de Producción, Predictivo y Alertas; `FirmaDeCola`, `FirmaDeInsumo`; atajo de enteros de `CantidadSegunUnidad`.
- T7: suites completas, cobertura, plan actualizado.

## Log

- **L1** (2026-12-01): "sigamos" (tras cerrar la Fase 0; el plan completo ya estaba aprobado: "ya lei el plan y esta todo aprobado").
- **L2**: mapa del explorador: ninguna clase de PHP tiene tests unitarios; seams de extracción en Producción (desgaste), Predictivo (urgencias), Compras (puntajes) y Producción (parser del calendario).
- **L3**: rutas. T2–T4 son unidades independientes con superficies disjuntas y varios minutos de trabajo cada una → escritores en paralelo (Writer trigger a). Los escritores solo corren tests unitarios: los de integración comparten la base `sigpap_test` y corren en serie al final (T7). T1, T5 y T6 inline.
- **L4**: T1 hecho: `ml-engine/tests/test_main.py` (4) y `tests/test_limites.py` (14 casos). pytest 68 en verde; cobertura del motor 88% → 99%.
- **L5**: T2–T4 (escritores en paralelo) y T5 (inline) observaron RED (`Class "…" not found`) antes de crear cada clase. Los tres escritores respetaron sus superficies; Pint ajustó estilo en 7 archivos.
- **L6**: suite PHP completa con cobertura tras las extracciones: 1.221 tests en verde (1.084 de integración + 137 unitarios), líneas 96,20% → S7 se cumple.
- **L7**: incidente: tras el primer intento de commit, el índice de git quedó con todos los cambios en stage apuntando a blobs inexistentes (`invalid object … CalculadoraDePuntajeDeProveedor.php`). El historial estaba íntegro (0 objetos faltantes desde las refs). Recuperación: copia del índice dañado y `git read-tree HEAD`; los commits siguientes se verificaron con `git fsck` uno por uno y quedaron sanos. Causa no confirmada; coincide con la primera revisión de gga (proveedor opencode) de ese commit.
- **L8**: H1 confirmado y corregido en el plan §5.1 (EstadoOrdenProduccion sin transiciones). Registro de evidencia TDD completado en `pruebas/registro-de-ejecucion.md`.
