# Casos de prueba — Producción

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Alta · **CU:** 34 · **Casos:** 81 (34 de secuencia normal, 47 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-PROD-01-N](#cp-prod-01-n) | `CU-PROD-01` | Normal | completa |
| [CP-PROD-01-E1](#cp-prod-01-e1) | `CU-PROD-01` | Excepción (paso 6) | completa |
| [CP-PROD-02-N](#cp-prod-02-n) | `CU-PROD-02` | Normal | completa |
| [CP-PROD-02-E1](#cp-prod-02-e1) | `CU-PROD-02` | Excepción (paso 6) | completa |
| [CP-PROD-03-N](#cp-prod-03-n) | `CU-PROD-03` | Normal | completa |
| [CP-PROD-03-E1](#cp-prod-03-e1) | `CU-PROD-03` | Excepción (paso 7) | parcial |
| [CP-PROD-04-N](#cp-prod-04-n) | `CU-PROD-04` | Normal | parcial |
| [CP-PROD-04-E1](#cp-prod-04-e1) | `CU-PROD-04` | Excepción (paso 2) | ninguna |
| [CP-PROD-05-N](#cp-prod-05-n) | `CU-PROD-05` | Normal | parcial |
| [CP-PROD-05-E1](#cp-prod-05-e1) | `CU-PROD-05` | Excepción (paso 5) | ninguna |
| [CP-PROD-06-N](#cp-prod-06-n) | `CU-PROD-06` | Normal | completa |
| [CP-PROD-06-E1](#cp-prod-06-e1) | `CU-PROD-06` | Excepción (paso 6) | parcial |
| [CP-PROD-06-E2](#cp-prod-06-e2) | `CU-PROD-06` | Excepción (paso 6) | completa |
| [CP-PROD-06-E3](#cp-prod-06-e3) | `CU-PROD-06` | Excepción (paso 4) | parcial |
| [CP-PROD-07-N](#cp-prod-07-n) | `CU-PROD-07` | Normal | completa |
| [CP-PROD-07-E1](#cp-prod-07-e1) | `CU-PROD-07` | Excepción (paso 6) | completa |
| [CP-PROD-08-N](#cp-prod-08-n) | `CU-PROD-08` | Normal | completa |
| [CP-PROD-08-E1](#cp-prod-08-e1) | `CU-PROD-08` | Excepción (paso 5) | parcial |
| [CP-PROD-08-E2](#cp-prod-08-e2) | `CU-PROD-08` | Excepción (paso 7) | parcial |
| [CP-PROD-09-N](#cp-prod-09-n) | `CU-PROD-09` | Normal | completa |
| [CP-PROD-09-E1](#cp-prod-09-e1) | `CU-PROD-09` | Excepción (paso 2) | completa |
| [CP-PROD-10-N](#cp-prod-10-n) | `CU-PROD-10` | Normal | parcial |
| [CP-PROD-10-E1](#cp-prod-10-e1) | `CU-PROD-10` | Excepción (paso 5) | parcial |
| [CP-PROD-11-N](#cp-prod-11-n) | `CU-PROD-11` | Normal | parcial |
| [CP-PROD-11-E1](#cp-prod-11-e1) | `CU-PROD-11` | Excepción (paso 5) | completa |
| [CP-PROD-11-E2](#cp-prod-11-e2) | `CU-PROD-11` | Excepción (paso 3) | completa |
| [CP-PROD-12-N](#cp-prod-12-n) | `CU-PROD-12` | Normal | completa |
| [CP-PROD-12-E1](#cp-prod-12-e1) | `CU-PROD-12` | Excepción (paso 2) | completa |
| [CP-PROD-13-N](#cp-prod-13-n) | `CU-PROD-13` | Normal | completa |
| [CP-PROD-13-E1](#cp-prod-13-e1) | `CU-PROD-13` | Excepción (paso 5) | parcial |
| [CP-PROD-14-N](#cp-prod-14-n) | `CU-PROD-14` | Normal | completa |
| [CP-PROD-14-E1](#cp-prod-14-e1) | `CU-PROD-14` | Excepción (paso 3) | completa |
| [CP-PROD-14-E2](#cp-prod-14-e2) | `CU-PROD-14` | Excepción (paso 5) | completa |
| [CP-PROD-15-N](#cp-prod-15-n) | `CU-PROD-15` | Normal | completa |
| [CP-PROD-15-E1](#cp-prod-15-e1) | `CU-PROD-15` | Excepción (paso 2) | completa |
| [CP-PROD-16-N](#cp-prod-16-n) | `CU-PROD-16` | Normal | completa |
| [CP-PROD-16-E1](#cp-prod-16-e1) | `CU-PROD-16` | Excepción (paso 6) | completa |
| [CP-PROD-17-N](#cp-prod-17-n) | `CU-PROD-17` | Normal | completa |
| [CP-PROD-17-E1](#cp-prod-17-e1) | `CU-PROD-17` | Excepción (paso 6) | completa |
| [CP-PROD-18-N](#cp-prod-18-n) | `CU-PROD-18` | Normal | completa |
| [CP-PROD-18-E1](#cp-prod-18-e1) | `CU-PROD-18` | Excepción (paso 7) | completa |
| [CP-PROD-19-N](#cp-prod-19-n) | `CU-PROD-19` | Normal | completa |
| [CP-PROD-19-E1](#cp-prod-19-e1) | `CU-PROD-19` | Excepción (paso 2) | ninguna |
| [CP-PROD-20-N](#cp-prod-20-n) | `CU-PROD-20` | Normal | completa |
| [CP-PROD-20-E1](#cp-prod-20-e1) | `CU-PROD-20` | Excepción (paso 5) | ninguna |
| [CP-PROD-21-N](#cp-prod-21-n) | `CU-PROD-21` | Normal | completa |
| [CP-PROD-21-E1](#cp-prod-21-e1) | `CU-PROD-21` | Excepción (paso 7) | completa |
| [CP-PROD-21-E2](#cp-prod-21-e2) | `CU-PROD-21` | Excepción (paso 7) | ninguna |
| [CP-PROD-22-N](#cp-prod-22-n) | `CU-PROD-22` | Normal | completa |
| [CP-PROD-22-E1](#cp-prod-22-e1) | `CU-PROD-22` | Excepción (paso 7) | completa |
| [CP-PROD-23-N](#cp-prod-23-n) | `CU-PROD-23` | Normal | completa |
| [CP-PROD-23-E1](#cp-prod-23-e1) | `CU-PROD-23` | Excepción (paso 2) | ninguna |
| [CP-PROD-23-E2](#cp-prod-23-e2) | `CU-PROD-23` | Excepción (paso 6) | completa |
| [CP-PROD-23-E3](#cp-prod-23-e3) | `CU-PROD-23` | Excepción (paso 7) | completa |
| [CP-PROD-24-N](#cp-prod-24-n) | `CU-PROD-24` | Normal | completa |
| [CP-PROD-24-E1](#cp-prod-24-e1) | `CU-PROD-24` | Excepción (paso 6) | ninguna |
| [CP-PROD-25-N](#cp-prod-25-n) | `CU-PROD-25` | Normal | completa |
| [CP-PROD-25-E1](#cp-prod-25-e1) | `CU-PROD-25` | Excepción (paso 6) | completa |
| [CP-PROD-26-N](#cp-prod-26-n) | `CU-PROD-26` | Normal | completa |
| [CP-PROD-26-E1](#cp-prod-26-e1) | `CU-PROD-26` | Excepción (paso 7) | ninguna |
| [CP-PROD-27-N](#cp-prod-27-n) | `CU-PROD-27` | Normal | completa |
| [CP-PROD-27-E1](#cp-prod-27-e1) | `CU-PROD-27` | Excepción (paso 2) | ninguna |
| [CP-PROD-28-N](#cp-prod-28-n) | `CU-PROD-28` | Normal | completa |
| [CP-PROD-28-E1](#cp-prod-28-e1) | `CU-PROD-28` | Excepción (paso 5) | ninguna |
| [CP-PROD-29-N](#cp-prod-29-n) | `CU-PROD-29` | Normal | completa |
| [CP-PROD-29-E1](#cp-prod-29-e1) | `CU-PROD-29` | Excepción (paso 5) | completa |
| [CP-PROD-29-E2](#cp-prod-29-e2) | `CU-PROD-29` | Excepción (paso 5) | completa |
| [CP-PROD-29-E3](#cp-prod-29-e3) | `CU-PROD-29` | Excepción (paso 5) | completa |
| [CP-PROD-29-E4](#cp-prod-29-e4) | `CU-PROD-29` | Excepción (paso 5) | completa |
| [CP-PROD-30-N](#cp-prod-30-n) | `CU-PROD-30` | Normal | completa |
| [CP-PROD-30-E1](#cp-prod-30-e1) | `CU-PROD-30` | Excepción (paso 4) | ninguna |
| [CP-PROD-30-E2](#cp-prod-30-e2) | `CU-PROD-30` | Excepción (paso 4) | completa |
| [CP-PROD-31-N](#cp-prod-31-n) | `CU-PROD-31` | Normal | completa |
| [CP-PROD-31-E1](#cp-prod-31-e1) | `CU-PROD-31` | Excepción (paso 5) | completa |
| [CP-PROD-32-N](#cp-prod-32-n) | `CU-PROD-32` | Normal | completa |
| [CP-PROD-32-E1](#cp-prod-32-e1) | `CU-PROD-32` | Excepción (paso 2) | completa |
| [CP-PROD-33-N](#cp-prod-33-n) | `CU-PROD-33` | Normal | completa |
| [CP-PROD-33-E1](#cp-prod-33-e1) | `CU-PROD-33` | Excepción (paso 4) | completa |
| [CP-PROD-34-N](#cp-prod-34-n) | `CU-PROD-34` | Normal | completa |
| [CP-PROD-34-E1](#cp-prod-34-e1) | `CU-PROD-34` | Excepción (paso 3) | completa |
| [CP-PROD-34-E2](#cp-prod-34-e2) | `CU-PROD-34` | Excepción (paso 2) | completa |

## Casos de aceptación y E2E

### CU-PROD-01 — Alta de Planificación de Producción

#### CP-PROD-01-N — Secuencia normal de CU-PROD-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-01` Alta de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona la opción "Crear nueva planificación".<br>4. El usuario ingresa los datos de la planificación: Nombre de campaña, Fecha estimada de inicio, Fecha estimada de fin y Observaciones.<br>5. El usuario confirma la operación.<br>6. El sistema valida los datos y registra la nueva planificación en la base de datos.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La planificación de producción queda registrada en el sistema y disponible para vincularle futuras órdenes de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_supervisor_can_create_a_planificacion`<br>`tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_creates_a_planificacion_and_registers_audit`<br>`tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_supervisor_can_list_planificaciones` |
| **Cobertura automatizada** | completa — HTTP crea con nombre, fechas y observaciones, redirige al listado y persiste; el servicio audita. |

#### CP-PROD-01-E1 — Excepción del paso 6 de CU-PROD-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-01` Alta de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona la opción "Crear nueva planificación".<br>4. El usuario ingresa los datos de la planificación: Nombre de campaña, Fecha estimada de inicio, Fecha estimada de fin y Observaciones.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el sistema detecta que la Fecha de Fin es anterior a la Fecha de Inicio, emite una advertencia al usuario y detiene el guardado hasta que se corrija. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_period_that_ends_before_it_starts_is_rejected`<br>`tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_rejects_a_period_that_ends_before_it_starts` |
| **Cobertura automatizada** | completa — Fin anterior a inicio: error en fecha_fin y no se guarda (count 0). |

### CU-PROD-02 — Baja de Planificación de Producción

#### CP-PROD-02-N — Secuencia normal de CU-PROD-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-02` Baja de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe al menos una planificación registrada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona una planificación del listado y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema verifica que la planificación no contenga Órdenes de Producción asociadas y procede con la baja.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La planificación de producción queda eliminada del sistema. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_supervisor_can_delete_a_planificacion_without_ordenes`<br>`tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_deletes_a_planificacion_without_ordenes`<br>`resources/js/Pages/Produccion/Planificaciones/Index.test.ts › Produccion Planificaciones page › deletes a planificacion after confirming` |
| **Cobertura automatizada** | completa — Baja sin órdenes asociadas elimina el registro y redirige al listado. |

#### CP-PROD-02-E1 — Excepción del paso 6 de CU-PROD-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-02` Baja de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe al menos una planificación registrada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona una planificación del listado y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la planificación contiene Órdenes de Producción asociadas, el sistema bloquea la baja e informa al usuario que primero debe reasignar o eliminar dichas órdenes. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_deleting_a_planificacion_with_ordenes_returns_an_error`<br>`tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_blocks_deleting_a_planificacion_with_ordenes` |
| **Cobertura automatizada** | completa — Con órdenes asociadas: error en 'planificacion' y el registro permanece. |

### CU-PROD-03 — Modificación de Planificación de Producción

#### CP-PROD-03-N — Secuencia normal de CU-PROD-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-03` Modificación de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe la planificación a modificar. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona una planificación del listado y elige la opción "Modificar".<br>4. El sistema carga los datos de la planificación en el formulario para su edición.<br>5. El usuario modifica los campos deseados (Nombre de campaña, fechas u Observaciones).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La planificación de producción queda actualizada con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_supervisor_can_update_a_planificacion`<br>`tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_updates_a_planificacion`<br>`resources/js/Pages/Produccion/Planificaciones/Index.test.ts › Produccion Planificaciones page › opens the edit drawer and puts the changes` |
| **Cobertura automatizada** | completa — Actualiza nombre/fechas/observaciones y audita. |

#### CP-PROD-03-E1 — Excepción del paso 7 de CU-PROD-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-03` Modificación de Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe la planificación a modificar. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes.<br>3. El usuario selecciona una planificación del listado y elige la opción "Modificar".<br>4. El sistema carga los datos de la planificación en el formulario para su edición.<br>5. El usuario modifica los campos deseados (Nombre de campaña, fechas u Observaciones).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el sistema detecta que la Fecha de Fin es anterior a la Fecha de Inicio, emite una advertencia al usuario y detiene el guardado hasta que se corrija. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_rejects_a_period_that_ends_before_it_starts`<br>`tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_period_that_ends_before_it_starts_is_rejected` |
| **Cobertura automatizada** | parcial — La regla (GestionPlanificacionesService.php:160-165) se ejercita solo en alta; no hay test de modificación con fin anterior a inicio. |

### CU-PROD-04 — Listado de Planificaciones de Producción

#### CP-PROD-04-N — Secuencia normal de CU-PROD-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-04` Listado de Planificaciones de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones existentes, mostrando para cada una su nombre de campaña, fechas y estado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de planificaciones de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanificacionControllerTest.php::test_a_supervisor_can_list_planificaciones`<br>`resources/js/Pages/Produccion/Planificaciones/Index.test.ts › Produccion Planificaciones page › renders the planificaciones` |
| **Cobertura automatizada** | parcial — Lista nombre y fechas; la tabla no tiene columna de estado (Planificaciones/Index.vue:202-232: Nombre, Inicio, Fin, Observaciones, Órdenes, Acciones). |

#### CP-PROD-04-E1 — Excepción del paso 2 de CU-PROD-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-04` Listado de Planificaciones de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen planificaciones registradas, el sistema muestra el mensaje "No hay planificaciones registradas". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Vue:283 muestra 'No hay planificaciones de producción registradas.' (texto distinto al CU) y ningún test lo cubre. |

### CU-PROD-05 — Buscar Planificación de Producción

#### CP-PROD-05-N — Secuencia normal de CU-PROD-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-05` Buscar Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones y un campo de búsqueda.<br>3. El usuario ingresa criterios de búsqueda (ej. nombre de campaña o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las planificaciones y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las planificaciones que coinciden con los criterios ingresados. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionPlanificacionesServiceTest.php::test_lists_and_searches_planificaciones`<br>`resources/js/Pages/Produccion/Planificaciones/Index.test.ts › Produccion Planificaciones page › applies the search through the router` |
| **Cobertura automatizada** | parcial — Búsqueda por nombre (insensible a mayúsculas); el filtro solo admite 'buscar' (GestionPlanificacionesService.php:31), no hay rango de fechas. |

#### CP-PROD-05-E1 — Excepción del paso 5 de CU-PROD-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-05` Buscar Planificación de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planificaciones.<br>2. El sistema despliega el listado de planificaciones y un campo de búsqueda.<br>3. El usuario ingresa criterios de búsqueda (ej. nombre de campaña o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen planificaciones que coincidan con los criterios, el sistema muestra el mensaje "No se encontraron planificaciones para los criterios especificados". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No existe el mensaje 'No se encontraron planificaciones para los criterios especificados'; solo se muestra el vacío genérico (Planificaciones/Index.vue:283). |

### CU-PROD-06 — Alta de Orden de Producción

#### CP-PROD-06-N — Secuencia normal de CU-PROD-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-06` Alta de Orden de Producción |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Planificación activa. El producto a fabricar existe en el catálogo de productos terminados y tiene su hoja de ruta (etapas) y su receta (lista de materiales) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona la opción "Crear nueva Orden".<br>4. El usuario selecciona el Producto, ingresa la Cantidad requerida, la Fecha de entrega esperada, vincula la orden a una Planificación y elige el modo de alta ("Solo Disponibles" o "Todas").<br>5. El usuario confirma la operación.<br>6. El sistema genera la OP, le asigna el estado "Pendiente" y carga internamente la hoja de ruta del producto.<br>7. El sistema informa al usuario el éxito de la operación. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda creada en estado "Pendiente" y los materiales necesarios quedan "Comprometidos" en el inventario (reserva lógica). |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_create_orders_in_batch`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_creates_covered_order_as_pendiente_with_reservations`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › posts a batch order with both lines and the chosen mode`<br>`tests/e2e/e2e-04-reserva-stock.spec.ts › una orden con insumos cubiertos reserva stock: baja el disponible y el físico no cambia` |
| **Cobertura automatizada** | completa — Crea OP Pendiente vinculada a planificación, con reservas Vigentes y auditoría, mensaje de éxito; Vitest verifica payload con modo. |

#### CP-PROD-06-E1 — Excepción del paso 6 de CU-PROD-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-06` Alta de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Planificación activa. El producto a fabricar existe en el catálogo de productos terminados y tiene su hoja de ruta (etapas) y su receta (lista de materiales) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona la opción "Crear nueva Orden".<br>4. El usuario selecciona el Producto, ingresa la Cantidad requerida, la Fecha de entrega esperada, vincula la orden a una Planificación y elige el modo de alta ("Solo Disponibles" o "Todas").<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el stock físico no alcanza para cubrir la reserva lógica y el modo de alta es "Todas", el sistema alerta al usuario del quiebre inminente y deja la OP en estado "Pendiente por Insumos", disparando una alerta para el módulo de Compras. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_creates_uncovered_order_as_pendiente_por_insumos_without_reservations`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_listing_shows_the_missing_supplies_of_orders_pending_for_them` |
| **Cobertura automatizada** | parcial — OP queda 'Pendiente por Insumos' sin reservas y se informan faltantes; la alerta a Compras ('orden_sin_insumos') la emite VigilanteDeAlertasService.php:66-78 de forma diferida y ningún test la cubre. |

#### CP-PROD-06-E2 — Excepción del paso 6 de CU-PROD-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-06` Alta de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Planificación activa. El producto a fabricar existe en el catálogo de productos terminados y tiene su hoja de ruta (etapas) y su receta (lista de materiales) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona la opción "Crear nueva Orden".<br>4. El usuario selecciona el Producto, ingresa la Cantidad requerida, la Fecha de entrega esperada, vincula la orden a una Planificación y elige el modo de alta ("Solo Disponibles" o "Todas").<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el stock físico no alcanza y el modo de alta es "Solo Disponibles", el sistema omite esa línea (no crea la orden) e informa al usuario que quedó fuera del alta. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_solo_disponibles_does_not_create_uncovered_orders`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_solo_disponibles_does_not_create_uncovered_order`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_omitted_order_explains_which_supplies_are_missing` |
| **Cobertura automatizada** | completa — No crea la OP, el mensaje indica 'omitidas: 1', producto e insumos faltantes. |

#### CP-PROD-06-E3 — Excepción del paso 4 de CU-PROD-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-06` Alta de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Planificación activa. El producto a fabricar existe en el catálogo de productos terminados y tiene su hoja de ruta (etapas) y su receta (lista de materiales) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona la opción "Crear nueva Orden".<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el producto seleccionado es de origen "Tercero", el sistema bloquea la creación e informa que ese producto no se fabrica (se compra listo por Compras). |
| **Automatización** | `tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_productos_terminados_fabricados_filtra_tipo_origen_y_estado` |
| **Cobertura automatizada** | parcial — El bloqueo vive en StoreOrdenDeProduccionRequest.php:47 ('debe ser un producto terminado de origen Fabricado'); solo se prueba el filtro del servicio de artículos, no el rechazo en alta de OP. |

### CU-PROD-07 — Baja de Orden de Producción

#### CP-PROD-07-N — Secuencia normal de CU-PROD-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-07` Baja de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente" o "Pendiente por Insumos". |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona una OP y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. El sistema cambia el estado de la OP a "Anulada" y libera las reservas lógicas de inventario asociadas.<br>7. El sistema informa al usuario el éxito de la operación. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda en estado "Anulada" y los insumos comprometidos vuelven a estar disponibles. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_anular_an_order`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_anulacion_releases_reservations`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › opens the anular drawer and posts with motivo` |
| **Cobertura automatizada** | completa — OP pasa a Anulada, reservas Vigentes quedan liberadas y se audita. |

#### CP-PROD-07-E1 — Excepción del paso 6 de CU-PROD-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-07` Baja de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente" o "Pendiente por Insumos". |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona una OP y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la OP ya se encuentra en ejecución ("En Curso"), el sistema bloquea la anulación e informa al usuario que la orden ya fue iniciada. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_blocks_anulacion_when_order_is_in_progress`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_blocks_anulacion_when_order_has_started` |
| **Cobertura automatizada** | completa — Bloquea anulación de OP En Curso/iniciada con ValidationException (también con partes). |

### CU-PROD-08 — Modificación de Orden de Producción

#### CP-PROD-08-N — Secuencia normal de CU-PROD-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-08` Modificación de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente". |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona una OP y elige la opción "Modificar".<br>4. El sistema carga los datos de la OP en el formulario para su edición.<br>5. El usuario modifica las cantidades o fechas deseadas.<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro, recalculando las reservas lógicas si cambió la cantidad.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda actualizada con los nuevos valores y sus reservas lógicas ajustadas. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_update_an_order`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_modificacion_recalculates_needs_and_changes_state`<br>`tests/Feature/Integracion/ReservaDeInsumosEnOrdenTest.php::test_two_orders_competing_for_the_same_supply_follow_the_reserve_release_reserve_cycle` |
| **Cobertura automatizada** | completa — Actualiza cantidad y fecha, recalcula reservas (60 reservados al modificar) y audita. |

#### CP-PROD-08-E1 — Excepción del paso 5 de CU-PROD-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-08` Modificación de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente". |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona una OP y elige la opción "Modificar".<br>4. El sistema carga los datos de la OP en el formulario para su edición.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la OP ya se encuentra en ejecución ("En Curso"), el sistema bloquea la modificación e informa al usuario. |
| **Automatización** | `resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › does not offer the modify action for an in-progress order` |
| **Cobertura automatizada** | parcial — El servicio bloquea (GestionOrdenesDeProduccionService.php:547-556) pero no hay test PHP del rechazo; solo Vitest oculta la acción para En Curso. |

#### CP-PROD-08-E2 — Excepción del paso 7 de CU-PROD-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-08` Modificación de Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente". |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema muestra el listado de las OP actuales.<br>3. El usuario selecciona una OP y elige la opción "Modificar".<br>4. El sistema carga los datos de la OP en el formulario para su edición.<br>5. El usuario modifica las cantidades o fechas deseadas.<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el stock físico no alcanza para cubrir la nueva reserva lógica, el sistema deja la OP en estado "Pendiente por Insumos" y dispara una alerta para el módulo de Compras. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_modificacion_recalculates_needs_and_changes_state` |
| **Cobertura automatizada** | parcial — Verifica el pase a 'Pendiente por Insumos' al no alcanzar el stock; no se prueba la alerta a Compras. |

### CU-PROD-09 — Listado de Órdenes de Producción

#### CP-PROD-09-N — Secuencia normal de CU-PROD-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-09` Listado de Órdenes de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema despliega el listado de OP, mostrando para cada una su producto, cantidad, estado y fecha de entrega. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de Órdenes de Producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_list_ordenes`<br>`tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_lists_orders_with_filters_and_ordering`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › renders the ordenes` |
| **Cobertura automatizada** | completa — Listado con producto, estado y orden por fecha; la UI muestra producto, código y estado. |

#### CP-PROD-09-E1 — Excepción del paso 2 de CU-PROD-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-09` Listado de Órdenes de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si no existen Órdenes de Producción registradas, el sistema muestra el mensaje "No hay órdenes de producción registradas". |
| **Automatización** | `resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › renders empty state when there are no orders` |
| **Cobertura automatizada** | completa — Muestra 'No hay órdenes de producción registradas.' |

### CU-PROD-10 — Buscar Orden de Producción

#### CP-PROD-10-N — Secuencia normal de CU-PROD-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-10` Buscar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema despliega el listado de OP y un campo de búsqueda.<br>3. El usuario ingresa criterios de búsqueda (ej. producto, estado o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las órdenes y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las Órdenes de Producción que coinciden con los criterios ingresados. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionOrdenesDeProduccionServiceTest.php::test_lists_orders_with_filters_and_ordering`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › applies the filters through the router` |
| **Cobertura automatizada** | parcial — Filtra por estado y producto; fecha_desde/fecha_hasta existen en la query (Queries/*OrdenesDeProduccion*.php:23-24) pero sin test. |

#### CP-PROD-10-E1 — Excepción del paso 5 de CU-PROD-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-10` Buscar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Producción.<br>2. El sistema despliega el listado de OP y un campo de búsqueda.<br>3. El usuario ingresa criterios de búsqueda (ej. producto, estado o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si no existen órdenes que coincidan con los criterios, el sistema muestra el mensaje "No se encontraron órdenes de producción para los criterios especificados". |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_searching_an_unknown_product_returns_no_orders` |
| **Cobertura automatizada** | parcial — Búsqueda sin coincidencias devuelve 0 filas; la UI muestra 'No hay órdenes para los filtros aplicados.' (Index.vue:710), distinto del texto del CU, sin test. |

### CU-PROD-11 — Asignar Recursos a Orden

#### CP-PROD-11-N — Secuencia normal de CU-PROD-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-11` Asignar Recursos a Orden |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "Pendiente" o "Pendiente por Insumos". Existen operarios (CU-PROD-24..28) y maquinarias activas en el sistema. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP Pendiente y solicita la opción "Asignar Recursos".<br>2. El sistema despliega las etapas de la hoja de ruta de la OP seleccionada.<br>3. El usuario selecciona de las listas desplegables a los operarios responsables y la maquinaria para cada etapa.<br>4. El usuario confirma la asignación.<br>5. El sistema valida la disponibilidad de los recursos seleccionados.<br>6. El sistema registra la asignación y cambia el estado de la OP a "Asignada".<br>7. El sistema confirma el éxito de la operación. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La OP queda en estado "Asignada", con sus operarios y maquinaria asignados, lista para ser iniciada. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_assign_resources_to_an_order`<br>`tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_assigning_resources_changes_state_to_asignada_and_syncs_pivots`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › opens the assignment drawer and puts the payload` |
| **Cobertura automatizada** | parcial — OP pasa a Asignada con operarios y maquinarias; la asignación es a nivel de orden (pivots orden_de_produccion_operario/maquinaria), no por etapa. |

#### CP-PROD-11-E1 — Excepción del paso 5 de CU-PROD-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-11` Asignar Recursos a Orden |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "Pendiente" o "Pendiente por Insumos". Existen operarios (CU-PROD-24..28) y maquinarias activas en el sistema. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP Pendiente y solicita la opción "Asignar Recursos".<br>2. El sistema despliega las etapas de la hoja de ruta de la OP seleccionada.<br>3. El usuario selecciona de las listas desplegables a los operarios responsables y la maquinaria para cada etapa.<br>4. El usuario confirma la asignación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si una maquinaria se encuentra bloqueada por Mantenimiento, el sistema la muestra deshabilitada y no permite su selección. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_rejects_unavailable_machinery`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › disables unavailable machinery in the assignment drawer` |
| **Cobertura automatizada** | completa — Maquinaria en mantenimiento se rechaza en servidor y se deshabilita en el drawer. |

#### CP-PROD-11-E2 — Excepción del paso 3 de CU-PROD-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-11` Asignar Recursos a Orden |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "Pendiente" o "Pendiente por Insumos". Existen operarios (CU-PROD-24..28) y maquinarias activas en el sistema. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP Pendiente y solicita la opción "Asignar Recursos".<br>2. El sistema despliega las etapas de la hoja de ruta de la OP seleccionada.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | **(Flujo de Desasignación):** Si el usuario desea quitar un recurso ya asignado, lo deselecciona de la lista y confirma; el sistema libera la asignación de esa etapa. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_reassigning_updates_pivots`<br>`tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_unassigning_all_reverts_to_pendiente_when_reserves_are_covered` |
| **Cobertura automatizada** | completa — Al quitar un recurso se libera la asignación; sin recursos la OP vuelve a Pendiente. |

### CU-PROD-12 — Iniciar Orden de Producción

#### CP-PROD-12-N — Secuencia normal de CU-PROD-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-12` Iniciar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "Asignada", con operarios y maquinaria asignados. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP en estado "Asignada" y solicita la opción "Iniciar Orden".<br>2. El sistema confirma que los recursos están asignados.<br>3. El usuario confirma el inicio de la orden.<br>4. El sistema cambia el estado de la OP a "En Curso" y registra la fecha de inicio.<br>5. El sistema informa al usuario que la orden fue iniciada con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda en estado "En Curso" y habilitada para el registro de Partes Diarios. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_start_an_order`<br>`tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_starting_changes_state_to_en_curso_and_sets_start_date` |
| **Cobertura automatizada** | completa — Pasa a En Curso y registra fecha_inicio de hoy; audita. |

#### CP-PROD-12-E1 — Excepción del paso 2 de CU-PROD-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-12` Iniciar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "Asignada", con operarios y maquinaria asignados. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP en estado "Asignada" y solicita la opción "Iniciar Orden".<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la OP no tiene todos los recursos asignados, el sistema bloquea el inicio e informa al usuario que primero debe completar la asignación (CU-PROD-11). |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_starting_without_resources_fails`<br>`tests/Feature/Modules/Produccion/GestionRecursosDeOrdenServiceTest.php::test_starting_is_blocked_when_a_stage_has_no_assigned_machinery` |
| **Cobertura automatizada** | completa — Sin recursos (o etapa sin maquinaria) bloquea el inicio con ValidationException. |

### CU-PROD-13 — Cargar Parte Diario

#### CP-PROD-13-N — Secuencia normal de CU-PROD-13

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-13` Cargar Parte Diario |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Orden de Producción en estado "En Curso". |
| **Pasos (Cuando)** | 1. El Supervisor selecciona en su terminal una OP activa y solicita "Cargar Parte Diario".<br>2. El sistema muestra la etapa actual de la orden y la cantidad objetivo.<br>3. El Supervisor ingresa la cantidad de unidades completadas en su turno de trabajo y observaciones (opcional).<br>4. El Supervisor pulsa en confirmar.<br>5. El sistema asienta el avance, acumulando las unidades terminadas para la etapa en cuestión.<br>6. El sistema consume el stock físico de los insumos según la receta del producto (libera la reserva lógica y descuenta existencias).<br>7. El sistema incrementa el desgaste acumulado de la maquinaria utilizada.<br>8. El sistema envía una petición asíncrona al Componente Predictivo para evaluar la Tasa de Rendimiento Real (TRR).<br>9. El sistema notifica al usuario que el parte se registró exitosamente. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El progreso de la OP se actualiza, el stock físico se consume, se incrementa el desgaste de la maquinaria y el motor predictivo recibe nueva información para evaluar desviaciones. |
| **Automatización** | `tests/Feature/Modules/Produccion/ParteDiarioControllerTest.php::test_supervisor_can_register_a_parte_with_machine`<br>`tests/Feature/Modules/Produccion/GestionPartesDiariosServiceTest.php::test_registers_parte_in_first_stage_and_consumes_insulation`<br>`tests/Feature/Modules/Produccion/GestionPartesDiariosServiceTest.php::test_dispatches_the_predictive_recalculation_after_registering_a_part`<br>`tests/e2e/e2e-02-parte-diario.spec.ts › el parte diario suma al avance de la etapa y al desgaste de la maquinaria` |
| **Cobertura automatizada** | completa — Registra parte, consume stock y reserva, incrementa desgaste (test_increments_machine_wear_by_declared_quantity) y despacha job predictivo. |

#### CP-PROD-13-E1 — Excepción del paso 5 de CU-PROD-13

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-13` Cargar Parte Diario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe al menos una Orden de Producción en estado "En Curso". |
| **Pasos (Cuando)** | 1. El Supervisor selecciona en su terminal una OP activa y solicita "Cargar Parte Diario".<br>2. El sistema muestra la etapa actual de la orden y la cantidad objetivo.<br>3. El Supervisor ingresa la cantidad de unidades completadas en su turno de trabajo y observaciones (opcional).<br>4. El Supervisor pulsa en confirmar.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la cantidad ingresada por el supervisor supera la cantidad total requerida por la OP, el sistema despliega una alerta de validación requiriendo confirmación doble antes de guardar. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionPartesDiariosServiceTest.php::test_rejects_quantity_exceeding_remaining_for_stage` |
| **Cobertura automatizada** | parcial — La app rechaza la cantidad que supera el restante (GestionPartesDiariosService.php:163-167); no implementa advertencia con confirmación doble (sin 'confirm' en ParteDiario/Index.vue). |

### CU-PROD-14 — Registrar Control de Calidad

#### CP-PROD-14-N — Secuencia normal de CU-PROD-14

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-14` Registrar Control de Calidad |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe un Parte Diario previamente cargado con unidades declaradas listas para su inspección. |
| **Pasos (Cuando)** | 1. El Supervisor selecciona el registro de un Parte Diario y solicita "Registrar Inspección de Calidad".<br>2. El sistema muestra las unidades declaradas.<br>3. El Supervisor ingresa la cantidad de unidades rechazadas y selecciona el motivo de la falla (ej. error de corte, rotura).<br>4. El Supervisor confirma la operación.<br>5. El sistema registra la merma y descuenta las unidades rechazadas de unidades válidas de la OP.<br>6. El sistema emite un mensaje de éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La métrica de unidades reales terminadas queda corregida, asegurando que la OP no se cierre con "falsos positivos" de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_register_quality_control_by_part`<br>`tests/Feature/Modules/Produccion/GestionCalidadServiceTest.php::test_registers_quality_control_by_part` |
| **Cobertura automatizada** | completa — Registra merma (aprobada 6, rechazada 2) con motivo y audita. |

#### CP-PROD-14-E1 — Excepción del paso 3 de CU-PROD-14

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-14` Registrar Control de Calidad |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe un Parte Diario previamente cargado con unidades declaradas listas para su inspección. |
| **Pasos (Cuando)** | 1. El Supervisor selecciona el registro de un Parte Diario y solicita "Registrar Inspección de Calidad".<br>2. El sistema muestra las unidades declaradas.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si todas las unidades están correctas, el Supervisor ingresa "0" en rechazos. El sistema asienta el lote como 100% conforme. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCalidadServiceTest.php::test_registers_quality_control_for_a_whole_stage`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › approves a whole stage with a single click and no rejections` |
| **Cobertura automatizada** | completa — Con 0 rechazos aprueba toda la etapa (payload cantidad_rechazada 0, sin motivo). |

#### CP-PROD-14-E2 — Excepción del paso 5 de CU-PROD-14

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-14` Registrar Control de Calidad |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe un Parte Diario previamente cargado con unidades declaradas listas para su inspección. |
| **Pasos (Cuando)** | 1. El Supervisor selecciona el registro de un Parte Diario y solicita "Registrar Inspección de Calidad".<br>2. El sistema muestra las unidades declaradas.<br>3. El Supervisor ingresa la cantidad de unidades rechazadas y selecciona el motivo de la falla (ej. error de corte, rotura).<br>4. El Supervisor confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si las unidades rechazadas ingresadas superan la cantidad total reportada en el Parte Diario, el sistema rechaza el guardado y exige su corrección inmediata. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCalidadServiceTest.php::test_rejects_rejected_greater_than_conformed`<br>`tests/Feature/Modules/Produccion/GestionCalidadServiceTest.php::test_rejects_accumulated_rejected_units_over_the_conformed` |
| **Cobertura automatizada** | completa — Rechazadas > conformadas lanza ValidationException y no persiste. |

### CU-PROD-15 — Cerrar Orden de Producción

#### CP-PROD-15-N — Secuencia normal de CU-PROD-15

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-15` Cerrar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "En Curso". La última etapa reportó su avance completo y existe control de calidad registrado para dicha etapa. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP en estado "En Curso" y solicita la opción "Cerrar Orden".<br>2. El sistema muestra el resumen de unidades producidas y valida que exista control de calidad para la última etapa.<br>3. El usuario registra las unidades producidas finales y confirma el cierre.<br>4. El sistema consolida las unidades válidas y cambia el estado de la OP a "Cerrada".<br>5. El sistema informa al usuario que la orden fue cerrada con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda en estado "Cerrada" con sus unidades válidas consolidadas. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_close_an_order`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_closes_order_with_last_stage_control` |
| **Cobertura automatizada** | completa — Cierra OP (Cerrada, cantidad_producida 10, fecha_fin) tras control de calidad de última etapa. |

#### CP-PROD-15-E1 — Excepción del paso 2 de CU-PROD-15

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-15` Cerrar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | La Orden de Producción se encuentra en estado "En Curso". La última etapa reportó su avance completo y existe control de calidad registrado para dicha etapa. |
| **Pasos (Cuando)** | 1. El usuario selecciona una OP en estado "En Curso" y solicita la opción "Cerrar Orden".<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si no existe control de calidad registrado para la última etapa, el sistema bloquea el cierre e informa que primero debe registrarse la inspección (CU-PROD-14). |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_rejects_close_without_quality_control` |
| **Cobertura automatizada** | completa — Sin control de calidad bloquea el cierre (error 'calidad'). |

### CU-PROD-16 — Alta de Etapa de Producción

#### CP-PROD-16-N — Secuencia normal de CU-PROD-16

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-16` Alta de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona la opción "Crear nueva etapa".<br>4. El usuario ingresa los datos de la etapa: nombre y descripción.<br>5. El usuario confirma la operación.<br>6. El sistema valida que el nombre de la etapa no esté duplicado y registra la nueva etapa en el catálogo.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La etapa de producción queda registrada en el catálogo y disponible para ser asignada a productos. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_a_supervisor_can_create_an_etapa`<br>`tests/Feature/Modules/Produccion/GestionEtapasServiceTest.php::test_creates_an_etapa_and_registers_audit` |
| **Cobertura automatizada** | completa — Alta de etapa con nombre y descripción, redirige al listado y audita. |

#### CP-PROD-16-E1 — Excepción del paso 6 de CU-PROD-16

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-16` Alta de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona la opción "Crear nueva etapa".<br>4. El usuario ingresa los datos de la etapa: nombre y descripción.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el nombre de la etapa ya existe en el catálogo, el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_a_duplicate_name_is_rejected_case_insensitively` |
| **Cobertura automatizada** | completa — Nombre duplicado (sin distinguir mayúsculas) da error y no guarda. |

### CU-PROD-17 — Baja de Etapa de Producción

#### CP-PROD-17-N — Secuencia normal de CU-PROD-17

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-17` Baja de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe al menos una etapa registrada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona una etapa del listado y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema verifica que la etapa no esté asignada a ningún producto y procede con la baja.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La etapa de producción queda eliminada del catálogo. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_a_supervisor_can_delete_an_unassigned_etapa`<br>`tests/Feature/Modules/Produccion/GestionEtapasServiceTest.php::test_deletes_an_unassigned_etapa` |
| **Cobertura automatizada** | completa — Baja (soft delete) de etapa sin asignaciones. |

#### CP-PROD-17-E1 — Excepción del paso 6 de CU-PROD-17

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-17` Baja de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe al menos una etapa registrada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona una etapa del listado y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la etapa está asignada a uno o más productos, el sistema bloquea la baja e informa que primero debe desasignarse de dichos productos (CU-PROD-22). |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_deleting_an_assigned_etapa_returns_an_error`<br>`tests/Feature/Modules/Produccion/GestionEtapasServiceTest.php::test_blocks_deleting_an_etapa_assigned_to_a_product` |
| **Cobertura automatizada** | completa — Etapa asignada a producto: error 'etapa' y permanece. |

### CU-PROD-18 — Modificación de Etapa de Producción

#### CP-PROD-18-N — Secuencia normal de CU-PROD-18

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-18` Modificación de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe la etapa a modificar. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona una etapa del listado y elige la opción "Modificar".<br>4. El sistema carga los datos de la etapa en el formulario para su edición.<br>5. El usuario modifica el nombre o la descripción.<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La etapa de producción queda actualizada con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_a_supervisor_can_update_an_etapa`<br>`tests/Feature/Modules/Produccion/GestionEtapasServiceTest.php::test_updates_an_etapa` |
| **Cobertura automatizada** | completa — Actualiza nombre/descripción y audita. |

#### CP-PROD-18-E1 — Excepción del paso 7 de CU-PROD-18

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-18` Modificación de Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existe la etapa a modificar. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes.<br>3. El usuario selecciona una etapa del listado y elige la opción "Modificar".<br>4. El sistema carga los datos de la etapa en el formulario para su edición.<br>5. El usuario modifica el nombre o la descripción.<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el nuevo nombre ya existe en otra etapa del catálogo, el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_updating_to_another_etapa_name_is_rejected_case_insensitively` |
| **Cobertura automatizada** | completa — Nombre ya existente en otra etapa: error y el original no cambia. |

### CU-PROD-19 — Listado de Etapas de Producción

#### CP-PROD-19-N — Secuencia normal de CU-PROD-19

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-19` Listado de Etapas de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas existentes, mostrando para cada una su nombre y descripción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de etapas de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/EtapaControllerTest.php::test_a_supervisor_can_list_etapas`<br>`resources/js/Pages/Produccion/Etapas/Index.test.ts › Produccion Etapas page › renders the etapas` |
| **Cobertura automatizada** | completa — Listado muestra nombre y descripción. |

#### CP-PROD-19-E1 — Excepción del paso 2 de CU-PROD-19

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-19` Listado de Etapas de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen etapas registradas, el sistema muestra el mensaje "No hay etapas de producción registradas". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Etapas/Index.vue:268 muestra 'No hay etapas de producción registradas.' pero ningún test lo cubre. |

### CU-PROD-20 — Buscar Etapa de Producción

#### CP-PROD-20-N — Secuencia normal de CU-PROD-20

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-20` Buscar Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. nombre de la etapa).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las etapas y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las etapas que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionEtapasServiceTest.php::test_lists_and_searches_etapas`<br>`resources/js/Pages/Produccion/Etapas/Index.test.ts › Produccion Etapas page › applies the search through the router` |
| **Cobertura automatizada** | completa — Filtra por nombre (insensible a mayúsculas). |

#### CP-PROD-20-E1 — Excepción del paso 5 de CU-PROD-20

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-20` Buscar Etapa de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de etapas de producción.<br>2. El sistema despliega el listado de etapas y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. nombre de la etapa).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen etapas que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron etapas para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No existe el mensaje 'No se encontraron etapas para el criterio especificado' (solo el vacío genérico, Etapas/Index.vue:268). |

### CU-PROD-21 — Asignar Etapa a Producto

#### CP-PROD-21-N — Secuencia normal de CU-PROD-21

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-21` Asignar Etapa a Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto existe en el catálogo y la etapa a asignar existe en el catálogo de etapas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de hoja de ruta de productos.<br>2. El sistema despliega el listado de productos terminados.<br>3. El usuario selecciona un producto y solicita la opción "Asignar etapa".<br>4. El sistema muestra las etapas ya asignadas al producto y sus tiempos, junto con el catálogo de etapas disponibles.<br>5. El usuario selecciona una etapa del catálogo e ingresa el tiempo estimado por unidad para ese producto.<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y registra la asignación etapa↔producto con su tiempo.<br>8. El sistema informa al usuario que la asignación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La etapa queda asignada al producto con su tiempo estimado por unidad, formando parte de su hoja de ruta. |
| **Automatización** | `tests/Feature/Modules/Produccion/HojaDeRutaControllerTest.php::test_a_supervisor_can_assign_an_etapa_to_a_product`<br>`tests/Feature/Modules/Produccion/GestionHojaDeRutaServiceTest.php::test_assigns_an_etapa_to_a_fabricado_product`<br>`resources/js/Pages/Produccion/HojaDeRuta/Detalle.test.ts › Produccion Hoja de Ruta detail page › posts a new etapa assignment` |
| **Cobertura automatizada** | completa — Asigna etapa con tiempo_por_unidad y orden, audita. |

#### CP-PROD-21-E1 — Excepción del paso 7 de CU-PROD-21

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-21` Asignar Etapa a Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto existe en el catálogo y la etapa a asignar existe en el catálogo de etapas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de hoja de ruta de productos.<br>2. El sistema despliega el listado de productos terminados.<br>3. El usuario selecciona un producto y solicita la opción "Asignar etapa".<br>4. El sistema muestra las etapas ya asignadas al producto y sus tiempos, junto con el catálogo de etapas disponibles.<br>5. El usuario selecciona una etapa del catálogo e ingresa el tiempo estimado por unidad para ese producto.<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la etapa ya está asignada al producto, el sistema bloquea la operación e informa que la etapa ya forma parte de la hoja de ruta. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionHojaDeRutaServiceTest.php::test_blocks_assigning_an_etapa_twice` |
| **Cobertura automatizada** | completa — Etapa ya asignada lanza ValidationException. |

#### CP-PROD-21-E2 — Excepción del paso 7 de CU-PROD-21

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-21` Asignar Etapa a Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto existe en el catálogo y la etapa a asignar existe en el catálogo de etapas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de hoja de ruta de productos.<br>2. El sistema despliega el listado de productos terminados.<br>3. El usuario selecciona un producto y solicita la opción "Asignar etapa".<br>4. El sistema muestra las etapas ya asignadas al producto y sus tiempos, junto con el catálogo de etapas disponibles.<br>5. El usuario selecciona una etapa del catálogo e ingresa el tiempo estimado por unidad para ese producto.<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si el tiempo ingresado es cero o negativo, el sistema rechaza el guardado y solicita un valor válido. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — La regla existe (AsignarEtapaRequest.php:21, gt:0) pero ningún test envía tiempo 0 o negativo. |

### CU-PROD-22 — Desasignar Etapa de Producto

#### CP-PROD-22-N — Secuencia normal de CU-PROD-22

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-22` Desasignar Etapa de Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La etapa está asignada al producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de hoja de ruta de productos.<br>2. El sistema despliega el listado de productos terminados.<br>3. El usuario selecciona un producto y solicita la opción "Ver hoja de ruta".<br>4. El sistema muestra las etapas asignadas al producto y sus tiempos.<br>5. El usuario selecciona una etapa y elige "Desasignar".<br>6. El usuario confirma la operación.<br>7. El sistema verifica que no existan Órdenes de Producción en curso que usen la hoja de ruta del producto y quita la etapa.<br>8. El sistema informa al usuario que la desasignación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La etapa queda quitada de la hoja de ruta del producto. |
| **Automatización** | `tests/Feature/Modules/Produccion/HojaDeRutaControllerTest.php::test_a_supervisor_can_desassign_an_etapa_from_a_product`<br>`tests/Feature/Modules/Produccion/GestionHojaDeRutaServiceTest.php::test_desassigns_an_etapa_from_a_product`<br>`resources/js/Pages/Produccion/HojaDeRuta/Detalle.test.ts › Produccion Hoja de Ruta detail page › unassigns an etapa after confirming` |
| **Cobertura automatizada** | completa — Desasigna etapa, reindexa y audita. |

#### CP-PROD-22-E1 — Excepción del paso 7 de CU-PROD-22

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-22` Desasignar Etapa de Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La etapa está asignada al producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de hoja de ruta de productos.<br>2. El sistema despliega el listado de productos terminados.<br>3. El usuario selecciona un producto y solicita la opción "Ver hoja de ruta".<br>4. El sistema muestra las etapas asignadas al producto y sus tiempos.<br>5. El usuario selecciona una etapa y elige "Desasignar".<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si existen Órdenes de Producción en curso que usan la hoja de ruta del producto, el sistema bloquea la desasignación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionHojaDeRutaServiceTest.php::test_blocks_desassigning_when_an_order_is_in_progress`<br>`tests/Feature/Modules/Produccion/GestionHojaDeRutaServiceTest.php::test_blocks_route_changes_when_the_product_has_active_orders` |
| **Cobertura automatizada** | completa — OP en curso (o activas) bloquea la desasignación. |

### CU-PROD-23 — Gestionar Cronograma de Producción

#### CP-PROD-23-N — Secuencia normal de CU-PROD-23

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-23` Gestionar Cronograma de Producción |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existen órdenes de producción registradas con sus hojas de ruta (etapas y tiempos por unidad) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al Cronograma de Producción.<br>2. El sistema recopila las órdenes de producción activas y calcula su proyección temporal a partir del tiempo por unidad de cada etapa de su hoja de ruta.<br>3. El sistema renderiza el diagrama de Gantt, mostrando cada orden y sus etapas ubicadas en el calendario según sus tiempos estimados.<br>4. El usuario visualiza qué órdenes de producción y qué etapas corresponden a cada día.<br>5. El usuario selecciona una orden del cronograma y la reordena (asignándole una nueva posición o prioridad). Al cambiar la prioridad de una orden, el sistema solicita la justificación del cambio mediante un catálogo de motivos (Urgencia comercial, Falta de insumos, Decisión gerencial u Otro) con detalle libre opcional.<br>6. El sistema recalcula el cronograma y despliega el impacto del reordenamiento sobre las demás órdenes.<br>7. El usuario confirma los cambios y el sistema persiste el nuevo cronograma.<br>8. El sistema informa al usuario que el cronograma fue actualizado con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El cronograma de producción queda actualizado con el nuevo ordenamiento y refleja la proyección temporal recalculada de las órdenes. Cada cambio de prioridad queda registrado en `RegistroPrioridad` (prioridad anterior, nueva, motivo, autor y fecha) y en la auditoría del sistema. |
| **Automatización** | `tests/Feature/Modules/Produccion/CronogramaControllerTest.php::test_a_supervisor_can_see_the_schedule`<br>`tests/Feature/Modules/Produccion/CronogramaControllerTest.php::test_a_supervisor_can_reorder_an_order`<br>`tests/Feature/Modules/Produccion/GestionCronogramaServiceTest.php::test_reordering_persists_priority_and_creates_a_registro`<br>`tests/e2e/e2e-06-cierre-parte-trr.spec.ts › un parte flojo recalcula la proyección y el Gantt muestra el conflicto de entrega` |
| **Cobertura automatizada** | completa — Proyección/Gantt, reordenamiento con motivo del catálogo, registro de prioridad y auditoría; Vitest verifica envío del motivo. |

#### CP-PROD-23-E1 — Excepción del paso 2 de CU-PROD-23

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-23` Gestionar Cronograma de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existen órdenes de producción registradas con sus hojas de ruta (etapas y tiempos por unidad) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al Cronograma de Producción.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen órdenes de producción activas, el sistema muestra el cronograma vacío con la leyenda "No hay órdenes de producción para programar". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Cronograma/Index.vue:352 muestra 'No hay órdenes de producción para programar.' sin test que lo cubra. |

#### CP-PROD-23-E2 — Excepción del paso 6 de CU-PROD-23

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-23` Gestionar Cronograma de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existen órdenes de producción registradas con sus hojas de ruta (etapas y tiempos por unidad) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al Cronograma de Producción.<br>2. El sistema recopila las órdenes de producción activas y calcula su proyección temporal a partir del tiempo por unidad de cada etapa de su hoja de ruta.<br>3. El sistema renderiza el diagrama de Gantt, mostrando cada orden y sus etapas ubicadas en el calendario según sus tiempos estimados.<br>4. El usuario visualiza qué órdenes de producción y qué etapas corresponden a cada día.<br>5. El usuario selecciona una orden del cronograma y la reordena (asignándole una nueva posición o prioridad). Al cambiar la prioridad de una orden, el sistema solicita la justificación del cambio mediante un catálogo de motivos (Urgencia comercial, Falta de insumos, Decisión gerencial u Otro) con detalle libre opcional.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el reordenamiento propuesto provoca que una orden incumpla su fecha de entrega, el sistema muestra una advertencia resaltando el conflicto antes de persistir el cambio. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCronogramaServiceTest.php::test_new_delivery_conflict_blocks_reordering_without_confirmation`<br>`tests/Feature/Modules/Produccion/GestionCronogramaServiceTest.php::test_confirmed_conflict_persists_the_reordering`<br>`resources/js/Pages/Produccion/Cronograma/Index.test.ts › Produccion Cronograma page › renders the gantt rows and the delivery conflict banner` |
| **Cobertura automatizada** | completa — Nuevo incumplimiento exige confirmación explícita antes de persistir; sin confirmar lanza error. |

#### CP-PROD-23-E3 — Excepción del paso 7 de CU-PROD-23

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-23` Gestionar Cronograma de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. Existen órdenes de producción registradas con sus hojas de ruta (etapas y tiempos por unidad) definidas. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al Cronograma de Producción.<br>2. El sistema recopila las órdenes de producción activas y calcula su proyección temporal a partir del tiempo por unidad de cada etapa de su hoja de ruta.<br>3. El sistema renderiza el diagrama de Gantt, mostrando cada orden y sus etapas ubicadas en el calendario según sus tiempos estimados.<br>4. El usuario visualiza qué órdenes de producción y qué etapas corresponden a cada día.<br>5. El usuario selecciona una orden del cronograma y la reordena (asignándole una nueva posición o prioridad). Al cambiar la prioridad de una orden, el sistema solicita la justificación del cambio mediante un catálogo de motivos (Urgencia comercial, Falta de insumos, Decisión gerencial u Otro) con detalle libre opcional.<br>6. El sistema recalcula el cronograma y despliega el impacto del reordenamiento sobre las demás órdenes.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si una orden en ejecución es desplazada de su ventana actual, el sistema bloquea el reordenamiento e informa que las órdenes "En Curso" no pueden reubicarse. |
| **Automatización** | `tests/Feature/Modules/Produccion/CronogramaControllerTest.php::test_reordering_an_in_progress_order_returns_an_error`<br>`tests/Feature/Modules/Produccion/GestionCronogramaServiceTest.php::test_cannot_reorder_an_in_progress_order`<br>`resources/js/Pages/Produccion/Cronograma/Index.test.ts › Produccion Cronograma page › blocks reordering for an in-progress order` |
| **Cobertura automatizada** | completa — OP En Curso no se reordena (error 'estado', botón deshabilitado). |

### CU-PROD-24 — Alta de Operario

#### CP-PROD-24-N — Secuencia normal de CU-PROD-24

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-24` Alta de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona la opción "Registrar nuevo operario".<br>4. El usuario ingresa los datos del operario: nombre, apellido y especialidad (ej. carpintería, pintura).<br>5. El usuario confirma la operación.<br>6. El sistema valida los datos y registra al nuevo operario.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El operario queda registrado y disponible para ser asignado a las etapas de las órdenes de producción (CU-PROD-11). |
| **Automatización** | `tests/Feature/Modules/Produccion/OperarioControllerTest.php::test_a_supervisor_can_create_an_operario`<br>`tests/Feature/Modules/Produccion/GestionOperariosServiceTest.php::test_creates_an_operario_and_registers_audit` |
| **Cobertura automatizada** | completa — Alta con nombre, apellido y especialidad, audita. |

#### CP-PROD-24-E1 — Excepción del paso 6 de CU-PROD-24

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-24` Alta de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona la opción "Registrar nuevo operario".<br>4. El usuario ingresa los datos del operario: nombre, apellido y especialidad (ej. carpintería, pintura).<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si los datos obligatorios están incompletos, el sistema detiene el guardado e indica los campos faltantes. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Reglas required en StoreOperarioRequest.php:22-39 sin test de datos incompletos. |

### CU-PROD-25 — Baja de Operario

#### CP-PROD-25-N — Secuencia normal de CU-PROD-25

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-25` Baja de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El operario existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona un operario y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema verifica que el operario no esté asignado a órdenes de producción en curso y procede con la baja.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El operario queda dado de baja y ya no puede asignarse a nuevas órdenes. |
| **Automatización** | `tests/Feature/Modules/Produccion/OperarioControllerTest.php::test_a_supervisor_can_give_baja_to_an_unassigned_operario`<br>`tests/Feature/Modules/Produccion/GestionOperariosServiceTest.php::test_deletes_an_unassigned_operario` |
| **Cobertura automatizada** | completa — Baja (soft delete) de operario no asignado. |

#### CP-PROD-25-E1 — Excepción del paso 6 de CU-PROD-25

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-25` Baja de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El operario existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona un operario y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el operario está asignado a una orden de producción "En Curso", el sistema bloquea la baja e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Produccion/OperarioControllerTest.php::test_giving_baja_to_an_operario_in_an_order_in_progress_returns_an_error`<br>`tests/Feature/Modules/Produccion/GestionOperariosServiceTest.php::test_blocks_baja_when_the_operario_is_assigned_to_an_order_in_progress` |
| **Cobertura automatizada** | completa — Operario en OP En Curso: error y no se da de baja. |

### CU-PROD-26 — Modificación de Operario

#### CP-PROD-26-N — Secuencia normal de CU-PROD-26

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-26` Modificación de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El operario existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona un operario y elige la opción "Modificar".<br>4. El sistema carga los datos del operario en el formulario para su edición.<br>5. El usuario modifica los campos deseados (nombre, apellido o especialidad).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El operario queda actualizado con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Produccion/OperarioControllerTest.php::test_a_supervisor_can_update_an_operario`<br>`tests/Feature/Modules/Produccion/GestionOperariosServiceTest.php::test_updates_an_operario` |
| **Cobertura automatizada** | completa — Actualiza especialidad y audita. |

#### CP-PROD-26-E1 — Excepción del paso 7 de CU-PROD-26

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-26` Modificación de Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El operario existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios existentes.<br>3. El usuario selecciona un operario y elige la opción "Modificar".<br>4. El sistema carga los datos del operario en el formulario para su edición.<br>5. El usuario modifica los campos deseados (nombre, apellido o especialidad).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si los datos obligatorios quedan incompletos, el sistema detiene el guardado e indica los campos faltantes. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Reglas required en UpdateOperarioRequest.php:41 sin test de datos incompletos. |

### CU-PROD-27 — Listado de Operarios

#### CP-PROD-27-N — Secuencia normal de CU-PROD-27

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-27` Listado de Operarios |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios, mostrando para cada uno su nombre, apellido y especialidad. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de operarios. |
| **Automatización** | `tests/Feature/Modules/Produccion/OperarioControllerTest.php::test_a_supervisor_can_list_operarios`<br>`resources/js/Pages/Produccion/Operarios/Index.test.ts › Produccion Operarios page › renders the operarios` |
| **Cobertura automatizada** | completa — Listado muestra nombre, apellido y especialidad. |

#### CP-PROD-27-E1 — Excepción del paso 2 de CU-PROD-27

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-27` Listado de Operarios |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen operarios registrados, el sistema muestra el mensaje "No hay operarios registrados". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Operarios/Index.vue:244 muestra 'No hay operarios registrados.' sin test. |

### CU-PROD-28 — Buscar Operario

#### CP-PROD-28-N — Secuencia normal de CU-PROD-28

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-28` Buscar Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. nombre o especialidad).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra los operarios y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza los operarios que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionOperariosServiceTest.php::test_lists_and_searches_operarios`<br>`resources/js/Pages/Produccion/Operarios/Index.test.ts › Produccion Operarios page › applies the search through the router` |
| **Cobertura automatizada** | completa — Filtra por especialidad/nombre. |

#### CP-PROD-28-E1 — Excepción del paso 5 de CU-PROD-28

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-28` Buscar Operario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de operarios.<br>2. El sistema despliega el listado de operarios y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. nombre o especialidad).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen operarios que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron operarios para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No existe el mensaje 'No se encontraron operarios para el criterio especificado'; solo el vacío genérico. |

### CU-PROD-29 — Agregar Insumo a la Receta

#### CP-PROD-29-N — Secuencia normal de CU-PROD-29

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-29` Agregar Insumo a la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto es de origen "Fabricado" y existe al menos un insumo activo (Materia Prima o Insumo Consumible) en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto (componentes y cantidades) y el listado de insumos disponibles.<br>3. El usuario selecciona un insumo del catálogo e ingresa la cantidad requerida por unidad de producto.<br>4. El usuario confirma la operación.<br>5. El sistema valida los datos y agrega el insumo a la receta (creándola implícitamente si es el primer componente).<br>6. El sistema informa al usuario que el insumo fue agregado con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El insumo queda agregado a la receta del producto con su cantidad por unidad, lista para alimentar el cálculo de reservas y consumo de stock de las órdenes de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_a_supervisor_can_add_a_componente`<br>`tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_agrega_componente_a_la_receta_y_audita` |
| **Cobertura automatizada** | completa — Agrega componente (crea receta si hace falta) y audita. |

#### CP-PROD-29-E1 — Excepción del paso 5 de CU-PROD-29

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-29` Agregar Insumo a la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto es de origen "Fabricado" y existe al menos un insumo activo (Materia Prima o Insumo Consumible) en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto (componentes y cantidades) y el listado de insumos disponibles.<br>3. El usuario selecciona un insumo del catálogo e ingresa la cantidad requerida por unidad de producto.<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el producto no es de origen "Fabricado", el sistema bloquea la operación: solo los productos fabricados tienen receta. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_rechaza_producto_que_no_es_fabricado` |
| **Cobertura automatizada** | completa — Producto de origen Tercero: ValidationException. |

#### CP-PROD-29-E2 — Excepción del paso 5 de CU-PROD-29

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-29` Agregar Insumo a la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto es de origen "Fabricado" y existe al menos un insumo activo (Materia Prima o Insumo Consumible) en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto (componentes y cantidades) y el listado de insumos disponibles.<br>3. El usuario selecciona un insumo del catálogo e ingresa la cantidad requerida por unidad de producto.<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el insumo seleccionado no es Materia Prima o Insumo Consumible, o está inactivo, el sistema rechaza la operación. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_rechaza_insumo_que_no_es_materia_prima_ni_insumo_consumible`<br>`tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_rechaza_insumo_inactivo` |
| **Cobertura automatizada** | completa — Insumo de tipo inválido o inactivo rechazado. |

#### CP-PROD-29-E3 — Excepción del paso 5 de CU-PROD-29

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-29` Agregar Insumo a la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto es de origen "Fabricado" y existe al menos un insumo activo (Materia Prima o Insumo Consumible) en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto (componentes y cantidades) y el listado de insumos disponibles.<br>3. El usuario selecciona un insumo del catálogo e ingresa la cantidad requerida por unidad de producto.<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la cantidad es cero o negativa, el sistema rechaza el guardado y solicita un valor válido. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_cantidad_zero_returns_validation_error`<br>`tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_rechaza_cantidad_menor_o_igual_a_cero` |
| **Cobertura automatizada** | completa — Cantidad 0: error 'cantidad' y no se crea componente. |

#### CP-PROD-29-E4 — Excepción del paso 5 de CU-PROD-29

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-29` Agregar Insumo a la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El producto es de origen "Fabricado" y existe al menos un insumo activo (Materia Prima o Insumo Consumible) en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto (componentes y cantidades) y el listado de insumos disponibles.<br>3. El usuario selecciona un insumo del catálogo e ingresa la cantidad requerida por unidad de producto.<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el insumo ya está en la receta del producto, el sistema bloquea la operación e informa que ya forma parte de la lista de materiales. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_rechaza_duplicado_en_la_receta` |
| **Cobertura automatizada** | completa — Duplicado: error 'Ese insumo ya está en la receta.' |

### CU-PROD-30 — Modificar Cantidad de Insumo de la Receta

#### CP-PROD-30-N — Secuencia normal de CU-PROD-30

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-30` Modificar Cantidad de Insumo de la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El insumo ya forma parte de la receta del producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto con sus insumos y cantidades.<br>3. El usuario modifica la cantidad de un insumo y confirma la operación.<br>4. El sistema valida los datos y actualiza la cantidad del componente.<br>5. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La cantidad del insumo en la receta queda actualizada. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_a_supervisor_can_update_a_componente`<br>`tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_updates_the_quantity_of_a_recipe_component` |
| **Cobertura automatizada** | completa — Actualiza la cantidad del componente. |

#### CP-PROD-30-E1 — Excepción del paso 4 de CU-PROD-30

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-30` Modificar Cantidad de Insumo de la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El insumo ya forma parte de la receta del producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto con sus insumos y cantidades.<br>3. El usuario modifica la cantidad de un insumo y confirma la operación.<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si la cantidad es cero o negativa, el sistema rechaza el guardado y solicita un valor válido. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — UpdateComponenteDeRecetaRequest.php:21 (gt:0) sin test de actualización con cantidad cero/negativa; el test de cero es solo de alta. |

#### CP-PROD-30-E2 — Excepción del paso 4 de CU-PROD-30

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-30` Modificar Cantidad de Insumo de la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El insumo ya forma parte de la receta del producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto con sus insumos y cantidades.<br>3. El usuario modifica la cantidad de un insumo y confirma la operación.<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el producto tiene órdenes de producción activas (no Cerrada ni Anulada), el sistema bloquea la modificación e informa que no se puede cambiar la receta. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_blocks_updating_the_recipe_when_the_product_has_active_orders` |
| **Cobertura automatizada** | completa — Con OP activas bloquea (error 'cantidad'); el test usa estado literal 'Pendiente de asignación'. |

### CU-PROD-31 — Quitar Insumo de la Receta

#### CP-PROD-31-N — Secuencia normal de CU-PROD-31

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-31` Quitar Insumo de la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El insumo forma parte de la receta del producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto con sus insumos y cantidades.<br>3. El usuario selecciona un insumo y elige la opción "Quitar".<br>4. El usuario confirma la operación.<br>5. El sistema quita el insumo de la receta e informa el éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El insumo queda quitado de la receta del producto. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_a_supervisor_can_remove_a_componente`<br>`tests/Feature/Modules/Produccion/GestionRecetasServiceTest.php::test_quita_componente_de_la_receta_y_audita` |
| **Cobertura automatizada** | completa — Quita el componente y audita. |

#### CP-PROD-31-E1 — Excepción del paso 5 de CU-PROD-31

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-31` Quitar Insumo de la Receta |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El insumo forma parte de la receta del producto. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta actual del producto con sus insumos y cantidades.<br>3. El usuario selecciona un insumo y elige la opción "Quitar".<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el insumo no pertenece a la receta del producto, el sistema rechaza la operación. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_a_componente_from_another_product_cannot_be_removed` |
| **Cobertura automatizada** | completa — Componente de otro producto: 404 y no se elimina. |

### CU-PROD-32 — Ver Receta del Producto

#### CP-PROD-32-N — Secuencia normal de CU-PROD-32

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-32` Ver Receta del Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. El sistema muestra la receta del producto: sus insumos, la cantidad por unidad y la unidad de medida de cada uno, junto con el listado de insumos disponibles para agregar. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza la receta del producto. |
| **Automatización** | `tests/Feature/Modules/Produccion/RecetaControllerTest.php::test_show_includes_receta_payload`<br>`resources/js/Pages/Produccion/HojaDeRuta/Detalle.test.ts › Produccion Hoja de Ruta detail page › renders the recipe section with components and available supplies` |
| **Cobertura automatizada** | completa — Muestra insumos, cantidad, unidad y disponibles. |

#### CP-PROD-32-E1 — Excepción del paso 2 de CU-PROD-32

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-32` Ver Receta del Producto |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la hoja de ruta del producto terminado.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el producto no tiene receta definida, el sistema muestra la receta vacía con la leyenda "El producto no tiene receta". |
| **Automatización** | `resources/js/Pages/Produccion/HojaDeRuta/Detalle.test.ts › Produccion Hoja de Ruta detail page › renders the empty recipe state when there are no components` |
| **Cobertura automatizada** | completa — Receta vacía; el texto real es 'Este producto no tiene receta definida.' (difiere levemente del CU). |

### CU-PROD-33 — Posponer Orden de Producción

#### CP-PROD-33-N — Secuencia normal de CU-PROD-33

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-33` Posponer Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente", "Pendiente por Insumos", "Asignada" o "En Curso". |
| **Pasos (Cuando)** | 1. El usuario selecciona una orden y solicita la opción "Posponer".<br>2. El sistema solicita la fecha prevista de reanudación, el motivo y si se liberan las reservas lógicas.<br>3. El usuario confirma la operación.<br>4. El sistema cambia el estado de la orden a "Pospuesta", registra la fecha prevista de inicio y, si se indicó, libera las reservas lógicas.<br>5. El sistema informa al usuario que la orden fue pospuesta. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda en estado "Pospuesta" y el cronograma la proyecta a partir de su nueva fecha prevista de inicio. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_postpone_an_order`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_postpones_order_releasing_reservations`<br>`resources/js/Pages/Produccion/OrdenesDeProduccion/Index.test.ts › Produccion OrdenesDeProduccion page › opens the posponer drawer and posts the payload` |
| **Cobertura automatizada** | completa — Pasa a Pospuesta con fecha prevista y libera reservas si se indica. |

#### CP-PROD-33-E1 — Excepción del paso 4 de CU-PROD-33

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-33` Posponer Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pendiente", "Pendiente por Insumos", "Asignada" o "En Curso". |
| **Pasos (Cuando)** | 1. El usuario selecciona una orden y solicita la opción "Posponer".<br>2. El sistema solicita la fecha prevista de reanudación, el motivo y si se liberan las reservas lógicas.<br>3. El usuario confirma la operación.<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la orden se encuentra en un estado no posponible (Cerrada o Anulada), el sistema bloquea la operación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_rejects_postpone_invalid_state` |
| **Cobertura automatizada** | completa — Orden Cerrada no es posponible: ValidationException. |

### CU-PROD-34 — Reanudar Orden de Producción

#### CP-PROD-34-N — Secuencia normal de CU-PROD-34

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-34` Reanudar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pospuesta". |
| **Pasos (Cuando)** | 1. El usuario selecciona una orden en estado "Pospuesta" y solicita la opción "Reanudar".<br>2. El sistema recalcula las necesidades de insumos según la receta del producto y verifica la cobertura de stock.<br>3. Si el stock alcanza, el sistema repone la orden a su estado previo (Pendiente, Pendiente por Insumos o Asignada) y la devuelve al cronograma.<br>4. El sistema informa al usuario que la orden fue reanudada. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Producción queda reincorporada al flujo productivo y al cronograma. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_a_supervisor_can_resume_an_order`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_resumes_released_reservations_with_stock`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_resumes_without_production_to_assigned` |
| **Cobertura automatizada** | completa — Repone estado previo (En Curso/Asignada/Pendiente) con stock suficiente. |

#### CP-PROD-34-E1 — Excepción del paso 3 de CU-PROD-34

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-34` Reanudar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pospuesta". |
| **Pasos (Cuando)** | 1. El usuario selecciona una orden en estado "Pospuesta" y solicita la opción "Reanudar".<br>2. El sistema recalcula las necesidades de insumos según la receta del producto y verifica la cobertura de stock.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el stock no alcanza para cubrir las necesidades, el sistema deja la orden en estado "Pendiente por Insumos" e informa los faltantes. |
| **Automatización** | `tests/Feature/Modules/Produccion/OrdenDeProduccionControllerTest.php::test_resume_without_stock_returns_insumos_error`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_resumes_released_reservations_without_stock`<br>`tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_resume_summary_names_the_supplies_that_fall_short` |
| **Cobertura automatizada** | completa — Sin stock queda Pendiente por Insumos e informa faltantes. |

#### CP-PROD-34-E2 — Excepción del paso 2 de CU-PROD-34

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-PROD-34` Reanudar Orden de Producción |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La Orden de Producción se encuentra en estado "Pospuesta". |
| **Pasos (Cuando)** | 1. El usuario selecciona una orden en estado "Pospuesta" y solicita la opción "Reanudar".<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la orden no se encuentra en estado "Pospuesta", el sistema bloquea la operación e informa que solo puede reanudarse una orden pospuesta. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionCierreServiceTest.php::test_rejects_resume_when_not_postponed` |
| **Cobertura automatizada** | completa — Orden no pospuesta: ValidationException. |
