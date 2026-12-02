# Casos de prueba — Análisis Predictivo

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Media · **CU:** 5 · **Casos:** 5 (5 de secuencia normal, 0 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-PRED-01-N](#cp-pred-01-n) | `CU-PRED-01` | Normal | parcial |
| [CP-PRED-02-N](#cp-pred-02-n) | `CU-PRED-02` | Normal | completa |
| [CP-PRED-03-N](#cp-pred-03-n) | `CU-PRED-03` | Normal | parcial |
| [CP-PRED-04-N](#cp-pred-04-n) | `CU-PRED-04` | Normal | completa |
| [CP-PRED-05-N](#cp-pred-05-n) | `CU-PRED-05` | Normal | completa |

## Casos de aceptación y E2E

### CU-PRED-01 — Ejecutar Reentrenamiento del Modelo

#### CP-PRED-01-N — Secuencia normal de CU-PRED-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PRED-01` Ejecutar Reentrenamiento del Modelo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | Ha transcurrido el tiempo configurado para el ciclo de reentrenamiento y existen nuevos datos consolidados (Partes Diarios y Órdenes Cerradas) en la base de datos. |
| **Pasos (Cuando)** | 1. El Reloj del Sistema alcanza el intervalo programado (ej. Domingo a las 02:00 AM) y solicita el inicio del reentrenamiento.<br>2. El sistema principal (Laravel) compila el lote de datos históricos recientes y lo envía al Componente Predictivo mediante invocación de proceso.<br>3. El Componente Predictivo recibe el set de datos y ejecuta la rutina de entrenamiento del algoritmo.<br>4. El componente predictivo ajusta sus modelos internos y devuelve al sistema principal un estado de "Entrenamiento Exitoso" junto con las nuevas métricas.<br>5. El sistema principal actualiza la fecha de último entrenamiento y registra el evento en el log de auditoría del sistema. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El modelo de Machine Learning queda actualizado, mejorando sus futuras predicciones. |
| **Automatización** | `tests/Feature/Modules/Predictivo/ReentrenarModeloServiceTest.php::test_it_trains_each_stage_and_records_the_audit_event`<br>`tests/Feature/Modules/Predictivo/ReentrenarModeloJobTest.php::test_a_successful_run_records_no_failure_alert`<br>`tests/Feature/Modules/Predictivo/ReentrenarModeloJobTest.php::test_the_command_enqueues_the_job` |
| **Cobertura automatizada** | parcial — Cubre comando/job (programado domingo 02:00 en routes/console.php:10), envio de muestras al motor, entrenamiento por etapa y evento de auditoria 'Reentrenamiento del Modelo'. No existe un campo 'fecha de ultimo entrenamiento' persistido (ReentrenarModeloService.php solo registra el evento de auditoria, linea ~81); ml-engine/tests/test_entrenamiento.py::test_training_persists_the_model_and_returns_its_metrics cubre el lado Python. |

### CU-PRED-02 — Recalcular Tiempo de Producción

#### CP-PRED-02-N — Secuencia normal de CU-PRED-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PRED-02` Recalcular Tiempo de Producción |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El Supervisor de Producción cerró exitosamente un Parte Diario (CU-PROD-13), lo que dispara automáticamente este proceso. |
| **Pasos (Cuando)** | 1. El sistema principal envía los datos del avance de la Orden de Producción al Componente Predictivo.<br>2. El componente predictivo procesa la información y calcula la Tasa de Rendimiento Real (TRR) comparándola con los estándares esperados.<br>3. El componente predictivo proyecta la nueva fecha estimada de finalización para la Orden de Producción basándose en la TRR.<br>4. El componente predictivo devuelve los resultados de la proyección al sistema principal.<br>5. El sistema principal actualiza las métricas en la base de datos.<br>6. Si la fecha proyectada supera la fecha límite de la orden, el sistema principal genera una "Alerta de Cuello de Botella" en el tablero gerencial. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El cronograma general del sistema (Gantt gerencial) se actualiza reflejando la realidad productiva calculada. |
| **Automatización** | `tests/Feature/Modules/Predictivo/PrediccionDeTiemposServiceTest.php::test_it_persists_the_rate_and_projects_the_finish_date`<br>`tests/Feature/Modules/Produccion/RecalcularTiempoProduccionJobTest.php::test_it_emits_the_bottleneck_alert_when_the_projection_exceeds_the_deadline`<br>`tests/Feature/Modules/Predictivo/PrediccionDeTiemposServiceTest.php::test_it_flags_the_deadline_when_the_projection_exceeds_it`<br>`tests/e2e/e2e-06-cierre-parte-trr.spec.ts › un parte flojo recalcula la proyección y el Gantt muestra el conflicto de entrega` |
| **Cobertura automatizada** | completa — Envio de datos al motor, TRR y fecha proyectada persistidas, y alerta 'cuello_de_botella_predictivo' cuando se excede el plazo. Calculo TRR en Python: ml-engine/tests/test_trr.py. El disparo desde el cierre del Parte Diario no se verifico en estos tests (el job se ejecuta directamente). |

### CU-PRED-03 — Evaluar Riesgo de Suministro

#### CP-PRED-03-N — Secuencia normal de CU-PRED-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PRED-03` Evaluar Riesgo de Suministro |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | Existen Órdenes de Producción activas consumiendo insumos y existen parámetros de tiempos de entrega en los perfiles de los proveedores. |
| **Pasos (Cuando)** | 1. El Reloj del Sistema activa la evaluación periódica de inventario.<br>2. El Monolito envía al componente predictivo el "Stock Físico", las "Reservas Lógicas" y el Cronograma de Fabricación.<br>3. El componente predictivo calcula la "velocidad de consumo” proyectada y lo cruza matemáticamente con los promedios de entrega reales de los proveedores.<br>4. El componente predictivo identifica aquellos insumos cuya fecha de quiebre de stock es anterior o peligrosa respecto al tiempo logístico de reposición, y los devuelve en una lista de criticidad.<br>5. El Monolito toma la lista y genera automáticamente "Borradores de Solicitudes de Cotización" para esos insumos<br>6. El sistema activa una alerta visual en el módulo de Compras. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Se generaron las solicitudes de cotización es estado borrador para que el Encargado de Compras se encargue de su revisión/aprobación antes de que se produzcan quiebras de stock. |
| **Automatización** | `tests/Feature/Modules/Inventario/EvaluarRiesgoDeSuministroServiceTest.php::test_it_emits_the_stock_break_alert_and_creates_a_draft`<br>`tests/Feature/Modules/Predictivo/EvaluarRiesgoSuministroServiceTest.php::test_it_builds_the_engine_payload_from_the_owner_modules`<br>`tests/Feature/Modules/Inventario/EvaluarRiesgoSuministroCommandTest.php::test_the_command_enqueues_the_evaluation_job` |
| **Cobertura automatizada** | parcial — Cubre comando periodico (riesgo:evaluar 05:00), payload al motor (stock, consumo, lead time), alerta 'quiebre_de_stock' y Solicitud en estado Borrador con cantidad sugerida. La alerta se persiste (visible en Alertas/Tablero Predictivo), pero no hay test que verifique una alerta visual especifica dentro del modulo Compras. Calculo en Python: ml-engine/tests/test_riesgo.py. |

### CU-PRED-04 — Simular escenario de producción

#### CP-PRED-04-N — Secuencia normal de CU-PRED-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PRED-04` Simular escenario de producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El Gerente ha iniciado sesión en el sistema y existen Órdenes de Producción en curso. |
| **Pasos (Cuando)** | 1. El Gerente ingresa a la herramienta de Simulación Predictiva y selecciona "Nuevo Escenario".<br>2. El sistema solicita los parámetros del pedido.<br>3. El Gerente ingresa el artículo, la cantidad requerida y la fecha límite solicitada por el cliente, y presiona "Ejecutar Simulación".<br>4. El sistema principal compila el cronograma actual y lo envía junto con los parámetros del gerente al Componente Predictivo.<br>5. El componente predictivo procesa la simulación insertando el pedido como prioridad 1, desplazando la carga operativa y recalculando el efecto dominó sobre todas las demás órdenes, devolviendo el resultado.<br>6. El componente predictivo devuelve el resultado, listando qué órdenes preexistentes se retrasarían y cuántos días de demora sufrirían.<br>7. El sistema principal muestra un Dashboard interactivo con los resultados para que el gerente pueda tomar una decisión |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El gerente obtiene un informe estadístico  sin haber alterado ningún dato dentro del cronograma de producción |
| **Automatización** | `tests/Feature/Modules/Predictivo/SimuladorControllerTest.php::test_it_simulates_and_persists_the_scenario`<br>`tests/Feature/Modules/Predictivo/SimularEscenarioServiceTest.php::test_it_does_not_modify_the_real_schedule`<br>`resources/js/Pages/Predictivo/Simulador/Index.test.ts › Simulador Predictivo › shows a viable scenario with the delayed orders` |
| **Cobertura automatizada** | completa — POST del simulador con articulo, cantidad y fecha limite devuelve resultado con retrasos e impacto; el cronograma real no se altera (test del service); la UI muestra ordenes demoradas y dias. |

### CU-PRED-05 — Consultar Tablero Predictivo

#### CP-PRED-05-N — Secuencia normal de CU-PRED-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PRED-05` Consultar Tablero Predictivo |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Gerente. Existen datos analíticos procesados por el componente predictivo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al "Tablero Predictivo"<br>2. El sistema recopila la información transaccional y los cálculos más recientes del motor predictivo.<br>3. El sistema renderiza la interfaz gráfica, mostrando indicadores clave (ej. volumen producido, stock crítico) y el diagrama de Gantt con fechas reales vs. proyectadas.<br>4. El usuario selecciona un filtro específico (ej. "Ver solo alertas críticas de esta semana").<br>5. El sistema actualiza los gráficos en tiempo real reflejando el filtro aplicado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El Gerente obtiene visibilidad instantánea del estado real y proyectado de la fábrica para la toma de decisiones. |
| **Automatización** | `tests/Feature/Modules/Predictivo/TableroPredictivoControllerTest.php::test_a_gerente_sees_the_board`<br>`tests/Feature/Modules/Predictivo/TableroPredictivoControllerTest.php::test_the_risk_filter_keeps_only_conflicting_orders`<br>`resources/js/Pages/Predictivo/Tablero/Index.test.ts › Tablero Predictivo › renders the KPIs and the shared gantt`<br>`tests/e2e/e2e-07-dashboard-gerencial.spec.ts › el tablero muestra los KPIs de producción consistentes con los datos`<br>`tests/e2e/e2e-07-dashboard-gerencial.spec.ts › el tablero predictivo muestra KPIs, el Gantt con la orden y la alerta`<br>`tests/e2e/e2e-07-dashboard-gerencial.spec.ts › la lista de alertas incluye la alerta activa de cuello de botella` |
| **Cobertura automatizada** | completa — Gerente accede al tablero con KPIs, cronograma (Gantt) y alertas; el filtro 'solo_riesgo' actualiza filas/KPIs en backend; la UI envia el filtro al servidor (test 'sends the filters to the server'). Alertas criticas semanales como filtro exacto no existe: el filtro es solo_riesgo/estado. |
