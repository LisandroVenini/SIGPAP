# Casos de prueba — Inventario

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Alta · **CU:** 12 · **Casos:** 25 (12 de secuencia normal, 13 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-INV-01-N](#cp-inv-01-n) | `CU-INV-01` | Normal | completa |
| [CP-INV-01-E1](#cp-inv-01-e1) | `CU-INV-01` | Excepción (paso 6) | completa |
| [CP-INV-02-N](#cp-inv-02-n) | `CU-INV-02` | Normal | parcial |
| [CP-INV-02-E1](#cp-inv-02-e1) | `CU-INV-02` | Excepción (paso 6) | completa |
| [CP-INV-03-N](#cp-inv-03-n) | `CU-INV-03` | Normal | parcial |
| [CP-INV-03-E1](#cp-inv-03-e1) | `CU-INV-03` | Excepción (paso 7) | ninguna |
| [CP-INV-04-N](#cp-inv-04-n) | `CU-INV-04` | Normal | parcial |
| [CP-INV-04-E1](#cp-inv-04-e1) | `CU-INV-04` | Excepción (paso 2) | ninguna |
| [CP-INV-05-N](#cp-inv-05-n) | `CU-INV-05` | Normal | parcial |
| [CP-INV-05-E1](#cp-inv-05-e1) | `CU-INV-05` | Excepción (paso 5) | ninguna |
| [CP-INV-06-N](#cp-inv-06-n) | `CU-INV-06` | Normal | completa |
| [CP-INV-06-E1](#cp-inv-06-e1) | `CU-INV-06` | Excepción (paso 5) | parcial |
| [CP-INV-06-E2](#cp-inv-06-e2) | `CU-INV-06` | Excepción (paso 5) | completa |
| [CP-INV-07-N](#cp-inv-07-n) | `CU-INV-07` | Normal | completa |
| [CP-INV-07-E1](#cp-inv-07-e1) | `CU-INV-07` | Excepción (paso 5) | completa |
| [CP-INV-08-N](#cp-inv-08-n) | `CU-INV-08` | Normal | parcial |
| [CP-INV-08-E1](#cp-inv-08-e1) | `CU-INV-08` | Excepción (paso 5) | parcial |
| [CP-INV-09-N](#cp-inv-09-n) | `CU-INV-09` | Normal | completa |
| [CP-INV-09-E1](#cp-inv-09-e1) | `CU-INV-09` | Excepción (paso 6) | completa |
| [CP-INV-10-N](#cp-inv-10-n) | `CU-INV-10` | Normal | completa |
| [CP-INV-10-E1](#cp-inv-10-e1) | `CU-INV-10` | Excepción (paso 6) | completa |
| [CP-INV-11-N](#cp-inv-11-n) | `CU-INV-11` | Normal | parcial |
| [CP-INV-11-E1](#cp-inv-11-e1) | `CU-INV-11` | Excepción (paso 6) | ninguna |
| [CP-INV-12-N](#cp-inv-12-n) | `CU-INV-12` | Normal | parcial |
| [CP-INV-12-E1](#cp-inv-12-e1) | `CU-INV-12` | Excepción (paso 2) | ninguna |

## Casos de aceptación y E2E

### CU-INV-01 — Alta de Artículo

#### CP-INV-01-N — Secuencia normal de CU-INV-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-01` Alta de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona la opción "Crear nuevo artículo".<br>4. El usuario ingresa los datos del artículo: Código SKU, Nombre, Tipo (Materia Prima, Insumo, Producto Terminado), Unidad de Medida (ej. Kg, Unidad, Litros) y, si el Tipo es Producto Terminado, su Origen (Fabricado o Tercero).<br>5. El usuario confirma la operación de guardado.<br>6. El sistema valida que el Código SKU sea único y registra el nuevo artículo con stock físico inicial en cero.<br>7. El sistema informa al usuario que el proceso ha terminado con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El artículo queda disponible en el sistema para recibir ingresos, ajustes o parametrizaciones. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_an_encargado_de_stock_can_list_articulos`<br>`tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_an_encargado_de_stock_can_create_an_articulo`<br>`tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_crear_registra_stock_cero_y_audita` |
| **Cobertura automatizada** | completa — Listado, alta con SKU unico, estado Activo, stock fisico inicial 0 y auditoria. El mensaje de exito no se asevera en PHP. |

#### CP-INV-01-E1 — Excepción del paso 6 de CU-INV-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-01` Alta de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona la opción "Crear nuevo artículo".<br>4. El usuario ingresa los datos del artículo: Código SKU, Nombre, Tipo (Materia Prima, Insumo, Producto Terminado), Unidad de Medida (ej. Kg, Unidad, Litros) y, si el Tipo es Producto Terminado, su Origen (Fabricado o Tercero).<br>5. El usuario confirma la operación de guardado.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el Código SKU ingresado ya pertenece a otro artículo, el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_a_duplicate_sku_is_rejected` |
| **Cobertura automatizada** | completa — SKU duplicado rechazado con error en codigo_sku (sin alta). |

### CU-INV-02 — Baja de Artículo

#### CP-INV-02-N — Secuencia normal de CU-INV-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-02` Baja de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. El artículo existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona un artículo del listado y elige la opción "Dar de Baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema realiza una baja lógica (inactiva el artículo) conservando el historial en las órdenes pasadas.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El artículo queda inactivo y deja de estar disponible para nuevos movimientos, conservando su historial. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_baja_with_stock_requires_confirmation`<br>`tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_baja_con_stock_confirmada_inactiva_y_audita`<br>`resources/js/Pages/Inventario/Index.test.ts › Inventario Index page › confirms a baja when the article has stock and patches the state` |
| **Cobertura automatizada** | parcial — Baja logica a Inactivo y auditoria verificadas solo con articulo con stock; no hay test de baja de articulo sin stock ni de conservacion del historial en ordenes pasadas. |

#### CP-INV-02-E1 — Excepción del paso 6 de CU-INV-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-02` Baja de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. El artículo existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona un artículo del listado y elige la opción "Dar de Baja".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el artículo aún tiene stock físico disponible, el sistema advierte de la situación y pide doble confirmación antes de proceder. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_baja_with_stock_requires_confirmation`<br>`tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_baja_con_stock_requiere_confirmacion` |
| **Cobertura automatizada** | completa — Con stock fisico la baja sin 'confirmar' da error de validacion; con confirmar=true inactiva. |

### CU-INV-03 — Modificación de Artículo

#### CP-INV-03-N — Secuencia normal de CU-INV-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-03` Modificación de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. El artículo existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona un artículo del listado y elige la opción "Modificar".<br>4. El sistema carga los datos del artículo en el formulario para su edición.<br>5. El usuario modifica los campos deseados (nombre, tipo o unidad de medida).<br>6. El usuario confirma la operación.<br>7. El sistema valida los datos y actualiza el registro sin alterar su stock.<br>8. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El artículo queda actualizado con los nuevos valores, conservando su stock e historial. |
| **Automatización** | `tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_actualizar_no_altera_el_stock`<br>`resources/js/Pages/Inventario/Index.test.ts › Inventario Index page › opens the edit drawer and puts the changes` |
| **Cobertura automatizada** | parcial — Servicio actualiza descripcion sin alterar stock (+auditoria) y la pagina Vue hace PUT. No hay test HTTP PUT /inventario/articulos/{id} ni de cambio de tipo/unidad en el flujo feliz. |

#### CP-INV-03-E1 — Excepción del paso 7 de CU-INV-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-03` Modificación de Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. El artículo existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos existentes.<br>3. El usuario selecciona un artículo del listado y elige la opción "Modificar".<br>4. El sistema carga los datos del artículo en el formulario para su edición.<br>5. El usuario modifica los campos deseados (nombre, tipo o unidad de medida).<br>6. El usuario confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si los datos modificados quedan incompletos, el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — UpdateArticuloRequest exige descripcion, tipo y unidad (app/Modules/Inventario/Requests/UpdateArticuloRequest.php:24-32) pero ningun test envia un update incompleto. |

### CU-INV-04 — Listado de Artículos

#### CP-INV-04-N — Secuencia normal de CU-INV-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-04` Listado de Artículos |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos, mostrando para cada uno su SKU, nombre, tipo, stock físico, stock comprometido y stock disponible. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de artículos con su estado de stock. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_an_encargado_de_stock_can_list_articulos`<br>`resources/js/Pages/Inventario/Index.test.ts › Inventario Index page › renders the articles with stock columns` |
| **Cobertura automatizada** | parcial — Se verifica listado Inertia y render de SKU/nombre en Vue; ningun test asevera stock fisico/comprometido/disponible (calculados en app/Modules/Inventario/Queries/ArticulosQuery.php:21-40). |

#### CP-INV-04-E1 — Excepción del paso 2 de CU-INV-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-04` Listado de Artículos |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen artículos registrados, el sistema muestra el mensaje "No hay artículos registrados". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Mensaje 'No hay artículos registrados.' existe en resources/js/Pages/Inventario/Index.vue:415 pero ningun test lo cubre. |

### CU-INV-05 — Buscar Artículo

#### CP-INV-05-N — Secuencia normal de CU-INV-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-05` Buscar Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. Código SKU, nombre o tipo).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema filtra los artículos y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza los artículos que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_listar_filtra_y_resumen_agrega`<br>`resources/js/Pages/Inventario/Index.test.ts › Inventario Index page › applies the filters through the router` |
| **Cobertura automatizada** | parcial — Servicio filtra por texto (descripcion) y tipo; Vue dispara la busqueda via router. Busqueda por SKU no verificada en listar y no hay test HTTP con ?buscar=. |

#### CP-INV-05-E1 — Excepción del paso 5 de CU-INV-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-05` Buscar Artículo |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión del catálogo de artículos.<br>2. El sistema despliega el listado de artículos y un campo de búsqueda.<br>3. El usuario ingresa un criterio de búsqueda (ej. Código SKU, nombre o tipo).<br>4. El usuario ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen artículos que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron artículos para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Mensaje existe en resources/js/Pages/Inventario/Index.vue:414 sin test. |

### CU-INV-06 — Registrar ingreso de materiales

#### CP-INV-06-N — Secuencia normal de CU-INV-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-06` Registrar ingreso de materiales |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El/Los artículo existen en el catálogo y existe una Orden de Compra (OC) oficial emitida previamente. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema registrar un nuevo ingreso de mercancía.<br>2. El sistema despliega el formulario de recepción.<br>3. El usuario selecciona la OC correspondiente e ingresa los datos del remito físico (Número de remito, cantidad real recibida de cada artículo).<br>4. El usuario confirma la operación.<br>5. El sistema valida que las cantidades concuerden con la OC, incrementa el Stock Físico Real en depósito y actualiza el estado de la Orden de Compra a "Recibida".<br>6. El sistema calcula la diferencia entre la fecha de recepción actual y la fecha en que se emitió la OC para recalcular automáticamente la métrica estadística del tiempo de entrega real del proveedor.<br>7. El sistema informa al usuario que el stock ha sido actualizado con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El stock físico del inventario se incrementa y se actualiza el historial estadístico del proveedor |
| **Automatización** | `tests/Feature/Modules/Inventario/IngresoMercanciaControllerTest.php::test_an_stock_manager_can_register_a_reception`<br>`tests/Feature/Modules/Inventario/GestionIngresosServiceTest.php::test_registrar_increases_stock_and_creates_an_ingreso_movement`<br>`tests/Feature/Modules/Compras/GestionRecepcionesServiceTest.php::test_registrar_recepcion_uses_the_emission_date_when_the_order_was_never_confirmed` |
| **Cobertura automatizada** | completa — Ingreso incrementa stock fisico, genera movimiento con remito, OC pasa a Recibida y se registra desempeno con tiempo_entrega_real. Ojo: el calculo usa fecha de confirmacion de la OC (emision solo como fallback). |

#### CP-INV-06-E1 — Excepción del paso 5 de CU-INV-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-06` Registrar ingreso de materiales |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El/Los artículo existen en el catálogo y existe una Orden de Compra (OC) oficial emitida previamente. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema registrar un nuevo ingreso de mercancía.<br>2. El sistema despliega el formulario de recepción.<br>3. El usuario selecciona la OC correspondiente e ingresa los datos del remito físico (Número de remito, cantidad real recibida de cada artículo).<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la cantidad ingresada es menor a la esperada en la Orden de Compra vinculada, el sistema emite una alerta no restrictiva preguntando si se debe marcar el ingreso como "Entrega Parcial". |
| **Automatización** | `tests/Feature/Modules/Inventario/IngresoMercanciaControllerTest.php::test_a_partial_reception_keeps_the_order_open_by_default`<br>`tests/Feature/Modules/Compras/GestionRecepcionesServiceTest.php::test_rejects_a_complete_delivery_with_shortages` |
| **Cobertura automatizada** | parcial — Entrega menor: el sistema exige marcar entrega_parcial (error de validacion si no se marca) y con la marca ingresa el stock y deja la OC abierta. Implementado como casilla/validacion, no como alerta no restrictiva con pregunta. |

#### CP-INV-06-E2 — Excepción del paso 5 de CU-INV-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-06` Registrar ingreso de materiales |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El/Los artículo existen en el catálogo y existe una Orden de Compra (OC) oficial emitida previamente. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema registrar un nuevo ingreso de mercancía.<br>2. El sistema despliega el formulario de recepción.<br>3. El usuario selecciona la OC correspondiente e ingresa los datos del remito físico (Número de remito, cantidad real recibida de cada artículo).<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la cantidad ingresada excede lo solicitado en la OC, el sistema bloquea el procesamiento automático y exige una confirmación del usuario para asentar el excedente. |
| **Automatización** | `tests/Feature/Modules/Inventario/IngresoMercanciaControllerTest.php::test_an_excedente_without_confirmation_fails_validation`<br>`tests/Feature/Modules/Inventario/GestionIngresosServiceTest.php::test_registrar_rejects_an_excedente_without_confirmation`<br>`tests/Feature/Modules/Inventario/GestionIngresosServiceTest.php::test_registrar_accepts_an_excedente_when_confirmed` |
| **Cobertura automatizada** | completa — Excedente sin confirmar bloqueado (sin stock ni movimiento); con confirmar_excedente se asienta. |

### CU-INV-07 — Registrar Ajuste de Inventario

#### CP-INV-07-N — Secuencia normal de CU-INV-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-07` Registrar Ajuste de Inventario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El artículo seleccionado existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita realizar un ajuste manual de inventario.<br>2. El sistema muestra un buscador de artículos.<br>3. El usuario selecciona el artículo, ingresa el "Nuevo Stock Observado" y selecciona un motivo (ej. Rotura, Auditoría, Merma).<br>4. El usuario confirma la operación.<br>5. El sistema calcula la diferencia (Positiva o Negativa), sobrescribe el stock físico real y guarda un registro inmutable del ajuste.<br>6. El sistema notifica el éxito del ajuste. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Las existencias del sistema quedan alineadas con el stock real del depósito. |
| **Automatización** | `tests/Feature/Modules/Inventario/AjusteInventarioControllerTest.php::test_an_encargado_de_stock_can_adjust_stock`<br>`tests/Feature/Modules/Inventario/GestionAjustesServiceTest.php::test_ajustar_sobrescribe_stock_y_registra_movimiento_y_auditoria`<br>`resources/js/Pages/Inventario/Ajuste.test.ts › Inventario Ajuste page › opens the adjust drawer and patches the adjustment` |
| **Cobertura automatizada** | completa — Sobrescribe stock fisico, movimiento de ajuste con diferencia (-4/-3) y motivo, auditoria; Vue hace PATCH. |

#### CP-INV-07-E1 — Excepción del paso 5 de CU-INV-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-07` Registrar Ajuste de Inventario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El artículo seleccionado existe en el sistema. |
| **Pasos (Cuando)** | 1. El usuario solicita realizar un ajuste manual de inventario.<br>2. El sistema muestra un buscador de artículos.<br>3. El usuario selecciona el artículo, ingresa el "Nuevo Stock Observado" y selecciona un motivo (ej. Rotura, Auditoría, Merma).<br>4. El usuario confirma la operación.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario intenta registrar un decremento manual cuya cantidad es mayor al Stock Físico Real disponible (lo que daría stock negativo), el sistema rechaza la operación, muestra un error y exige revisar el conteo. |
| **Automatización** | `tests/Feature/Modules/Inventario/GestionAjustesServiceTest.php::test_ajustar_rechaza_stock_negativo`<br>`tests/Feature/Modules/Inventario/AjusteInventarioControllerTest.php::test_negative_stock_is_rejected`<br>`tests/Feature/Modules/Inventario/GestionAjustesServiceTest.php::test_ajustar_rechaza_un_stock_por_debajo_de_lo_reservado` |
| **Cobertura automatizada** | completa — Stock observado negativo rechazado en HTTP y servicio; tambien por debajo de lo reservado. |

### CU-INV-08 — Parametrizar Umbrales de Stock

#### CP-INV-08-N — Secuencia normal de CU-INV-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-08` Parametrizar Umbrales de Stock |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El artículo seleccionado se encuentra registrado en el catálogo. |
| **Pasos (Cuando)** | 1. El Encargado de Stock selecciona un artículo específico del catálogo y solicita modificar sus umbrales de Stock.<br>2. El sistema muestra los umbrales de Stock Mínimo y Stock Máximo que se encuentran configurados actualmente en la ficha técnica del producto.<br>3. El usuario ingresa los nuevos valores deseados para ambos umbrales.<br>4. El usuario confirma la actualización.<br>5. El sistema valida los datos y guarda la configuración.<br>6. El sistema emite un mensaje de éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Los nuevos límites de stock quedan establecidos. |
| **Automatización** | `tests/Feature/Modules/Inventario/GestionArticulosServiceTest.php::test_actualizar_no_altera_el_stock` |
| **Cobertura automatizada** | parcial — Los umbrales se editan en el formulario de articulo (no hay pantalla/ruta dedicada; Index.vue:623). El test actualiza stock_minimo/maximo pero no los asevera; ningun test verifica su persistencia ni el mensaje de exito. |

#### CP-INV-08-E1 — Excepción del paso 5 de CU-INV-08

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-08` Parametrizar Umbrales de Stock |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El artículo seleccionado se encuentra registrado en el catálogo. |
| **Pasos (Cuando)** | 1. El Encargado de Stock selecciona un artículo específico del catálogo y solicita modificar sus umbrales de Stock.<br>2. El sistema muestra los umbrales de Stock Mínimo y Stock Máximo que se encuentran configurados actualmente en la ficha técnica del producto.<br>3. El usuario ingresa los nuevos valores deseados para ambos umbrales.<br>4. El usuario confirma la actualización.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario ingresa un "Stock Mínimo" que es mayor al "Stock Máximo" (ej. Mínimo 100, Máximo 50), el sistema bloquea el guardado y exige corregir la incoherencia lógica. |
| **Automatización** | `tests/Feature/Modules/Inventario/ArticuloControllerTest.php::test_a_minimum_greater_than_maximum_is_rejected` |
| **Cobertura automatizada** | parcial — Minimo > maximo rechazado (gte:stock_minimo) en alta (POST); la misma regla esta en UpdateArticuloRequest.php:34 pero no hay test del update. |

### CU-INV-09 — Alta de Unidad de Medida

#### CP-INV-09-N — Secuencia normal de CU-INV-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-09` Alta de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona la opción "Crear nueva unidad".<br>4. El usuario ingresa el nombre de la unidad de medida (ej. Metro, Kilogramo, Unidad).<br>5. El usuario confirma la operación.<br>6. El sistema valida que el nombre no esté duplicado y registra la nueva unidad.<br>7. El sistema informa al usuario que la operación terminó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La unidad de medida queda registrada y disponible para ser asignada a los artículos (CU-INV-01). |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_a_stock_manager_can_create_a_unit`<br>`resources/js/Pages/Inventario/UnidadesDeMedida/Index.test.ts › Inventario UnidadesDeMedida page › creates a unit from the drawer` |
| **Cobertura automatizada** | completa — Alta persiste la unidad, redirige al listado; Vue envia POST. |

#### CP-INV-09-E1 — Excepción del paso 6 de CU-INV-09

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-09` Alta de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona la opción "Crear nueva unidad".<br>4. El usuario ingresa el nombre de la unidad de medida (ej. Metro, Kilogramo, Unidad).<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el nombre ingresado ya existe (sin distinguir mayúsculas), el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_a_duplicate_name_is_rejected_ignoring_case` |
| **Cobertura automatizada** | completa — 'LITRO' vs 'Litro' rechazado con error en nombre, sin nuevo registro. |

### CU-INV-10 — Baja de Unidad de Medida

#### CP-INV-10-N — Secuencia normal de CU-INV-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-10` Baja de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. La unidad de medida existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona una unidad y elige la opción "Eliminar".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. El sistema verifica que la unidad no esté en uso y procede con la eliminación.<br>7. El sistema informa al usuario que la baja se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La unidad de medida queda eliminada del catálogo. |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_an_unused_unit_can_be_deleted`<br>`resources/js/Pages/Inventario/UnidadesDeMedida/Index.test.ts › Inventario UnidadesDeMedida page › deletes an unused unit after confirming` |
| **Cobertura automatizada** | completa — Unidad sin uso eliminada y redirigida; Vue confirma y envia DELETE. |

#### CP-INV-10-E1 — Excepción del paso 6 de CU-INV-10

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-10` Baja de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. La unidad de medida existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona una unidad y elige la opción "Eliminar".<br>4. El sistema solicita la confirmación de la baja.<br>5. El usuario confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si la unidad está en uso por uno o más artículos, el sistema bloquea la eliminación e informa que primero debe reasignarse la unidad de esos artículos. |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_a_unit_in_use_cannot_be_deleted`<br>`resources/js/Pages/Inventario/UnidadesDeMedida/Index.test.ts › Inventario UnidadesDeMedida page › renders the units with their usage count` |
| **Cobertura automatizada** | completa — Unidad en uso: error en 'unidad' y no se borra; Vue deshabilita Eliminar. |

### CU-INV-11 — Modificación de Unidad de Medida

#### CP-INV-11-N — Secuencia normal de CU-INV-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-11` Modificación de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. La unidad de medida existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona una unidad y elige la opción "Modificar".<br>4. El sistema carga el nombre de la unidad en el formulario para su edición.<br>5. El usuario modifica el nombre y confirma la operación.<br>6. El sistema valida los datos y actualiza el registro.<br>7. El sistema informa al usuario que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | La unidad de medida queda actualizada con el nuevo nombre, sin alterar los artículos que la usan. |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_a_stock_manager_can_update_a_unit`<br>`resources/js/Pages/Inventario/UnidadesDeMedida/Index.test.ts › Inventario UnidadesDeMedida page › edits a unit from the drawer` |
| **Cobertura automatizada** | parcial — El test PHP de update mantiene el mismo nombre 'Litro' (cambia solo permite_decimales); no verifica renombrado ni que los articulos no se alteren. |

#### CP-INV-11-E1 — Excepción del paso 6 de CU-INV-11

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-11` Modificación de Unidad de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. La unidad de medida existe en el catálogo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades existentes.<br>3. El usuario selecciona una unidad y elige la opción "Modificar".<br>4. El sistema carga el nombre de la unidad en el formulario para su edición.<br>5. El usuario modifica el nombre y confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si el nuevo nombre ya existe en otra unidad (sin distinguir mayúsculas), el sistema cancela el guardado e informa el error al usuario. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Regla implementada (GestionUnidadesDeMedidaService.php:61,129-135) pero no hay test de nombre duplicado en update; el existente cubre solo alta. |

### CU-INV-12 — Listado de Unidades de Medida

#### CP-INV-12-N — Secuencia normal de CU-INV-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-12` Listado de Unidades de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. El sistema despliega el listado de unidades, mostrando para cada una su nombre y la cantidad de artículos que la utilizan. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario visualiza el listado de unidades de medida. |
| **Automatización** | `tests/Feature/Modules/Inventario/UnidadDeMedidaControllerTest.php::test_a_stock_manager_can_list_the_units`<br>`resources/js/Pages/Inventario/UnidadesDeMedida/Index.test.ts › Inventario UnidadesDeMedida page › renders the units with their usage count` |
| **Cobertura automatizada** | parcial — Listado con nombre y render Vue; la cantidad de articulos solo se infiere por el boton Eliminar deshabilitado, no se asevera el conteo. |

#### CP-INV-12-E1 — Excepción del paso 2 de CU-INV-12

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-INV-12` Listado de Unidades de Medida |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Encargado de Stock. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema acceder a la gestión de unidades de medida.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen unidades registradas, el sistema muestra el mensaje "No hay unidades de medida registradas". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Mensaje en resources/js/Pages/Inventario/UnidadesDeMedida/Index.vue:184 sin test. |
