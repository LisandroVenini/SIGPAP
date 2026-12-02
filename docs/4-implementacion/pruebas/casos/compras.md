# Casos de prueba — Compras

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Alta · **CU:** 20 · **Casos:** 46 (20 de secuencia normal, 26 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-COM-01-N](#cp-com-01-n) | `CU-COM-01` | Normal | completa |
| [CP-COM-01-E1](#cp-com-01-e1) | `CU-COM-01` | Excepción (paso 6) | completa |
| [CP-COM-02-N](#cp-com-02-n) | `CU-COM-02` | Normal | completa |
| [CP-COM-02-E1](#cp-com-02-e1) | `CU-COM-02` | Excepción (paso 6) | completa |
| [CP-COM-03-N](#cp-com-03-n) | `CU-COM-03` | Normal | completa |
| [CP-COM-03-E1](#cp-com-03-e1) | `CU-COM-03` | Excepción (paso 7) | parcial |
| [CP-COM-04-N](#cp-com-04-n) | `CU-COM-04` | Normal | completa |
| [CP-COM-04-E1](#cp-com-04-e1) | `CU-COM-04` | Excepción (paso 2) | ninguna |
| [CP-COM-05-N](#cp-com-05-n) | `CU-COM-05` | Normal | completa |
| [CP-COM-05-E1](#cp-com-05-e1) | `CU-COM-05` | Excepción (paso 5) | ninguna |
| [CP-COM-06-N](#cp-com-06-n) | `CU-COM-06` | Normal | completa |
| [CP-COM-06-E1](#cp-com-06-e1) | `CU-COM-06` | Excepción (paso 3) | completa |
| [CP-COM-06-E2](#cp-com-06-e2) | `CU-COM-06` | Excepción (paso 5) | parcial |
| [CP-COM-07-N](#cp-com-07-n) | `CU-COM-07` | Normal | parcial |
| [CP-COM-07-E1](#cp-com-07-e1) | `CU-COM-07` | Excepción (paso 6) | completa |
| [CP-COM-08-N](#cp-com-08-n) | `CU-COM-08` | Normal | completa |
| [CP-COM-08-E1](#cp-com-08-e1) | `CU-COM-08` | Excepción (paso 7) | completa |
| [CP-COM-09-N](#cp-com-09-n) | `CU-COM-09` | Normal | completa |
| [CP-COM-09-E1](#cp-com-09-e1) | `CU-COM-09` | Excepción (paso 2) | ninguna |
| [CP-COM-10-N](#cp-com-10-n) | `CU-COM-10` | Normal | completa |
| [CP-COM-10-E1](#cp-com-10-e1) | `CU-COM-10` | Excepción (paso 5) | ninguna |
| [CP-COM-11-N](#cp-com-11-n) | `CU-COM-11` | Normal | completa |
| [CP-COM-11-E1](#cp-com-11-e1) | `CU-COM-11` | Excepción (paso 1) | ninguna |
| [CP-COM-11-E2](#cp-com-11-e2) | `CU-COM-11` | Excepción (paso 1) | ninguna |
| [CP-COM-11-E3](#cp-com-11-e3) | `CU-COM-11` | Excepción (paso 3) | completa |
| [CP-COM-12-N](#cp-com-12-n) | `CU-COM-12` | Normal | parcial |
| [CP-COM-12-E1](#cp-com-12-e1) | `CU-COM-12` | Excepción (paso 6) | completa |
| [CP-COM-13-N](#cp-com-13-n) | `CU-COM-13` | Normal | completa |
| [CP-COM-13-E1](#cp-com-13-e1) | `CU-COM-13` | Excepción (paso 7) | completa |
| [CP-COM-14-N](#cp-com-14-n) | `CU-COM-14` | Normal | parcial |
| [CP-COM-14-E1](#cp-com-14-e1) | `CU-COM-14` | Excepción (paso 2) | ninguna |
| [CP-COM-15-N](#cp-com-15-n) | `CU-COM-15` | Normal | completa |
| [CP-COM-15-E1](#cp-com-15-e1) | `CU-COM-15` | Excepción (paso 5) | ninguna |
| [CP-COM-16-N](#cp-com-16-n) | `CU-COM-16` | Normal | parcial |
| [CP-COM-16-E1](#cp-com-16-e1) | `CU-COM-16` | Excepción (paso 2) | parcial |
| [CP-COM-16-E2](#cp-com-16-e2) | `CU-COM-16` | Excepción (paso 4) | completa |
| [CP-COM-17-N](#cp-com-17-n) | `CU-COM-17` | Normal | completa |
| [CP-COM-17-E1](#cp-com-17-e1) | `CU-COM-17` | Excepción (paso 3) | parcial |
| [CP-COM-18-N](#cp-com-18-n) | `CU-COM-18` | Normal | parcial |
| [CP-COM-18-E1](#cp-com-18-e1) | `CU-COM-18` | Excepción (paso 2) | parcial |
| [CP-COM-19-N](#cp-com-19-n) | `CU-COM-19` | Normal | parcial |
| [CP-COM-19-E1](#cp-com-19-e1) | `CU-COM-19` | Excepción (paso 2) | parcial |
| [CP-COM-19-E2](#cp-com-19-e2) | `CU-COM-19` | Excepción (paso 3) | completa |
| [CP-COM-20-N](#cp-com-20-n) | `CU-COM-20` | Normal | completa |
| [CP-COM-20-E1](#cp-com-20-e1) | `CU-COM-20` | Excepción (paso 3) | parcial |
| [CP-COM-20-E2](#cp-com-20-e2) | `CU-COM-20` | Excepción (paso 3) | completa |

## Casos de aceptación y E2E

### CU-COM-01 — Alta de Proveedor

#### CP-COM-01-N — Secuencia normal de CU-COM-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-01` Alta de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona la opción "Registrar nuevo proveedor".<br>4. El usuario ingresa los datos del proveedor: Razón Social, CUIT, Email y Teléfono.<br>5. El usuario confirma la operación de guardado.<br>6. El sistema valida que el CUIT no esté duplicado y que el formato del correo electrónico sea válido.<br>7. El sistema informa que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El proveedor queda habilitado para ser incluido en futuras Solicitudes de Cotización y Órdenes de Compra. |
| **Automatización** | `tests/Feature/Modules/Compras/ProveedorControllerTest.php::test_a_purchasing_manager_can_create_a_supplier`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_creates_a_supplier_as_active_and_audits_it`<br>`resources/js/Pages/Compras/Proveedores/Index.test.ts › Compras Proveedores page › opens the create drawer and posts a new supplier` |
| **Cobertura automatizada** | completa — Alta por HTTP: redirige al listado con mensaje de éxito y persiste proveedor Activo con los 4 datos; el servicio audita. La validación de formato de email no tiene test propio. |

#### CP-COM-01-E1 — Excepción del paso 6 de CU-COM-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-01` Alta de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona la opción "Registrar nuevo proveedor".<br>4. El usuario ingresa los datos del proveedor: Razón Social, CUIT, Email y Teléfono.<br>5. El usuario confirma la operación de guardado.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el sistema detecta que el CUIT o el Email ya existen en otro registro, bloquea el guardado e informa del conflicto al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/ProveedorControllerTest.php::test_a_duplicate_cuit_is_rejected_by_the_request`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_rejects_a_duplicate_cuit`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_rejects_a_duplicate_email_on_create` |
| **Cobertura automatizada** | completa — CUIT y email duplicados rechazados con error por campo y sin crear registro. |

### CU-COM-02 — Baja de Proveedor

#### CP-COM-02-N — Secuencia normal de CU-COM-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-02` Baja de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. El proveedor existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona un proveedor y elige la opción "Dar de Baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema inactiva al proveedor (baja lógica), impidiendo futuras comunicaciones pero manteniendo el historial intacto.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El proveedor queda inactivo y deja de poder participar en nuevas licitaciones, conservando su historial. |
| **Automatización** | `tests/Feature/Modules/Compras/ProveedorControllerTest.php::test_a_purchasing_manager_can_deactivate_a_supplier`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_deactivates_a_supplier_and_audits_it`<br>`resources/js/Pages/Compras/Proveedores/Index.test.ts › Compras Proveedores page › deactivates a supplier after confirming` |
| **Cobertura automatizada** | completa — Baja lógica a estado Inactivo con mensaje de éxito, auditoría y confirmación en UI. El historial intacto no se asserta explícitamente (solo cambia estado). |

#### CP-COM-02-E1 — Excepción del paso 6 de CU-COM-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-02` Baja de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. El proveedor existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona un proveedor y elige la opción "Dar de Baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el proveedor tiene una Solicitud de Cotización u Orden de Compra en curso, el sistema bloquea la baja e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_does_not_deactivate_a_supplier_with_pending_purchase_orders`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_does_not_deactivate_a_supplier_with_quote_requests_in_progress`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_deactivates_a_supplier_with_only_closed_operations` |
| **Cobertura automatizada** | completa — Bloqueo con error 'proveedor' si hay OC o solicitud en curso; el estado sigue Activo. Solo a nivel servicio (sin test HTTP del bloqueo). |

### CU-COM-03 — Modificación de Proveedor

#### CP-COM-03-N — Secuencia normal de CU-COM-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-03` Modificación de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. El proveedor existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona un proveedor y elige la opción "Modificar".<br>4. El sistema carga los datos del proveedor en el formulario para su edición.<br>5. El usuario modifica los campos deseados (Razón Social, Email o Teléfono).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El proveedor queda actualizado con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Compras/ProveedorControllerTest.php::test_a_purchasing_manager_can_update_a_supplier_without_changing_the_cuit`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_updates_only_the_allowed_fields_and_ignores_the_cuit`<br>`resources/js/Pages/Compras/Proveedores/Index.test.ts › Compras Proveedores page › opens the edit drawer and puts the changes` |
| **Cobertura automatizada** | completa — Actualiza razón social, email y teléfono; el CUIT no se modifica; mensaje de éxito. |

#### CP-COM-03-E1 — Excepción del paso 7 de CU-COM-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-03` Modificación de Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. El proveedor existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores existentes.<br>3. El usuario selecciona un proveedor y elige la opción "Modificar".<br>4. El sistema carga los datos del proveedor en el formulario para su edición.<br>5. El usuario modifica los campos deseados (Razón Social, Email o Teléfono).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el nuevo CUIT o Email ya existen en otro registro, el sistema bloquea el guardado e informa del conflicto al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_rejects_a_duplicate_email_on_update` |
| **Cobertura automatizada** | parcial — Email duplicado en modificación bloqueado a nivel servicio. El CUIT no es editable (se ignora), así que no hay caso de CUIT duplicado; sin test HTTP. |

### CU-COM-04 — Listado de Proveedores

#### CP-COM-04-N — Secuencia normal de CU-COM-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-04` Listado de Proveedores |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores, mostrando para cada uno su razón social, CUIT, email y estado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de proveedores. |
| **Automatización** | `tests/Feature/Modules/Compras/ProveedorControllerTest.php::test_a_purchasing_manager_can_list_suppliers`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_lists_suppliers_ordered_by_business_name_with_fifteen_per_page`<br>`resources/js/Pages/Compras/Proveedores/Index.test.ts › Compras Proveedores page › renders the suppliers` |
| **Cobertura automatizada** | completa — Listado paginado con razón social, CUIT, email, teléfono y estado. |

#### CP-COM-04-E1 — Excepción del paso 2 de CU-COM-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-04` Listado de Proveedores |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen proveedores registrados, el sistema muestra el mensaje "No hay proveedores registrados". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — El mensaje existe en resources/js/Pages/Compras/Proveedores/Index.vue:303 ('No hay proveedores registrados.') pero ningún test lo verifica. |

### CU-COM-05 — Buscar Proveedor

#### CP-COM-05-N — Secuencia normal de CU-COM-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-05` Buscar Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. razón social o CUIT).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra los proveedores y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza los proveedores que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_searches_suppliers_by_reason_social`<br>`tests/Feature/Modules/Compras/GestionProveedoresServiceTest.php::test_searches_suppliers_by_cuit`<br>`resources/js/Pages/Compras/Proveedores/Index.test.ts › Compras Proveedores page › applies the search through the router` |
| **Cobertura automatizada** | completa — Filtro por razón social, CUIT y email en el servicio; la UI envía la búsqueda por router. |

#### CP-COM-05-E1 — Excepción del paso 5 de CU-COM-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-05` Buscar Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de proveedores.<br>2. El sistema despliega el listado de proveedores y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. razón social o CUIT).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen proveedores que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron proveedores para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No implementado: Proveedores/Index.vue:303 solo tiene 'No hay proveedores registrados.' sin distinguir búsqueda; no existe 'No se encontraron proveedores para el criterio especificado'. |

### CU-COM-06 — Alta de Solicitud de Cotización

#### CP-COM-06-N — Secuencia normal de CU-COM-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-06` Alta de Solicitud de Cotización |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Los artículos a cotizar existen en el catálogo y hay proveedores activos en el sistema. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la gestión de Solicitudes de Cotización.<br>2. El sistema resalta un "Borrador de Solicitud" generado automáticamente por el motor predictivo.<br>3. El usuario selecciona el borrador para revisarlo.<br>4. El sistema muestra los artículos sugeridos, las cantidades y los proveedores preseleccionados.<br>5. El usuario hace clic en "Aprobar y Enviar Solicitud".<br>6. El sistema consolida la solicitud, le asigna una fecha de vencimiento y genera los enlaces web únicos por cada proveedor.<br>7. El sistema envía los correos electrónicos automáticamente e informa del éxito al usuario. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La solicitud de cotización queda enviada y el sistema queda a la espera de las respuestas de los proveedores. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_sends_a_draft`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_it_fires_a_draft_and_sends_the_invitations`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › sends a draft request for quotation`<br>`tests/e2e/e2e-05-licitacion-compra.spec.ts › licitación completa: solicitud, cotizaciones de dos proveedores, adjudicación y orden de compra` |
| **Cobertura automatizada** | completa — Borrador por riesgo (test_creates_a_draft_for_an_article_at_risk) se aprueba y envía: estado Enviada, token único por proveedor y mails enviados. |

#### CP-COM-06-E1 — Excepción del paso 3 de CU-COM-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-06` Alta de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Los artículos a cotizar existen en el catálogo y hay proveedores activos en el sistema. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la gestión de Solicitudes de Cotización.<br>2. El sistema resalta un "Borrador de Solicitud" generado automáticamente por el motor predictivo.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | **(Flujo Manual):** Si el usuario no usa el borrador, selecciona "Crear Solicitud de Cotización", ingresa los artículos, las cantidades, la fecha de vencimiento, elige a los proveedores deseados y confirma el envío. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_create_a_solicitud`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_creates_a_solicitud_with_lines_distinct_tokens_and_mails`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › opens the create drawer and posts a new solicitud` |
| **Cobertura automatizada** | completa — Alta manual con artículos, cantidades, vencimiento y proveedores; tokens distintos y mails. |

#### CP-COM-06-E2 — Excepción del paso 5 de CU-COM-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-06` Alta de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Los artículos a cotizar existen en el catálogo y hay proveedores activos en el sistema. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la gestión de Solicitudes de Cotización.<br>2. El sistema resalta un "Borrador de Solicitud" generado automáticamente por el motor predictivo.<br>3. El usuario selecciona el borrador para revisarlo.<br>4. El sistema muestra los artículos sugeridos, las cantidades y los proveedores preseleccionados.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario no está de acuerdo con el borrador predictivo, puede elegir "Modificar Borrador" (agregando/quitando ítems) antes de aprobarlo, o "Descartar", anulando el procedimiento. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_update_a_solicitud`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › opens the modify drawer and puts the changes` |
| **Cobertura automatizada** | parcial — Modificar cubierto, pero con solicitud Enviada, no con un Borrador. No existe la acción 'Descartar' (sin ruta en app/Modules/Compras/routes/web.php ni en Index.vue). |

### CU-COM-07 — Baja de Solicitud de Cotización

#### CP-COM-07-N — Secuencia normal de CU-COM-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-07` Baja de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La solicitud de cotización existe y no ha sido adjudicada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes existentes.<br>3. El usuario selecciona una solicitud y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. El sistema anula la solicitud e invalida los enlaces enviados a los proveedores.<br>7. El sistema informa al usuario que la anulación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La solicitud de cotización queda anulada y los enlaces de los proveedores dejan de ser válidos. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_annul_a_solicitud`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_annuls_a_solicitud_and_audits_it`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › annuls a solicitud after confirming` |
| **Cobertura automatizada** | parcial — Anulación con motivo, estado Anulada y auditoría cubiertos. No implementado: invalidar los enlaces; GestionCotizacionesService.php:26-30 y :117-151 no verifican el estado, el token sigue válido. |

#### CP-COM-07-E1 — Excepción del paso 6 de CU-COM-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-07` Baja de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La solicitud de cotización existe y no ha sido adjudicada. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes existentes.<br>3. El usuario selecciona una solicitud y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la solicitud ya fue adjudicada o convertida en Orden de Compra, el sistema bloquea la anulación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_blocks_annulment_when_the_solicitud_is_adjudicada`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_blocks_annulment_when_the_solicitud_has_quotes` |
| **Cobertura automatizada** | completa — Anular una solicitud Adjudicada o con cotizaciones lanza error 'estado' y no cambia el estado. No hay test del bloqueo para solicitud convertida en OC por separado. |

### CU-COM-08 — Modificación de Solicitud de Cotización

#### CP-COM-08-N — Secuencia normal de CU-COM-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-08` Modificación de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La solicitud existe y aún no tiene respuestas cargadas por los proveedores. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes existentes.<br>3. El usuario selecciona una solicitud y elige la opción "Modificar".<br>4. El sistema carga los datos de la solicitud en el formulario para su edición.<br>5. El usuario modifica los campos deseados (artículos, cantidades, proveedores o fecha de vencimiento).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La solicitud de cotización queda actualizada con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_update_a_solicitud`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_updates_a_solicitud_replacing_lines_and_providers_and_mails_only_new_ones`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › opens the modify drawer and puts the changes` |
| **Cobertura automatizada** | completa — Modifica artículos, cantidades, proveedores y vencimiento; mail solo a proveedores nuevos; mensaje de éxito y auditoría. |

#### CP-COM-08-E1 — Excepción del paso 7 de CU-COM-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-08` Modificación de Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La solicitud existe y aún no tiene respuestas cargadas por los proveedores. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes existentes.<br>3. El usuario selecciona una solicitud y elige la opción "Modificar".<br>4. El sistema carga los datos de la solicitud en el formulario para su edición.<br>5. El usuario modifica los campos deseados (artículos, cantidades, proveedores o fecha de vencimiento).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la solicitud ya recibió respuestas de proveedores, el sistema bloquea la modificación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_blocks_update_when_the_solicitud_has_cotizaciones`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › disables the modify action when the solicitud already has quotes` |
| **Cobertura automatizada** | completa — Servicio bloquea con error 'solicitud' si hay cotizaciones; la UI deshabilita Modificar. |

### CU-COM-09 — Listado de Solicitudes de Cotización

#### CP-COM-09-N — Secuencia normal de CU-COM-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-09` Listado de Solicitudes de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes, mostrando para cada una su estado, artículos, proveedores y fecha de vencimiento. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de solicitudes de cotización. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_list_solicitudes`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_lists_solicitudes_with_counts_and_fifteen_per_page`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › renders the solicitudes with their counts` |
| **Cobertura automatizada** | completa — Listado con estado, cantidad de artículos y proveedores, fecha de vencimiento y respuestas. |

#### CP-COM-09-E1 — Excepción del paso 2 de CU-COM-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-09` Listado de Solicitudes de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen solicitudes registradas, el sistema muestra el mensaje "No hay solicitudes de cotización registradas". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — El mensaje existe en SolicitudesDeCotizacion/Index.vue:582 ('No hay solicitudes de cotización registradas.') pero ningún test lo verifica. |

### CU-COM-10 — Buscar Solicitud de Cotización

#### CP-COM-10-N — Secuencia normal de CU-COM-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-10` Buscar Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. proveedor o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las solicitudes y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las solicitudes que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Compras/SolicitudDeCotizacionControllerTest.php::test_a_purchasing_manager_can_list_solicitudes_filtered_by_criteria`<br>`tests/Feature/Modules/Compras/GestionSolicitudesDeCotizacionServiceTest.php::test_lists_solicitudes_filtered_by_state_provider_and_date_range`<br>`resources/js/Pages/Compras/SolicitudesDeCotizacion/Index.test.ts › Compras SolicitudesDeCotizacion page › searches by provider, state, and date range` |
| **Cobertura automatizada** | completa — Filtra por proveedor, estado y rango de fechas por HTTP, servicio y UI. |

#### CP-COM-10-E1 — Excepción del paso 5 de CU-COM-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-10` Buscar Solicitud de Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de solicitudes de cotización.<br>2. El sistema despliega el listado de solicitudes y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. proveedor o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen solicitudes que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron solicitudes para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — El mensaje existe en SolicitudesDeCotizacion/Index.vue:581 ('No se encontraron solicitudes para el criterio especificado') pero ningún test lo verifica. |

### CU-COM-11 — Alta de Orden de Compra

#### CP-COM-11-N — Secuencia normal de CU-COM-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-11` Alta de Orden de Compra |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una Solicitud de Cotización con respuestas cargadas por los proveedores, o el usuario decide crear una OC manual. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la gestión de Órdenes de Compra y selecciona una Solicitud de Cotización cerrada.<br>2. El sistema presenta el "Informe Multicriterio", destacando visualmente la oferta ganadora según la fórmula matemática (relación precio / tiempo de entrega / ranking del proveedor).<br>3. El usuario revisa el informe y selecciona "Aprobar Sugerencia y Emitir Orden".<br>4. El sistema genera la Orden de Compra oficial para el proveedor ganador.<br>5. El sistema envía un correo electrónico al proveedor para que confirme la recepción de la orden.<br>6. El sistema actualiza el estado de la OC a "Emitida" e informa el éxito de la operación. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Compra queda en estado "Emitida", a la espera de confirmación por parte del proveedor. |
| **Automatización** | `tests/Feature/Modules/Compras/OrdenDeCompraControllerTest.php::test_a_purchasing_manager_can_emit_an_orden`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_emits_an_orden_from_a_quote_and_adjudicates_the_solicitud`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_mails_the_orden_after_the_transaction`<br>`tests/e2e/e2e-05-licitacion-compra.spec.ts › licitación completa: solicitud, cotizaciones de dos proveedores, adjudicación y orden de compra` |
| **Cobertura automatizada** | completa — Emite OC Emitida para el proveedor de la cotización, adjudica la solicitud, envía el mail con token. El informe multicriterio con oferta recomendada se cubre en test_the_index_includes_the_multicriteria_report_for_solicitudes_with_quotes y en el Vitest 'shows the multicriteria report with the recommended quote highlighted'. |

#### CP-COM-11-E1 — Excepción del paso 1 de CU-COM-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-11` Alta de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una Solicitud de Cotización con respuestas cargadas por los proveedores, o el usuario decide crear una OC manual. |
| **Pasos (Cuando)** | 1. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | **(Flujo Manual):** El usuario selecciona "Crear Orden de Compra", selecciona proveedor, artículos y precios pactados, y emite la orden sin pasar por una licitación previa. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No implementado: el alta de OC exige cotizacion_id (EmitirOrdenRequest.php rules; ordenes-de-compra.store en routes/web.php); no hay flujo manual sin licitación. |

#### CP-COM-11-E2 — Excepción del paso 1 de CU-COM-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-11` Alta de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una Solicitud de Cotización con respuestas cargadas por los proveedores, o el usuario decide crear una OC manual. |
| **Pasos (Cuando)** | 1. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | **(Regla de Cota):** Si el monto total de una OC manual supera la cota máxima de compra directa configurada en los parámetros del sistema, el sistema bloquea la emisión directa y sugiere abrir una licitación (la compra directa queda habilitada solo por debajo de la cota). |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — No implementado: no hay regla de cota de compra directa en app/Modules/Compras (grep 'cota' sin resultados); tampoco existe la OC manual. |

#### CP-COM-11-E3 — Excepción del paso 3 de CU-COM-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-11` Alta de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una Solicitud de Cotización con respuestas cargadas por los proveedores, o el usuario decide crear una OC manual. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la gestión de Órdenes de Compra y selecciona una Solicitud de Cotización cerrada.<br>2. El sistema presenta el "Informe Multicriterio", destacando visualmente la oferta ganadora según la fórmula matemática (relación precio / tiempo de entrega / ranking del proveedor).<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | **(Elección Manual):** Si el usuario decide no aceptar la sugerencia del sistema, selecciona manualmente a otro proveedor de la lista y emite la orden para este. |
| **Automatización** | `resources/js/Pages/Compras/OrdenesDeCompra/Index.test.ts › Compras OrdenesDeCompra page › allows choosing a quote other than the recommended one`<br>`tests/Feature/Modules/Compras/OrdenDeCompraControllerTest.php::test_a_purchasing_manager_can_emit_an_orden` |
| **Cobertura automatizada** | completa — El usuario elige una cotización distinta de la recomendada y se emite la OC con ese cotizacion_id para su proveedor. |

### CU-COM-12 — Baja de Orden de Compra

#### CP-COM-12-N — Secuencia normal de CU-COM-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-12` Baja de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La Orden de Compra existe y aún no fue recibida. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC existentes.<br>3. El usuario selecciona una OC y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. El sistema cambia el estado de la OC a "Anulada" y notifica al proveedor.<br>7. El sistema informa al usuario que la anulación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Compra queda en estado "Anulada". |
| **Automatización** | `tests/Feature/Modules/Compras/OrdenDeCompraControllerTest.php::test_a_purchasing_manager_can_annul_an_emitted_orden`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_annuls_an_emitted_orden_and_audits_it`<br>`resources/js/Pages/Compras/OrdenesDeCompra/Index.test.ts › Compras OrdenesDeCompra page › annuls an orden after confirming` |
| **Cobertura automatizada** | parcial — Pasa a Anulada con motivo, mensaje de éxito y auditoría. No se encontró notificación al proveedor al anular: no hay Mail en anular de GestionOrdenesDeCompraService.php. |

#### CP-COM-12-E1 — Excepción del paso 6 de CU-COM-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-12` Baja de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La Orden de Compra existe y aún no fue recibida. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC existentes.<br>3. El usuario selecciona una OC y elige la opción "Anular".<br>4. El sistema solicita el motivo de la anulación.<br>5. El usuario ingresa el motivo y confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la OC ya fue recibida o confirmada, el sistema bloquea la anulación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_annulment_is_rejected_when_the_orden_is_not_emitted` |
| **Cobertura automatizada** | completa — Anular una OC Confirmada lanza error 'estado' y mantiene el estado. |

### CU-COM-13 — Modificación de Orden de Compra

#### CP-COM-13-N — Secuencia normal de CU-COM-13

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-13` Modificación de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La Orden de Compra existe y no fue confirmada por el proveedor. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC existentes.<br>3. El usuario selecciona una OC y elige la opción "Modificar".<br>4. El sistema carga los datos de la OC en el formulario para su edición.<br>5. El usuario modifica los campos deseados (artículos o cantidades).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Compra queda actualizada con los nuevos valores. |
| **Automatización** | `tests/Feature/Modules/Compras/OrdenDeCompraControllerTest.php::test_a_purchasing_manager_can_update_an_emitted_orden`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_updates_lines_only_when_the_orden_is_emitted` |
| **Cobertura automatizada** | completa — Modifica artículos y cantidades (y precio) de una OC Emitida; mensaje de éxito y auditoría. |

#### CP-COM-13-E1 — Excepción del paso 7 de CU-COM-13

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-13` Modificación de Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. La Orden de Compra existe y no fue confirmada por el proveedor. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC existentes.<br>3. El usuario selecciona una OC y elige la opción "Modificar".<br>4. El sistema carga los datos de la OC en el formulario para su edición.<br>5. El usuario modifica los campos deseados (artículos o cantidades).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la OC ya fue confirmada por el proveedor, el sistema bloquea la modificación e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_updates_are_rejected_when_the_orden_is_not_emitted`<br>`resources/js/Pages/Compras/OrdenesDeCompra/Index.test.ts › Compras OrdenesDeCompra page › disables the modify action when the orden is not emitted` |
| **Cobertura automatizada** | completa — Modificar una OC Confirmada es rechazada con error 'estado' y la UI deshabilita Modificar. |

### CU-COM-14 — Listado de Órdenes de Compra

#### CP-COM-14-N — Secuencia normal de CU-COM-14

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-14` Listado de Órdenes de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC, mostrando para cada una su proveedor, artículos, estado y fecha de emisión. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de Órdenes de Compra. |
| **Automatización** | `tests/Feature/Modules/Compras/OrdenDeCompraControllerTest.php::test_a_purchasing_manager_can_list_ordenes`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_lists_ordenes_with_filters_ordering_and_fifteen_per_page`<br>`resources/js/Pages/Compras/OrdenesDeCompra/Index.test.ts › Compras OrdenesDeCompra page › renders the ordenes with their totals` |
| **Cobertura automatizada** | parcial — Listado con proveedor, estado, fecha de emisión, cantidad de líneas y total. El listado muestra líneas y total, no los artículos individuales. |

#### CP-COM-14-E1 — Excepción del paso 2 de CU-COM-14

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-14` Listado de Órdenes de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen OC registradas, el sistema muestra el mensaje "No hay órdenes de compra registradas". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — El mensaje existe en OrdenesDeCompra/Index.vue:528 ('No hay órdenes de compra registradas.') pero ningún test lo verifica. |

### CU-COM-15 — Buscar Orden de Compra

#### CP-COM-15-N — Secuencia normal de CU-COM-15

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-15` Buscar Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. proveedor, estado o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra las OC y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza las Órdenes de Compra que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_lists_ordenes_with_filters_ordering_and_fifteen_per_page`<br>`resources/js/Pages/Compras/OrdenesDeCompra/Index.test.ts › Compras OrdenesDeCompra page › searches by number, state, provider, and date range` |
| **Cobertura automatizada** | completa — Filtra por número, estado, proveedor y rango de fechas en servicio y UI. |

#### CP-COM-15-E1 — Excepción del paso 5 de CU-COM-15

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-15` Buscar Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de Órdenes de Compra.<br>2. El sistema despliega el listado de OC y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. proveedor, estado o rango de fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen OC que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron órdenes de compra para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — El mensaje existe en OrdenesDeCompra/Index.vue:527 ('No se encontraron órdenes para el criterio especificado'), con 'órdenes' en lugar de 'órdenes de compra', y ningún test lo verifica. |

### CU-COM-16 — Enviar Cotización

#### CP-COM-16-N — Secuencia normal de CU-COM-16

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-16` Enviar Cotización |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El Proveedor ha recibido un correo electrónico con un Link válido y la solicitud o consulta sigue abierta. |
| **Pasos (Cuando)** | 1. El Proveedor Externo hace clic en el enlace recibido en su correo.<br>2. El sistema valida el token de seguridad del enlace y despliega una pantalla web con la lista de insumos solicitados.<br>3. El Proveedor ingresa su Precio Unitario y el Tiempo Estimado de Entrega para cada artículo (y disponibilidad, en el Flujo A).<br>4. El Proveedor hace clic en "Enviar Cotización".<br>5. El sistema almacena los datos, los vincula a la solicitud original y cierra el token para evitar re-envíos.<br>6. El sistema muestra un mensaje de confirmación al proveedor y notifica internamente al Encargado de Compras. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La oferta comercial del proveedor queda registrada para ser evaluada por el motor multicriterio (Flujo B) o por el componente predictivo (Flujo A). |
| **Automatización** | `tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_a_valid_token_opens_the_quote_form`<br>`tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_a_quote_is_registered_and_the_token_is_invalidated`<br>`resources/js/Pages/Portal/Cotizacion.test.ts › Portal Cotizacion page › submits the quoted prices for every line`<br>`tests/e2e/e2e-05-licitacion-compra.spec.ts › licitación completa: solicitud, cotizaciones de dos proveedores, adjudicación y orden de compra` |
| **Cobertura automatizada** | parcial — Abre el formulario con token válido, registra cotización y líneas, cierra el token (no reutilizable) y muestra confirmación. No se encontró notificación interna al Encargado al registrar (GestionCotizacionesService::registrar). |

#### CP-COM-16-E1 — Excepción del paso 2 de CU-COM-16

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-16` Enviar Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El Proveedor ha recibido un correo electrónico con un Link válido y la solicitud o consulta sigue abierta. |
| **Pasos (Cuando)** | 1. El Proveedor Externo hace clic en el enlace recibido en su correo.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el enlace ya fue utilizado, o la fecha límite expiró, el sistema deniega el acceso y muestra un mensaje informando que está cerrada. |
| **Automatización** | `tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_an_expired_token_returns_not_found`<br>`tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_a_quote_is_registered_and_the_token_is_invalidated`<br>`tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_a_quote_cannot_be_registered_with_an_expired_token` |
| **Cobertura automatizada** | parcial — Enlace usado o vencido deniega con 404; no hay mensaje 'cerrada' (PortalCotizacionController.php abort_if 404). |

#### CP-COM-16-E2 — Excepción del paso 4 de CU-COM-16

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-16` Enviar Cotización |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El Proveedor ha recibido un correo electrónico con un Link válido y la solicitud o consulta sigue abierta. |
| **Pasos (Cuando)** | 1. El Proveedor Externo hace clic en el enlace recibido en su correo.<br>2. El sistema valida el token de seguridad del enlace y despliega una pantalla web con la lista de insumos solicitados.<br>3. El Proveedor ingresa su Precio Unitario y el Tiempo Estimado de Entrega para cada artículo (y disponibilidad, en el Flujo A).<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el proveedor intenta enviar el formulario dejando precios en blanco (o en valor 0) para artículos marcados como obligatorios, el sistema le solicita que complete todos los campos antes de proceder. |
| **Automatización** | `tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_a_zero_price_fails_validation`<br>`tests/Feature/Modules/Compras/PortalCotizacionControllerTest.php::test_requires_every_requested_article` |
| **Cobertura automatizada** | completa — Precio 0 o artículo faltante falla validación por campo y no crea cotización. |

### CU-COM-17 — Confirmar Orden de Compra

#### CP-COM-17-N — Secuencia normal de CU-COM-17

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-17` Confirmar Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El sistema ha emitido una Orden de Compra y enviado el enlace de validación al Proveedor. |
| **Pasos (Cuando)** | 1. El Proveedor Externo hace clic en el enlace de confirmación en su correo.<br>2. El sistema valida el token y le muestra el detalle completo de la Orden de Compra oficializada.<br>3. El Proveedor selecciona el botón "Aceptar y Confirmar Orden".<br>4. El sistema cambia el estado de la Orden de Compra a "Confirmada".<br>5. El sistema registra la fecha actual como inicio del reloj para medir el tiempo de entrega real del proveedor y emite un mensaje de éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La Orden de Compra queda en estado "Confirmada" y entra formalmente en curso. |
| **Automatización** | `tests/Feature/Modules/Compras/PortalOrdenControllerTest.php::test_the_token_can_confirm_the_orden`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_confirming_an_orden_records_the_confirmation_date`<br>`resources/js/Pages/Portal/Orden.test.ts › Portal Orden page › confirms the orden through the token` |
| **Cobertura automatizada** | completa — Token válido muestra la OC; confirmar pasa a Confirmada, registra fecha de confirmación (inicio del reloj de entrega) y cierra el token. |

#### CP-COM-17-E1 — Excepción del paso 3 de CU-COM-17

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-17` Confirmar Orden de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El sistema ha emitido una Orden de Compra y enviado el enlace de validación al Proveedor. |
| **Pasos (Cuando)** | 1. El Proveedor Externo hace clic en el enlace de confirmación en su correo.<br>2. El sistema valida el token y le muestra el detalle completo de la Orden de Compra oficializada.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el proveedor presiona "Rechazar Pedido" (ej. por falta de stock), el sistema cambia el estado a "Rechazada", anula el pedido y dispara una alerta urgente al Encargado de Compras. |
| **Automatización** | `tests/Feature/Modules/Compras/PortalOrdenControllerTest.php::test_the_token_can_reject_the_orden_with_a_reason`<br>`tests/Feature/Modules/Compras/GestionOrdenesDeCompraServiceTest.php::test_rejects_an_orden_through_its_token_with_a_reason`<br>`resources/js/Pages/Portal/Orden.test.ts › Portal Orden page › rejects the orden through the token with a reason` |
| **Cobertura automatizada** | parcial — Rechazo exige motivo y deja la OC Rechazada. No implementado: alerta urgente al Encargado (GestionOrdenesDeCompraService.php solo emite alerta 'mail_fallido', línea 465). |

### CU-COM-18 — Consultar Ranking de Proveedores

#### CP-COM-18-N — Secuencia normal de CU-COM-18

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-18` Consultar Ranking de Proveedores |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al ranking de proveedores.<br>2. El sistema despliega el ranking ordenado, mostrando para cada proveedor su posición, desempeño y métricas (retrasos, faltantes, roturas).<br>3. El usuario puede seleccionar un proveedor para ver el detalle de su historial.<br>4. El sistema muestra el desglose de incidencias y el puntaje de riesgo predictivo del proveedor. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el ranking y el desempeño de los proveedores para apoyar sus decisiones de compra. |
| **Automatización** | `tests/Feature/Modules/Compras/RankingControllerTest.php::test_a_purchasing_manager_can_view_the_ranking`<br>`tests/Feature/Modules/Compras/GestionRankingServiceTest.php::test_rows_are_ordered_by_score_and_then_by_business_name`<br>`resources/js/Pages/Compras/Ranking/Index.test.ts › Compras Ranking page › renders one row per supplier with its delivery counts and score` |
| **Cobertura automatizada** | parcial — Ranking ordenado con puntaje y conteos de retrasos, faltantes y roturas. No implementado: detalle de historial por proveedor ni puntaje de riesgo predictivo (solo ranking.index en routes/web.php). |

#### CP-COM-18-E1 — Excepción del paso 2 de CU-COM-18

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-18` Consultar Ranking de Proveedores |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder al ranking de proveedores.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si no hay datos suficientes para calcular el ranking, el sistema muestra el mensaje "Recolectando datos de desempeño de proveedores". |
| **Automatización** | `resources/js/Pages/Compras/Ranking/Index.test.ts › Compras Ranking page › renders the empty state when there are no deliveries in the window` |
| **Cobertura automatizada** | parcial — Hay estado vacío ('No hay entregas registradas en el período.') pero con texto distinto a 'Recolectando datos de desempeño de proveedores'. |

### CU-COM-19 — Solicitar Disponibilidad a Proveedor

#### CP-COM-19-N — Secuencia normal de CU-COM-19

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-19` Solicitar Disponibilidad a Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El sistema detectó stock bajo y propuso un proveedor mejor rankeado. El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El sistema notifica al usuario la detección de stock bajo y resalta al proveedor mejor rankeado como sugerencia.<br>2. El usuario revisa la sugerencia y aprueba la intención de consultar disponibilidad a ese proveedor.<br>3. El sistema genera y envía al proveedor un enlace seguro con el detalle: "Confort y Muebles desea pedirte X. Confirmá disponibilidad, precio actualizado y fecha de entrega".<br>4. El sistema deja la consulta en estado "En espera de respuesta" y notifica al usuario. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La consulta de disponibilidad queda enviada y el sistema espera la respuesta del proveedor (CU-COM-16). |
| **Automatización** | `tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_it_creates_a_request_with_a_token_and_sends_the_mail`<br>`tests/Feature/Modules/Compras/DisponibilidadControllerTest.php::test_it_creates_the_availability_request`<br>`resources/js/Pages/Compras/Disponibilidad/Index.test.ts › Disponibilidad de proveedores › lists the inputs below the minimum and sends the request` |
| **Cobertura automatizada** | parcial — Lista insumos bajo mínimo, el usuario aprueba y se envía mail con token; la solicitud queda Enviada (sin estado 'En espera de respuesta'). El proveedor sugerido (proveedorSugerido) no se asserta. |

#### CP-COM-19-E1 — Excepción del paso 2 de CU-COM-19

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-19` Solicitar Disponibilidad a Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El sistema detectó stock bajo y propuso un proveedor mejor rankeado. El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El sistema notifica al usuario la detección de stock bajo y resalta al proveedor mejor rankeado como sugerencia.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario no está de acuerdo con el proveedor sugerido, puede elegir manualmente otro proveedor del ranking antes de enviar la consulta. |
| **Automatización** | `tests/Feature/Modules/Compras/DisponibilidadControllerTest.php::test_it_creates_the_availability_request` |
| **Cobertura automatizada** | parcial — El POST acepta proveedor_id elegido, pero ningún test verifica la elección manual frente al sugerido. |

#### CP-COM-19-E2 — Excepción del paso 3 de CU-COM-19

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-19` Solicitar Disponibilidad a Proveedor |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El sistema detectó stock bajo y propuso un proveedor mejor rankeado. El usuario ha iniciado sesión con el rol de Encargado de Compras. |
| **Pasos (Cuando)** | 1. El sistema notifica al usuario la detección de stock bajo y resalta al proveedor mejor rankeado como sugerencia.<br>2. El usuario revisa la sugerencia y aprueba la intención de consultar disponibilidad a ese proveedor.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el proveedor seleccionado no tiene email registrado, el sistema bloquea el envío e informa al usuario. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_it_blocks_a_supplier_without_email` |
| **Cobertura automatizada** | completa — Proveedor sin email: el servicio lanza ValidationException y bloquea el envío. |

### CU-COM-20 — Resolver Disponibilidad de Compra

#### CP-COM-20-N — Secuencia normal de CU-COM-20

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-20` Resolver Disponibilidad de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una consulta de disponibilidad con respuesta cargada por el proveedor (CU-COM-16). |
| **Pasos (Cuando)** | 1. El Monolito envía al componente predictivo la respuesta del proveedor (disponibilidad, precio, fecha) y el umbral de tolerancia configurado.<br>2. El componente predictivo compara la respuesta contra el umbral de tolerancia y el cronograma de producción.<br>3. El componente predictivo clasifica el resultado en uno de tres escenarios (Ideal, Sin Stock, Variación Fuerte) y devuelve una recomendación.<br>4. El Monolito presenta la recomendación al Encargado de Compras para su decisión. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El Encargado de Compras recibe la recomendación del componente predictivo y es quien decide la acción final (emitir OC, cotizar con otro proveedor o aprobar el nuevo costo). |
| **Automatización** | `tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_it_resolves_an_ideal_answer_as_respondida`<br>`tests/Feature/Modules/Compras/DisponibilidadControllerTest.php::test_it_shows_the_recommendation_of_an_answered_request`<br>`resources/js/Pages/Compras/Disponibilidad/Index.test.ts › Disponibilidad de proveedores › shows the recommendation of an answered request` |
| **Cobertura automatizada** | completa — El monolito envía datos al motor, clasifica el escenario (Ideal en este caso) y la recomendación llega a la pantalla del Encargado. Los escenarios del motor real están en tests/Feature/Integracion/ContratoMLEngineRealTest.php::test_resolver_disponibilidad_returns_ideal_when_price_and_date_are_within_limits. |

#### CP-COM-20-E1 — Excepción del paso 3 de CU-COM-20

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-20` Resolver Disponibilidad de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una consulta de disponibilidad con respuesta cargada por el proveedor (CU-COM-16). |
| **Pasos (Cuando)** | 1. El Monolito envía al componente predictivo la respuesta del proveedor (disponibilidad, precio, fecha) y el umbral de tolerancia configurado.<br>2. El componente predictivo compara la respuesta contra el umbral de tolerancia y el cronograma de producción.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | **Escenario Sin Stock:** Si el proveedor respondió "Stock 0", el componente predictivo descarta al proveedor para esta compra y dispara la consulta al siguiente proveedor del ranking. |
| **Automatización** | `tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_a_no_stock_answer_suggests_the_next_ranked_supplier` |
| **Cobertura automatizada** | parcial — Sin Stock sugiere el siguiente proveedor del ranking. No dispara automáticamente la consulta: solo sugiere (GestionDisponibilidadService.php ~línea 328). |

#### CP-COM-20-E2 — Excepción del paso 3 de CU-COM-20

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-COM-20` Resolver Disponibilidad de Compra |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | Existe una consulta de disponibilidad con respuesta cargada por el proveedor (CU-COM-16). |
| **Pasos (Cuando)** | 1. El Monolito envía al componente predictivo la respuesta del proveedor (disponibilidad, precio, fecha) y el umbral de tolerancia configurado.<br>2. El componente predictivo compara la respuesta contra el umbral de tolerancia y el cronograma de producción.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | **Escenario Variación Fuerte:** Si el precio subió por encima del umbral o el tiempo rompe el Gantt, el componente predictivo frena y alerta al Encargado de Compras: "el proveedor confirmó, pero el precio supera el umbral esperado". |
| **Automatización** | `tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_it_alerts_a_strong_price_variation`<br>`tests/Feature/Modules/Compras/GestionDisponibilidadServiceTest.php::test_it_alerts_a_date_beyond_the_needed_date`<br>`resources/js/Pages/Compras/Disponibilidad/Index.test.ts › Disponibilidad de proveedores › shows the recommendation of an answered request` |
| **Cobertura automatizada** | completa — Variación Fuerte por precio sobre umbral o fecha fuera de cronograma: se genera la alerta variacion_fuerte_disponibilidad y se muestra la recomendación de frenar. |
