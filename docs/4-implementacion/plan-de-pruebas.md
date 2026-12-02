# Plan de Pruebas — SIGPAP

> **Disciplina:** Implementación · Proceso Unificado
> **Fuente vinculante:** material de cátedra "Pruebas de Software" (Caballero, 2026), sección 06 "Pruebas en Proyecto Software II"
> **Stack:** Laravel (Inertia + Vue 3) + Python (`ml-engine`) + PostgreSQL
> **Estado:** propuesta para revisión, sin implementar todavía (2026-12-01)

## 1. Alcance

El plan cubre **cuatro tipos de prueba**: unitarias, de integración, de aceptación y end-to-end (E2E). Las pruebas de sistema, de rendimiento y de seguridad, junto con el análisis estático avanzado, quedan **fuera de alcance** de este plan.

Abarca **todos los módulos** del sistema:

| Módulo | Casos de uso | Prioridad |
| :--- | :---: | :--- |
| Producción (`CU-PROD`) | 34 | Alta |
| Mantenimiento (`CU-MANT`, subdominio de Producción) | 11 | Media |
| Inventario (`CU-INV`) | 12 | Alta |
| Compras (`CU-COM`) | 20 | Alta |
| Análisis Predictivo (`CU-PRED`) | 5 | Media |
| Reportes (`CU-REP`) | 1 | Media |
| Auditoría (`CU-AUD`) | 1 | Baja |
| Usuarios y Seguridad (`CU-USR`) | 7 | Alta |
| **Total** | **91** | — |

> El conteo surge de los identificadores distintos en `docs/1-requisitos/casos-de-uso/`. La versión anterior de este plan indicaba 81.

## 2. Qué exige la cátedra

La diapositiva 28 del material ("Pruebas en Proyecto Software II: lo que deben implementar") pide cinco elementos:

| # | Elemento | Qué dice el material | Dónde se cubre en este plan |
| :---: | :--- | :--- | :--- |
| 1 | Plan de pruebas | Documento que define alcance, tipos de pruebas, herramientas, criterios de entrada/salida, roles y cronograma. | Este documento. |
| 2 | Pruebas unitarias | Mínimo sobre los módulos críticos, con el framework adecuado al lenguaje. | §5.1 y Fase 1. |
| 3 | Pruebas de integración | Verificar la interacción entre módulos y la conexión correcta con la base de datos. | §5.2 y Fase 2. |
| 4 | Pruebas de aceptación | Casos basados en los requisitos del usuario real; documentar resultados con evidencia. | §5.3 y Fase 3. |
| 5 | Documentación | Incluir en el informe final: plan de pruebas, casos ejecutados, resultados y métricas de cobertura. | §8 y Fase 5. |

El material agrega, además, tres principios:

- La meta recomendada de cobertura es **70–80%**.
- Los tests automatizados funcionan como **"documentación viva"** del comportamiento esperado.
- **"Documentar es evidenciar"**: las pruebas documentadas demuestran madurez profesional y rigor metodológico.

Las pruebas E2E no son obligatorias, pero se incluyen como técnica para ejecutar de forma automática los casos de aceptación de los flujos críticos (§5.4).

## 3. Línea base (2026-12-01)

Situación medida antes de aplicar este plan:

| Capa | Herramienta | Archivos | Tests | Estado | Observación |
| :--- | :--- | :---: | :---: | :--- | :--- |
| Backend | PHPUnit 12 | 149 | ~1.090 | Muestra de 44/44 en verde | Casi todos usan `RefreshDatabase` contra PostgreSQL: son **integración**. La suite `Unit` está declarada en `phpunit.xml` y `tests/Unit/` existe, pero está **vacía** (solo `.gitkeep`). |
| Frontend | Vitest + Vue Test Utils | 50 | 335 | 335/335 en verde | Unitarias de `lib/` y `composables/`, más pruebas de componentes y páginas. |
| Motor ML | pytest | 6 | 49 | 49/49 en verde | Unitarias del motor. **No corren en CI.** |
| E2E | — | 0 | 0 | — | No existe. |
| Aceptación | — | — | — | — | No hay casos especificados ni evidencia. |
| Cobertura | — | — | — | — | No había driver de cobertura (PCOV/Xdebug) ni reporte. Se resolvió en la Fase 0 (§3.1). |

El CI (`.github/workflows/ci.yml`) ejecuta hoy Pint, PHPUnit, `vue-tsc`, ESLint, Vitest y el build.

### 3.1 Cobertura inicial medida en la Fase 0 (2026-12-01)

| Capa | Tests | Líneas | Otras métricas | Observación |
| :--- | :---: | :---: | :--- | :--- |
| Backend (PHPUnit, `app/`) | 1.084 en verde | **96,05%** (11.013/11.466) | Métodos 86,76% · Clases 70,17% | Cobertura alcanzada casi toda por tests de **integración**: mide qué código se ejecuta, no qué está aislado. |
| Frontend (Vitest, `resources/js/`) | 335 en verde | **84,28%** (2.671/3.169) | Sentencias 84,55% · Ramas 78,31% · Funciones 71,28% | — |
| Motor ML (pytest) | 49 en verde | **88%** (266/303) | — | `main.py` figura en 0% porque `test_cli` lo ejecuta como subproceso, fuera de la medición. |

Las tres capas ya superan el 70% de líneas. La Fase 1 no apunta a subir ese número, sino a que la lógica de negocio tenga pruebas **unitarias** propias (§5.1).

### 3.2 Después de la Fase 1 (2026-12-01)

| Capa | Unitarias nuevas | Total de tests | Líneas |
| :--- | :---: | :---: | :---: |
| Backend (PHPUnit) | 137 en `tests/Unit` (antes 0) | 1.221 en verde | 96,20% |
| Frontend (Vitest) | 6 | 341 en verde | 84,50% |
| Motor ML (pytest) | 19 | 68 en verde | 99% |

### 3.3 Después de la Fase 2 (2026-12-01)

47 tests de integración nuevos (6 archivos en `tests/Feature/Integracion/` y 2 en `tests/Feature/Modules/Compras/`). PHPUnit: **1.268 tests en verde**, código de salida 0, líneas 96,25%. La matriz contrato → test está en §5.2.

### 3.4 Después de las Fases 3, 4 y 5 (2026-12-02)

| Suite | Tests | Resultado | Código de salida |
| :--- | :---: | :--- | :---: |
| PHPUnit | 1.278 | en verde, líneas 96,26% | 0 |
| Vitest | 342 | en verde, líneas 84,51% | 0 |
| pytest | 68 | en verde, líneas 99% | 0 |
| Playwright (E2E-01 a E2E-08, commit `8c54372`) | 22 | en verde (incluye 5 de setup de sesión y la falla esperada de DEF-19) | 0 |

Aceptación (Alfa): 185 casos sobre los 91 CU.

| Pasa | Pasa parcial | Falla | No conforme (defecto del CU) | Pendiente manual |
| :---: | :---: | :---: | :---: | :---: |
| 116 | 24 | 1 | 23 | 21 |

CU: 40 aceptados en Alfa, 21 rechazados y 30 pendientes. La Beta está pendiente, con el acta sin firmar. El detalle está en `pruebas/informe-de-pruebas.md`.

## 4. Metodología de desarrollo: TDD

### 4.1 Situación actual

Hasta hoy **no puede afirmarse que el proyecto se haya desarrollado con TDD**. El historial muestra que los tests se escriben **junto con** el código (*test-alongside*):

- De 268 commits sin merges, 147 incluyen test y código en el mismo commit, 17 son solo de tests y 17 modifican código sin tests.
- Cuando test y código comparten commit, no puede demostrarse cuál se escribió primero.
- Solo 2 de los 22 registros de trabajo en `odd/tasks/` dejan constancia del ciclo RED→GREEN.

Los tests que se agreguen sobre código **ya existente** (Fase 1) son *test-after*, no TDD, y así se informan.

### 4.2 Regla desde la aprobación de este plan

Todo código **nuevo** con lógica de negocio sigue el ciclo TDD:

1. **RED:** se escribe el test, se ejecuta y se observa que falla por la razón esperada.
2. **GREEN:** se escribe el código mínimo que lo hace pasar.
3. **REFACTOR:** se mejora el diseño con los tests en verde.

**Evidencia:** el test se commitea antes que el código, en un commit con el sufijo `[RED]`, por ejemplo `test(produccion): rechaza la transición de Finalizada a En curso [RED]`. El commit siguiente contiene la implementación. Ambos se publican en el mismo push, así que el CI evalúa siempre la punta, que está en verde. El registro de ejecución (§8.3) anota el par de commits.

## 5. Tipos de prueba

### 5.1 Pruebas unitarias

**Qué son.** Prueban una clase o función **aislada**, sin base de datos, red ni framework. Se ejecutan en milisegundos, son repetibles y no dependen del orden de ejecución. Son la base de la pirámide de Cohn: muchas, rápidas y baratas.

**Estructura.** AAA (Arrange-Act-Assert), con los comentarios `// Arrange`, `// Act` y `// Assert` en cada test.

**Técnicas de diseño de casos:**

| Técnica | Cuándo se usa | Ejemplo en SIGPAP |
| :--- | :--- | :--- |
| Particiones de equivalencia | Entradas que se agrupan en clases con el mismo comportamiento | Unidades enteras y unidades fraccionables en `CantidadSegunUnidad` |
| Valores límite | Umbrales y rangos: mín, mín+1, máx−1, máx y fuera de rango | Stock mínimo/máximo, umbral de desgaste, borde de la jornada laboral |
| Tablas de decisión / transición de estados | Lógica con combinaciones de condiciones o máquinas de estado | Categoría de una entrega según sus incidencias (rotura > faltante > retraso > perfecta) |
| Cobertura de decisiones (caja blanca) | Cada rama verdadera y falsa al menos una vez | Ramas de los generadores de recomendaciones |

**Regla de aislamiento.** El proyecto no tiene capa Repository (regla de arquitectura), por lo que **no se mockea Eloquent**. Si un cálculo está dentro de un Service que también persiste, el cálculo se **extrae a una clase pura** dentro del mismo módulo, y esa clase recibe la prueba unitaria. El Service sigue cubierto por su prueba de integración.

**Ubicación y herramientas:**

| Capa | Ubicación | Herramienta | Comando |
| :--- | :--- | :--- | :--- |
| Backend | `tests/Unit/Modules/<Modulo>/` y `tests/Unit/Shared/` | PHPUnit (`PHPUnit\Framework\TestCase`, sin `RefreshDatabase`) | `php artisan test --testsuite=Unit` |
| Frontend | `resources/js/**/*.test.ts` (junto al archivo) | Vitest | `npm run test:js` |
| Motor ML | `ml-engine/tests/` | pytest | `cd ml-engine && pytest` |

**Objetivos de backend (implementados en la Fase 1):**

| Objetivo | Clase probada | Técnica | Test unitario | Modalidad |
| :--- | :--- | :--- | :--- | :--- |
| Conjuntos de estados de la orden (activos, en producción) | `Produccion/Enums/EstadoOrdenProduccion.php` | Particiones | `tests/Unit/Modules/Produccion/EstadoOrdenProduccionTest.php` | Test-after |
| Etiquetas, permisos, motivos y peso de las recomendaciones | `Predictivo/Enums/{Estado,Tipo,Urgencia}Recomendacion.php` | Particiones | `tests/Unit/Modules/Predictivo/RecomendacionEnumsTest.php` | Test-after |
| Severidad y módulo de alerta | `Shared/Alertas/Enums/SeveridadAlerta.php`, `ModuloDeAlerta.php` | Particiones | `tests/Unit/Shared/Alertas/AlertaEnumsTest.php` | Test-after |
| Firmas de la cola y del insumo | `Predictivo/Services/Recomendaciones/Firma*.php` | Particiones | `tests/Unit/Modules/Predictivo/FirmasDeRecomendacionTest.php` | Test-after |
| Atajo de enteros de la cantidad según unidad | `Inventario/Rules/CantidadSegunUnidad.php` | Particiones | `tests/Unit/Modules/Inventario/CantidadSegunUnidadTest.php` | Test-after |
| Acumulación de desgaste y umbral de maquinaria | `Produccion/Services/DesgasteDeMaquinaria.php` (extraída) | Valores límite | `tests/Unit/Modules/Produccion/DesgasteDeMaquinariaTest.php` | TDD |
| Interpretación del calendario laboral | `Produccion/Services/ParserDeCalendario.php` (extraída de `CalendarioLaboral`) | Particiones + valores límite | `tests/Unit/Modules/Produccion/ParserDeCalendarioTest.php` | TDD |
| Urgencia de recomendaciones y tolerancia de reordenamiento | `Predictivo/Services/Recomendaciones/ReglasDeUrgencia.php` (extraída de los generadores) | Valores límite + decisiones | `tests/Unit/Modules/Predictivo/ReglasDeUrgenciaTest.php` | TDD |
| Categoría de entrega y puntaje del ranking de proveedores | `Compras/Services/CalculadoraDePuntajeDeProveedor.php` (extraída de `GestionRankingService`) | Tabla de decisión + valores límite | `tests/Unit/Modules/Compras/CalculadoraDePuntajeDeProveedorTest.php` | TDD |
| Normalización, pesos y recomendación del informe multicriterio | `Compras/Services/PuntuadorMulticriterio.php` (extraída de `GestionInformeMulticriterioService`) | Valores límite + decisiones | `tests/Unit/Modules/Compras/PuntuadorMulticriterioTest.php` | TDD |

`EstadoOrdenProduccion` no contiene reglas de transición: las transiciones viven en los Services de Producción y siguen cubiertas por sus pruebas de integración. La parte de `CantidadSegunUnidad` que consulta la unidad de medida y la lectura de feriados de `CalendarioLaboral` leen la base, así que quedan en integración.

En frontend y en el motor ML, los objetivos faltantes se definieron con el **reporte de cobertura** de la Fase 0: componentes de formulario de Producción (`ErroresDeFormulario`, `PieDeFormulario`) y, en el motor, el despachador de la CLI (`main.py`) y las validaciones de entrada con valores límite (`ml-engine/tests/test_main.py`, `test_limites.py`). `resources/js/app.ts` (arranque de la aplicación) se excluye de la medición.

### 5.2 Pruebas de integración

**Qué son.** Verifican que **varios componentes funcionen juntos**: Services de distintos módulos, la persistencia real en PostgreSQL y el proceso Python del motor ML. Son más lentas que las unitarias y localizan errores de contrato, de esquema y de transacción.

**Estrategia: incremental Bottom-Up** (el material desaconseja Big-Bang). Se integra desde los módulos base hacia arriba:

```text
1. Usuarios/Seguridad  (RBAC + ParametroGlobal)
2. Inventario          (catálogo, stock, reservas)
3. Producción + Mantenimiento   (depende de Inventario)
4. Compras             (depende de Inventario)
5. Análisis Predictivo (consume datos de Producción, Inventario y Compras)
6. Reportes            (lee de todos)
7. Auditoría y Alertas (transversales, se verifican con cada módulo)
```

**Ubicación.** Los tests de integración existentes viven en `tests/Feature/` y **se mantienen ahí**: moverlos no cambia su comportamiento y genera ruido en el historial. La suite `Feature` de `phpunit.xml` se documenta como la suite de integración.

**Base de datos.** PostgreSQL dedicada `sigpap_test` (definida en `phpunit.xml`) con `RefreshDatabase`. No se usa SQLite: la integración debe verificar el motor real.

**Contratos entre módulos a cubrir** (fuente: `docs/3-diseno/contratos-entre-modulos.md`). Cada operación que cruza una frontera tiene al menos un test que verifica su efecto observable en el módulo proveedor:

| Proveedor | Operaciones del contrato |
| :--- | :--- |
| Inventario | `verificarDisponibilidad`, `reservar`, `liberarReserva`, `consumir`, `registrarIngreso`, `datosDeInventario` |
| Producción | `datosDeProduccion` |
| Compras | `datosDeProveedores` |
| Predictivo | `recalcularTiempoProduccion`, `evaluarRiesgoSuministro`, `resolverDisponibilidad`, `simularEscenario` |
| Auditoría | `registrarEvento` |
| Usuarios | `autorizar`, `parametro`, `definirParametro` |
| Alertas (shared kernel) | Emisión única vía el subsistema de alertas |

**Contrato Laravel ↔ `ml-engine`.** Se verifica contra el proceso Python real (`ProcesoMLEngine`, stdin/stdout JSON) para cada operación del motor: `entrenar`, `predecir_trr`, `evaluar_riesgo` y `resolver_disponibilidad`. El `FakeMLEngine` se usa solo en los tests que no prueban ese contrato.

**Matriz contrato → test (Fase 2, 2026-12-01).** `DIRECTO` prueba el método del proveedor; `CRUZADO` prueba el flujo del consumidor y verifica el efecto del lado del proveedor. Los archivos en **negrita** se agregaron en la Fase 2.

| Operación | Implementación real | Tests |
| :--- | :--- | :--- |
| `verificarDisponibilidad` | `Inventario\GestionReservasService::disponibles` | DIRECTO `GestionReservasServiceTest` · CRUZADO `GestionOrdenesDeProduccionServiceTest`, **`Integracion/ReservaDeInsumosEnOrdenTest`** |
| `reservar` | `GestionReservasService::reservar` | DIRECTO `GestionReservasServiceTest` · CRUZADO `GestionOrdenesDeProduccionServiceTest`, **`Integracion/ReservaDeInsumosEnOrdenTest`** (todo o nada, rollback del lote) |
| `liberarReserva` | `GestionReservasService::liberar` | DIRECTO `GestionReservasServiceTest` · CRUZADO `GestionCierreServiceTest`, **`Integracion/ReservaDeInsumosEnOrdenTest`** (Vigente → Liberada, stock físico intacto) |
| `consumir` | `GestionReservasService::consumir` | DIRECTO `GestionReservasServiceTest` · CRUZADO `GestionPartesDiariosServiceTest`, **`Integracion/ParteDiarioConsumeInsumosTest`** (fallas sin escrituras parciales) |
| `registrarIngreso` | `Inventario\GestionIngresosService::registrar` → `Compras\GestionRecepcionesService::registrarRecepcionPorNumero` | DIRECTO `GestionIngresosServiceTest` · CRUZADO **`Integracion/RecepcionDeCompraActualizaInventarioTest`** (stock, OC, desempeño, auditoría y rollback entre módulos) |
| `datosDeInventario` | `ConsultaInventarioService::datosDeInventario` | DIRECTO `ConsultaInventarioServiceTest` · CRUZADO `EvaluarRiesgoSuministroServiceTest` |
| `datosDeProduccion` | `ConsultaProduccionService::datosDeProduccion` | DIRECTO `ConsultaProduccionServiceTest` · CRUZADO `PrediccionDeTiemposServiceTest` |
| `datosDeProveedores` | `ConsultaProveedoresService::datosDeProveedores` | DIRECTO **`Compras/ConsultaProveedoresServiceTest`** · CRUZADO `EvaluarRiesgoSuministroServiceTest` |
| `recalcularTiempoProduccion` | `PrediccionDeTiemposService::recalcularTiempoProduccion` | DIRECTO `PrediccionDeTiemposServiceTest` · CRUZADO `RecalcularTiempoProduccionJobTest` |
| `evaluarRiesgoSuministro` | `Predictivo\EvaluarRiesgoSuministroService::evaluar` | DIRECTO `EvaluarRiesgoSuministroServiceTest` · CRUZADO `Inventario/EvaluarRiesgoDeSuministroServiceTest` |
| `resolverDisponibilidad` | `ResolverDisponibilidadService::resolver` | DIRECTO `ResolverDisponibilidadServiceTest` · CRUZADO `GestionDisponibilidadServiceTest`, **`Compras/GestionDisponibilidadMotorFallaTest`** (falla del motor) |
| `simularEscenario` | `SimularEscenarioService::simular` | DIRECTO `SimularEscenarioServiceTest` · CRUZADO `Demo/PedidoUrgenteEscenarioTest`, `VeredictoDePedidoUrgenteServiceTest` |
| `registrarEvento` | `AuditoriaService::registrarEvento` | DIRECTO `AuditoriaServiceTest` · CRUZADO en los tests de cada Service que audita |
| `autorizar` | `UsuariosService::autorizar` (aplicado en Form Requests y Policies) | DIRECTO `UsuariosServiceTest` · CRUZADO **`Integracion/AutorizacionEntreModulosTest`** (Compras, Inventario, Producción, Auditoría) |
| `parametro` | `ParametroGlobalService::parametro` | DIRECTO `ParametroGlobalServiceTest` · CRUZADO **`Integracion/ParametroGlobalAfectaConsumidoresTest`** |
| `definirParametro` | `ParametroGlobalService::actualizar` | DIRECTO `ParametroGlobalServiceTest` · CRUZADO **`Integracion/ParametroGlobalAfectaConsumidoresTest`** |
| Alertas (shared kernel) | `AlertaService` | DIRECTO `Shared/Alertas/*` · CRUZADO `RecalcularTiempoProduccionJobTest`, `EvaluarRiesgoDeSuministroServiceTest`, `GestionDisponibilidadServiceTest` |

**Motor real.** `Integracion/ContratoMLEngineRealTest` ejecuta `ml-engine/main.py` con el virtualenv del motor para las cuatro operaciones (respuesta válida y error de dominio de cada una), con un directorio de modelos temporal. En CI, el job `quality` crea `ml-engine/.venv`, así que estos tests y los escenarios Demo con motor real ya no se saltean. `ProcesoMLEngineTest` sigue probando el protocolo (falla, timeout, JSON inválido) contra un stub.

### 5.3 Pruebas de aceptación

**Qué son.** Validan que el sistema hace **lo que el usuario necesita**: responden "¿construimos el producto correcto?" (validación), mientras que las unitarias y de integración responden "¿lo construimos correctamente?" (verificación). Son de caja negra y se derivan de los requisitos, no del código.

**Aceptación es un nivel; E2E es una técnica.** Un caso de aceptación define *qué* se valida. Puede ejecutarse de forma automática con un test E2E (§5.4) o de forma manual con el usuario. En ambos casos se registra evidencia.

**Derivación desde los casos de uso.** Los CU de `docs/1-requisitos/casos-de-uso/` tienen la estructura necesaria:

| Campo del CU | Elemento del caso de aceptación |
| :--- | :--- |
| Precondición | **Dado** (estado inicial y rol) |
| Secuencia normal | **Cuando** (acciones del usuario) |
| Postcondición | **Entonces** (resultado esperado y verificable) |
| Cada Excepción | Un caso negativo adicional |
| Rendimiento | Cota de tiempo a verificar |

**Cobertura mínima:**

- Cada uno de los **91 CU** tiene al menos un caso de aceptación de su secuencia normal.
- Los CU de los módulos de prioridad **Alta** tienen además un caso negativo por cada excepción.

**Modalidades de ejecución:**

| Modalidad | Quién ejecuta | Evidencia |
| :--- | :--- | :--- |
| Automática | Test E2E de Playwright (§5.4) | Reporte HTML, trazas y video del CI |
| Alfa | Equipo de desarrollo, en el entorno de pruebas | Capturas + registro de ejecución |
| Beta | Cliente (Confort y Muebles), con sus usuarios reales | Acta firmada con resultado por caso |

### 5.4 Pruebas end-to-end (E2E)

**Qué son.** Recorren un flujo completo **desde la interfaz**: un navegador automatizado inicia sesión, hace clic, completa formularios y verifica lo que muestra la pantalla, contra el backend y la base reales. Son las más lentas y frágiles, por eso la pirámide indica tener **pocas**, solo para los flujos críticos.

**Herramienta.** Playwright: es multinavegador, espera automáticamente a que los elementos estén listos y registra trazas y video. El material lo presenta como la evolución de Selenium y Cypress.

**Datos.** Cada ejecución parte de una base `sigpap_e2e` cargada con los escenarios del módulo Demo (`app/Modules/Demo/Escenarios/`), por ejemplo "Un día normal". Así se reutilizan datos coherentes que ya existen en lugar de inventar fixtures nuevas.

**Flujos críticos:**

| # | Flujo | Rol | Módulos |
| :---: | :--- | :--- | :--- |
| E2E-01 | Iniciar sesión por rol y verificar los accesos permitidos | Todos | Usuarios |
| E2E-02 | Cargar un Parte Diario y ver el avance y el desgaste actualizados | Supervisor de Producción | Producción, Predictivo |
| E2E-03 | Registrar una intervención que libera el bloqueo y resetea el desgaste | Encargado de Mantenimiento | Mantenimiento |
| E2E-04 | Crear una reserva y ver que baja el stock disponible sin tocar el físico | Encargado de Inventario | Inventario |
| E2E-05 | Licitación completa: solicitud de cotización → cotizaciones → adjudicación → orden de compra | Encargado de Compras | Compras, Inventario |
| E2E-06 | Cierre de Parte Diario que recalcula la TRR y actualiza el Gantt | Supervisor de Producción | Producción, Predictivo |
| E2E-07 | Dashboard gerencial con KPIs, Gantt y alertas | Gerencia | Reportes |
| E2E-08 | Consultar la trazabilidad de una operación crítica | Administrador | Auditoría |

Los CU vinculados a cada flujo se completan en la especificación de casos (§8.2). Los nombres de rol se ajustan a los definidos en `CU-USR`.

**Ubicación y ejecución:**

- Los tests van en `tests/e2e/`, con un archivo por flujo.
- La sesión de cada rol se prepara una sola vez y se reutiliza (`storageState`).
- Se ejecutan en un **job de CI separado**, porque son lentos. El reporte HTML, las trazas y los videos de las fallas quedan como artefactos del job.

## 6. Herramientas

| Capa | Herramienta | Estado |
| :--- | :--- | :--- |
| Backend: unitarias e integración | PHPUnit 12 | Instalada |
| Frontend: unitarias y componentes | Vitest + Vue Test Utils | Instalada |
| Motor ML: unitarias | pytest | Instalada, en CI (job `ml-engine`) |
| Cobertura PHP | PCOV (extensión de PHP) | Aprobada (Fase 0) |
| Cobertura Vue | `@vitest/coverage-v8` | Aprobada e instalada (Fase 0) |
| Cobertura Python | `pytest-cov` | Aprobada e instalada (Fase 0) |
| E2E | `@playwright/test` 1.65 + Chromium | Instalada (Fase 4) |
| CI | GitHub Actions | En uso |

### 6.1 Comandos

| Qué | Comando | Reportes |
| :--- | :--- | :--- |
| Backend con cobertura | `composer test:coverage` | `coverage/php/` (texto, Clover, HTML) y `coverage/junit/php.xml` |
| Frontend con cobertura | `npm run test:js:coverage` | `coverage/js/` (resumen, Clover, HTML) y `coverage/junit/js.xml` |
| Motor ML con cobertura | `cd ml-engine && python -m pytest --cov --cov-report=term --cov-report=html:../coverage/ml/html --junitxml=../coverage/junit/ml.xml` | `coverage/ml/` y `coverage/junit/ml.xml` |
| E2E | `npx playwright test` | `coverage/e2e/<base>/` (reporte HTML, trazas y video) y `coverage/junit/e2e-<base>.xml` |

Los reportes se generan en `coverage/`, que está excluido de git. La cobertura de PHP requiere la extensión PCOV cargada en la CLI (`php -m | grep pcov`). En CI la carga `shivammathur/setup-php` con `coverage: pcov`.

En CI, el job `quality` publica la cobertura de PHP y Vue en el resumen de la corrida y sube el artefacto `reports-laravel-vue`. El job `ml-engine` corre pytest, publica su cobertura y sube `reports-ml-engine`.

La suite E2E reconstruye la base `sigpap_e2e` en cada corrida: `migrate:fresh --seed` + `ReinicioDeDatosSeeder` y un usuario por rol con contraseña aleatoria. Levanta el servidor de PHP sobre `public/` con su propio entorno: cola `sync`, mail `log` y motor ML del virtualenv. Variables útiles en local:

- `E2E_DB` y `E2E_PORT`: otra base y otro puerto, para corridas en paralelo.
- `E2E_REUSE_DB=1`: conserva los datos mientras se itera sobre un flujo.

En CI, el job `e2e` corre Playwright y sube `reports-e2e`, con trazas, videos, reporte HTML y JUnit.

## 7. Criterios de entrada y salida

### Entrada (para empezar a probar un módulo)

- Los CU del módulo están redactados y trazados en la matriz de rastreabilidad.
- Los contratos del módulo están definidos en `docs/3-diseno/contratos-entre-modulos.md`.
- La medición de cobertura (Fase 0) funciona en CI.

### Salida (para dar por probado un módulo)

- Todos los tests unitarios y de integración del módulo pasan en CI.
- La cobertura de líneas del módulo alcanza al menos **70%** en lógica de negocio (`Services/`, `Queries/`, `Rules/`, `Enums/`).
- Cada operación de contrato que provee el módulo tiene al menos un test de integración.
- Cada CU del módulo tiene un caso de aceptación ejecutado y su evidencia.
- Los flujos E2E en los que participa el módulo pasan.

## 8. Documentación de las pruebas

El material pide incluir en el informe final el plan, los casos ejecutados, los resultados y las métricas de cobertura, pero no fija un formato. Se adopta la estructura de documentación de pruebas de **ISO/IEC/IEEE 29119-3**, el estándar que reemplazó a IEEE 829 y que sirve de referencia al syllabus ISTQB citado en la bibliografía del material.

Todos los artefactos viven en `docs/4-implementacion/pruebas/`.

### 8.1 Plan de pruebas

Este documento.

### 8.2 Especificación de casos de prueba

Un archivo por módulo: `pruebas/casos/<modulo>.md`. Cada caso sigue esta plantilla:

| Campo | Contenido |
| :--- | :--- |
| **ID** | `CP-<MODULO>-<NN>`, por ejemplo `CP-PROD-01` |
| **CU / contrato** | `CU-PROD-01` o la operación de contrato que valida |
| **Tipo** | Unitaria · Integración · Aceptación · E2E |
| **Técnica** | Particiones · Valores límite · Tabla de decisión · Caso de uso · … |
| **Prioridad** | Alta · Media · Baja |
| **Precondiciones (Dado)** | Estado inicial, rol y datos |
| **Pasos (Cuando)** | Acciones numeradas |
| **Datos de prueba** | Valores concretos usados |
| **Resultado esperado (Entonces)** | Efecto observable y verificable |
| **Automatización** | Archivo y método del test, o "manual" |

En las pruebas unitarias y de integración, el propio test es la especificación ("documentación viva"). En esos casos alcanza con una fila por caso que apunte al archivo y al método, sin repetir los pasos.

### 8.3 Registro de ejecución

`pruebas/registro-de-ejecucion.md`. Una fila por ejecución de los casos de aceptación y E2E:

| Caso | Fecha | Entorno | Ejecutó | Resultado obtenido | Estado | Evidencia | Defecto |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `CP-PROD-01` | AAAA-MM-DD | staging / CI | nombre o "CI" | descripción | Pasa · Falla · Bloqueado | enlace a captura, video, run de CI o acta | ID del defecto, si aplica |

Las suites automatizadas (unitarias e integración) se registran por corrida de CI, no caso por caso. Para cada corrida se guardan los reportes JUnit XML y de cobertura como artefactos.

### 8.4 Informe de pruebas

`pruebas/informe-de-pruebas.md`, para el informe final. Contiene:

1. Resumen: totales de tests por tipo y por módulo, aprobados, fallidos y omitidos, tomados de los reportes JUnit XML de PHPUnit, Vitest, pytest y Playwright.
2. Cobertura por capa y por módulo, contra la meta de 70–80%.
3. Resultado de la aceptación: CU aceptados, rechazados y pendientes; Alfa y Beta por separado.
4. Defectos encontrados: ID, severidad, caso que lo detectó y estado.
5. Matriz de trazabilidad **CU → caso de prueba → test automatizado → último resultado**.
6. Desvíos respecto de este plan y su justificación.

## 9. Fases de implementación

| Fase | Contenido | Criterio de finalización |
| :---: | :--- | :--- |
| **0 — Base** | Aprobar e instalar las dependencias de cobertura. Habilitar `--coverage` en PHPUnit, Vitest y pytest. Agregar pytest y los reportes de cobertura al CI. Crear `docs/4-implementacion/pruebas/` con las plantillas de §8 (`tests/Unit/` ya existe, vacío). | El CI publica la cobertura de las tres capas y corre pytest. |
| **1 — Unitarias** | Tests unitarios de los objetivos de §5.1, extrayendo cálculos a clases puras donde haga falta. Completar frontend y motor ML según el reporte de cobertura. Código nuevo con TDD (§4.2). | Cobertura de lógica de negocio ≥ 70% por módulo. |
| **2 — Integración** | Matriz de contratos de §5.2 cruzada con los tests existentes. Tests para las operaciones sin cobertura. Contrato con `ml-engine` verificado para las cuatro operaciones. | Cada operación de contrato tiene al menos un test de integración. |
| **3 — Aceptación** | Especificar los casos de §5.3 para los 91 CU. Ejecutar Alfa. Coordinar y ejecutar Beta con el cliente. | Cada CU tiene un caso ejecutado con evidencia y la Beta tiene acta firmada. |
| **4 — E2E** | Instalar Playwright, preparar la base `sigpap_e2e` con los escenarios Demo, implementar los flujos E2E-01 a E2E-08 y crear el job de CI. | Los 8 flujos pasan en CI con trazas y video como artefactos. |
| **5 — Documentación** | Completar el registro de ejecución, el informe de pruebas y la matriz de trazabilidad (§8). | Informe listo para la entrega final. |

**Estado (2026-12-02):**
- Fases 0 a 2: cerradas.
- Fase 3: casos especificados y Alfa ejecutada. Beta pendiente del cliente.
- Fase 4: los 8 flujos pasan en local. El job de CI todavía no se verificó en GitHub.
- Fase 5: registro, informe y matriz completos.

El seguimiento está en `odd/tasks/pruebas-fase-3.md`, `pruebas-fase-4.md` y `pruebas-fase-5.md`.

La Fase 0 va primero: sin cobertura medida no puede saberse qué falta probar ni demostrarlo en el informe. Las Fases 3 y 4 pueden avanzar en paralelo una vez cerrada la 2, porque los flujos E2E cubren parte de los casos de aceptación.

## 10. Roles

| Rol | Responsabilidad |
| :--- | :--- |
| **Equipo de desarrollo** | Diseñar e implementar las pruebas, ejecutar la Alfa y redactar el plan y el informe. |
| **Cliente (Confort y Muebles)** | Ejecutar la Beta y firmar el acta de aceptación. |
| **Equipo de cátedra** | Evaluar el plan, las pruebas y la documentación. |

## 11. Testing asistido por IA

Se aplica la metodología de cinco pasos del material:

1. **Definir el alcance:** este plan.
2. **Generar casos con IA:** un LLM propone casos a partir de los CU y del código; **cada caso se revisa críticamente** antes de incorporarlo.
3. **Implementar y automatizar:** PHPUnit, Vitest, pytest y Playwright, dentro del repositorio.
4. **Ejecutar en CI/CD:** GitHub Actions en cada push, con monitoreo de cobertura.
5. **Iterar y mantener:** actualizar los tests cuando cambian los requisitos y detectar los obsoletos o faltantes.

> **Regla:** la IA asiste, pero no reemplaza el criterio del ingeniero para definir *qué* y *cómo* probar.
