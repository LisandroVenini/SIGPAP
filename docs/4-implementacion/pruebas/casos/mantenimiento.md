# Casos de prueba — Mantenimiento

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Media · **CU:** 11 · **Casos:** 11 (11 de secuencia normal, 0 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-MANT-01-N](#cp-mant-01-n) | `CU-MANT-01` | Normal | completa |
| [CP-MANT-02-N](#cp-mant-02-n) | `CU-MANT-02` | Normal | completa |
| [CP-MANT-03-N](#cp-mant-03-n) | `CU-MANT-03` | Normal | completa |
| [CP-MANT-04-N](#cp-mant-04-n) | `CU-MANT-04` | Normal | parcial |
| [CP-MANT-05-N](#cp-mant-05-n) | `CU-MANT-05` | Normal | completa |
| [CP-MANT-06-N](#cp-mant-06-n) | `CU-MANT-06` | Normal | completa |
| [CP-MANT-07-N](#cp-mant-07-n) | `CU-MANT-07` | Normal | parcial |
| [CP-MANT-08-N](#cp-mant-08-n) | `CU-MANT-08` | Normal | completa |
| [CP-MANT-09-N](#cp-mant-09-n) | `CU-MANT-09` | Normal | completa |
| [CP-MANT-10-N](#cp-mant-10-n) | `CU-MANT-10` | Normal | completa |
| [CP-MANT-11-N](#cp-mant-11-n) | `CU-MANT-11` | Normal | completa |

## Casos de aceptación y E2E

### CU-MANT-01 — Alta de Maquinaria

#### CP-MANT-01-N — Secuencia normal de CU-MANT-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-01` Alta de Maquinaria |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de maquinarias.<br>2. El sistema despliega el listado de maquinarias existentes.<br>3. El usuario selecciona la opción "Registrar nueva maquinaria".<br>4. El usuario ingresa los datos de la maquinaria: nombre y tipo.<br>5. El usuario confirma la operación.<br>6. El sistema valida los datos y registra la nueva maquinaria con desgaste acumulado inicial en cero.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La maquinaria queda registrada y disponible para ser asignada a las etapas de las órdenes de producción (CU-PROD-11). |
| **Automatización** | `tests/Feature/Modules/Produccion/MaquinariaControllerTest.php::test_a_supervisor_can_create_a_machine`<br>`tests/Feature/Modules/Produccion/GestionMaquinariasServiceTest.php::test_creates_a_machine_with_fixed_state_and_audit`<br>`resources/js/Pages/Produccion/Maquinarias/Index.test.ts › Produccion Maquinarias page › opens the create drawer and posts a new machine` |
| **Cobertura automatizada** | completa — Alta por HTTP, desgaste inicial 0 y estado Disponible en BD, auditoria, y formulario Vue que hace POST. |

### CU-MANT-02 — Baja de Maquinaria

#### CP-MANT-02-N — Secuencia normal de CU-MANT-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-02` Baja de Maquinaria |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La maquinaria existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de maquinarias.<br>2. El sistema despliega el listado de maquinarias existentes.<br>3. El usuario selecciona una maquinaria y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema verifica que la maquinaria no esté asignada a órdenes de producción en curso y procede con la baja.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La maquinaria queda dada de baja y ya no puede asignarse a nuevas órdenes. |
| **Automatización** | `tests/Feature/Modules/Produccion/MaquinariaControllerTest.php::test_a_supervisor_can_delete_an_unrestricted_machine`<br>`tests/Feature/Modules/Produccion/GestionMaquinariasServiceTest.php::test_blocks_deleting_a_machine_assigned_to_an_in_progress_order`<br>`resources/js/Pages/Produccion/Maquinarias/Index.test.ts › Produccion Maquinarias page › deletes a machine after confirming` |
| **Cobertura automatizada** | completa — Baja (eliminacion) con confirmacion en UI, verificacion de no asignacion a ordenes en curso (bloqueo cubierto) y registro eliminado. Tambien bloquea con planes e intervenciones. |

### CU-MANT-03 — Modificación de Maquinaria

#### CP-MANT-03-N — Secuencia normal de CU-MANT-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-03` Modificación de Maquinaria |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La maquinaria existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de maquinarias.<br>2. El sistema despliega el listado de maquinarias existentes.<br>3. El usuario selecciona una maquinaria y elige la opción "Modificar".<br>4. El sistema carga los datos de la maquinaria en el formulario para su edición.<br>5. El usuario modifica los campos deseados (nombre o tipo).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La maquinaria queda actualizada con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Produccion/MaquinariaControllerTest.php::test_a_supervisor_can_update_a_machine`<br>`tests/Feature/Modules/Produccion/GestionMaquinariasServiceTest.php::test_updates_only_name_and_type`<br>`resources/js/Pages/Produccion/Maquinarias/Index.test.ts › Produccion Maquinarias page › opens the edit drawer and puts the changes` |
| **Cobertura automatizada** | completa — Modificacion de nombre y tipo por HTTP con persistencia, solo esos campos en el service, y drawer de edicion Vue con PUT. |

### CU-MANT-04 — Listado de Maquinarias

#### CP-MANT-04-N — Secuencia normal de CU-MANT-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-04` Listado de Maquinarias |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de maquinarias.<br>2. El sistema despliega el listado de maquinarias, mostrando para cada una su nombre, tipo, desgaste acumulado y umbral crítico. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de maquinarias con su estado de desgaste. |
| **Automatización** | `tests/Feature/Modules/Produccion/MaquinariaControllerTest.php::test_a_supervisor_can_list_machines`<br>`resources/js/Pages/Produccion/Maquinarias/Index.test.ts › Produccion Maquinarias page › renders the machines` |
| **Cobertura automatizada** | parcial — Listado muestra nombre, tipo, estado y desgaste acumulado (12.5). El umbral critico NO se muestra en el listado de maquinarias (sin 'umbral' en resources/js/Pages/Produccion/Maquinarias/Index.vue ni MaquinariaController); el umbral esta en la pantalla de planes de mantenimiento. |

### CU-MANT-05 — Buscar Maquinaria

#### CP-MANT-05-N — Secuencia normal de CU-MANT-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-05` Buscar Maquinaria |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de maquinarias.<br>2. El sistema despliega el listado de maquinarias y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. nombre o tipo).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las maquinarias y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las maquinarias que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionMaquinariasServiceTest.php::test_lists_and_searches_machines`<br>`resources/js/Pages/Produccion/Maquinarias/Index.test.ts › Produccion Maquinarias page › applies the search through the router` |
| **Cobertura automatizada** | completa — Busqueda por texto (case-insensitive, por nombre) filtra resultados en el service; la UI envia la busqueda por router.get. |

### CU-MANT-06 — Alta de Plan de Mantenimiento

#### CP-MANT-06-N — Secuencia normal de CU-MANT-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-06` Alta de Plan de Mantenimiento |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. La maquinaria a la que aplicará el plan existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planes de mantenimiento.<br>2. El sistema despliega el listado de planes existentes.<br>3. El usuario selecciona la opción "Crear nuevo plan".<br>4. El usuario selecciona la maquinaria, el umbral de uso que dispara el mantenimiento y una descripción de la intervención preventiva.<br>5. El usuario confirma la operación.<br>6. El sistema valida los datos y registra el plan de mantenimiento.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El plan de mantenimiento queda registrado y activo para disparar el bloqueo preventivo de la maquinaria al alcanzar el umbral. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanDeMantenimientoControllerTest.php::test_supervisor_can_create_a_plan`<br>`tests/Feature/Modules/Produccion/GestionPlanesDeMantenimientoServiceTest.php::test_creates_a_maintenance_plan`<br>`resources/js/Pages/Produccion/Mantenimiento/Index.test.ts › Produccion Mantenimiento page › opens the plan create drawer and posts a new plan` |
| **Cobertura automatizada** | completa — Alta de plan (maquinaria, umbral, descripcion) con mensaje de exito 'Plan de mantenimiento creado.' y persistencia; UI hace POST. Bloqueo preventivo al alcanzar umbral: GestionMantenimientosServiceTest::test_evaluar_bloqueo_blocks_machine_when_wear_reaches_threshold. |

### CU-MANT-07 — Baja de Plan de Mantenimiento

#### CP-MANT-07-N — Secuencia normal de CU-MANT-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-07` Baja de Plan de Mantenimiento |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El plan existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planes de mantenimiento.<br>2. El sistema despliega el listado de planes existentes.<br>3. El usuario selecciona un plan y elige la opción "Dar de baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema procede con la baja del plan.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El plan de mantenimiento queda dado de baja y deja de disparar bloqueos preventivos. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanDeMantenimientoControllerTest.php::test_supervisor_can_delete_a_plan`<br>`tests/Feature/Modules/Produccion/GestionPlanesDeMantenimientoServiceTest.php::test_deletes_plan_for_available_machine` |
| **Cobertura automatizada** | parcial — Baja del plan con mensaje 'Plan de mantenimiento eliminado.' y registro borrado. No hay test Vue de confirmacion de baja de plan (solo hay para intervenciones: 'deletes an intervention after confirming'); la UI de baja de plan no esta cubierta. |

### CU-MANT-08 — Modificación de Plan de Mantenimiento

#### CP-MANT-08-N — Secuencia normal de CU-MANT-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-08` Modificación de Plan de Mantenimiento |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. El plan existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planes de mantenimiento.<br>2. El sistema despliega el listado de planes existentes.<br>3. El usuario selecciona un plan y elige la opción "Modificar".<br>4. El sistema carga los datos del plan en el formulario para su edición.<br>5. El usuario modifica los campos deseados (umbral de uso o descripción).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El plan de mantenimiento queda actualizado con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanDeMantenimientoControllerTest.php::test_supervisor_can_update_a_plan`<br>`tests/Feature/Modules/Produccion/GestionPlanesDeMantenimientoServiceTest.php::test_updates_a_maintenance_plan`<br>`resources/js/Pages/Produccion/Mantenimiento/Index.test.ts › Produccion Mantenimiento page › opens the plan edit drawer and puts the changes` |
| **Cobertura automatizada** | completa — Modificacion de umbral y descripcion con mensaje de exito y persistencia; drawer de edicion Vue con PUT. |

### CU-MANT-09 — Listado de Planes de Mantenimiento

#### CP-MANT-09-N — Secuencia normal de CU-MANT-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-09` Listado de Planes de Mantenimiento |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planes de mantenimiento.<br>2. El sistema despliega el listado de planes, mostrando para cada uno su maquinaria, umbral de uso y descripción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de planes de mantenimiento. |
| **Automatización** | `tests/Feature/Modules/Produccion/PlanDeMantenimientoControllerTest.php::test_supervisor_can_list_plans`<br>`resources/js/Pages/Produccion/Mantenimiento/Index.test.ts › Produccion Mantenimiento page › renders the maintenance plans` |
| **Cobertura automatizada** | completa — Listado de planes con maquinaria, umbral (1200) y descripcion renderizados; backend entrega planes.data, maquinarias y filtros. |

### CU-MANT-10 — Buscar Plan de Mantenimiento

#### CP-MANT-10-N — Secuencia normal de CU-MANT-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-10` Buscar Plan de Mantenimiento |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Supervisor de Producción. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de planes de mantenimiento.<br>2. El sistema despliega el listado de planes y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. maquinaria asociada).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra los planes y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza los planes que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Produccion/GestionPlanesDeMantenimientoServiceTest.php::test_lists_and_searches_plans_ordered_by_machine_name`<br>`resources/js/Pages/Produccion/Mantenimiento/Index.test.ts › Produccion Mantenimiento page › applies the search through the router` |
| **Cobertura automatizada** | completa — Busqueda de planes por nombre de maquinaria filtra y ordena; la UI envia el criterio por router.get. |

### CU-MANT-11 — Registrar Mantenimiento

#### CP-MANT-11-N — Secuencia normal de CU-MANT-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-MANT-11` Registrar Mantenimiento |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | La maquinaria se encuentra bloqueada por alcanzar su umbral de desgaste, o el mantenimiento se realiza de forma programada. |
| **Pasos (Cuando)** | 1. El usuario selecciona una maquinaria bloqueada (o programada) y solicita "Registrar Mantenimiento".<br>2. El sistema muestra los datos de la maquinaria y el plan de mantenimiento aplicable.<br>3. El usuario ingresa los datos de la intervención: fecha, tipo de mantenimiento y observaciones.<br>4. El usuario confirma la operación.<br>5. El sistema registra la intervención y reinicia el desgaste acumulado de la maquinaria a cero.<br>6. El sistema desbloquea la maquinaria y la deja disponible para su asignación.<br>7. El sistema informa al usuario que el mantenimiento se registró con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La maquinaria queda con su desgaste reiniciado y habilitada para volver a operar en las órdenes de producción. |
| **Automatización** | `tests/Feature/Modules/Produccion/IntervencionDeMantenimientoControllerTest.php::test_supervisor_can_register_an_intervention`<br>`tests/Feature/Modules/Produccion/GestionMantenimientosServiceTest.php::test_registers_intervention_and_resets_wear_and_unblocks_machine`<br>`resources/js/Pages/Produccion/Mantenimiento/Index.test.ts › Produccion Mantenimiento page › opens the intervention drawer and posts the intervention`<br>`tests/e2e/e2e-03-intervencion-mantenimiento.spec.ts › una intervención libera la máquina bloqueada y deja su desgaste en 0` |
| **Cobertura automatizada** | completa — Registro de intervencion (fecha, tipo, responsable, observaciones) con desgaste en 0, estado Disponible, mensaje 'Intervencion registrada.' y auditoria; UI envia el POST. |
