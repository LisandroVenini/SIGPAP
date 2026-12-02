# Registro de ejecución de pruebas — SIGPAP

> Plan de pruebas §8.3. Una fila por ejecución de un caso de aceptación o E2E.
> Las suites automatizadas (unitarias e integración) se registran por corrida en la tabla de corridas.

## Ejecuciones de aceptación y E2E — Alfa

Alfa ejecutada por el equipo de desarrollo el 2026-12-02 en el entorno de pruebas local. Playwright corrió sobre el commit `7c113eb`; PHPUnit, Vitest y pytest sobre `2d43e59`. El código de la aplicación es el mismo en los dos: entre ellos solo cambiaron tests E2E y documentación.
- PostgreSQL `sigpap_test` para PHPUnit.
- `sigpap_e2e` para Playwright, con el servidor de PHP y Chromium headless.

Cada caso se ejecuta con los tests automatizados vinculados en su especificación (`casos/<modulo>.md`). El estado se calcula a partir de los reportes JUnit de esa corrida, sin cargar nada a mano:

- **Pasa**: todos los tests vinculados pasaron y cubren el resultado esperado completo.
- **Pasa parcial (resto manual)**: los tests vinculados pasaron, pero cubren solo una parte del caso. El resto queda pendiente de ejecución manual.
- **Falla**: al menos un test vinculado falló.
- **Pendiente (manual)**: el caso no tiene test automatizado. Hay que ejecutarlo a mano (Alfa manual o Beta); no se marca como aceptado.
- **No conforme (DEF-xx)**: el caso describe un comportamiento que la aplicación no implementa o implementa distinto (ver defectos en el informe). Aunque sus tests pasen, no se acepta.
- **Sin resultado**: un test vinculado no apareció en los reportes o se omitió.

| Caso | Fecha | Entorno | Ejecutó | Resultado obtenido | Estado | Evidencia | Defecto |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `CP-PRED-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-17)** | JUnit `coverage/junit/php.xml` | DEF-17 |
| `CP-PRED-02-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/php.xml` | — |
| `CP-PRED-03-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Cubre comando periodico (riesgo:evaluar 05:00), payload al motor (stock, consumo, lead time), alerta 'quiebre_de_stock' y Solicitud en estado Borrador con cantidad sugerida. La alerta se persiste (visible en Alertas/Tablero Predictivo), pero no hay test que verifique una alerta visual especifica dentro del modulo Compras. Calculo en Python: ml-engine/tests/test_riesgo.py. |
| `CP-PRED-04-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PRED-05-N` | 2026-12-02 | local | Alfa automatizada | 6/6 tests vinculados en verde | **No conforme (DEF-18)** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-18 |
| `CP-AUD-01-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-01-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-02-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-02-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-03-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-03-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Email duplicado en modificación bloqueado a nivel servicio. El CUIT no es editable (se ignora), así que no hay caso de CUIT duplicado; sin test HTTP. |
| `CP-COM-04-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-04-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | El mensaje existe en resources/js/Pages/Compras/Proveedores/Index.vue:303 ('No hay proveedores registrados.') pero ningún test lo verifica. |
| `CP-COM-05-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-05-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-09)** | — | DEF-09 |
| `CP-COM-06-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-06-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-06-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **No conforme (DEF-06)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-06 |
| `CP-COM-07-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-02)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-02 |
| `CP-COM-07-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-08-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-08-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-09-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-09-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | El mensaje existe en SolicitudesDeCotizacion/Index.vue:582 ('No hay solicitudes de cotización registradas.') pero ningún test lo verifica. |
| `CP-COM-10-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-10-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | El mensaje existe en SolicitudesDeCotizacion/Index.vue:581 ('No se encontraron solicitudes para el criterio especificado') pero ningún test lo verifica. |
| `CP-COM-11-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **No conforme (DEF-01)** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/php.xml` | DEF-01 |
| `CP-COM-11-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-01)** | — | DEF-01 |
| `CP-COM-11-E2` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-01)** | — | DEF-01 |
| `CP-COM-11-E3` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-12-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-03)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-03 |
| `CP-COM-12-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-13-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-13-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-14-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Listado con proveedor, estado, fecha de emisión, cantidad de líneas y total. El listado muestra líneas y total, no los artículos individuales. |
| `CP-COM-14-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | El mensaje existe en OrdenesDeCompra/Index.vue:528 ('No hay órdenes de compra registradas.') pero ningún test lo verifica. |
| `CP-COM-15-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-15-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | El mensaje existe en OrdenesDeCompra/Index.vue:527 ('No se encontraron órdenes para el criterio especificado'), con 'órdenes' en lugar de 'órdenes de compra', y ningún test lo verifica. |
| `CP-COM-16-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **No conforme (DEF-07)** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-07 |
| `CP-COM-16-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Enlace usado o vencido deniega con 404; no hay mensaje 'cerrada' (PortalCotizacionController.php abort_if 404). |
| `CP-COM-16-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-17-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-17-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-04)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-04 |
| `CP-COM-18-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-05)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-05 |
| `CP-COM-18-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` | Hay estado vacío ('No hay entregas registradas en el período.') pero con texto distinto a 'Recolectando datos de desempeño de proveedores'. |
| `CP-COM-19-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Lista insumos bajo mínimo, el usuario aprueba y se envía mail con token; la solicitud queda Enviada (sin estado 'En espera de respuesta'). El proveedor sugerido (proveedorSugerido) no se asserta. |
| `CP-COM-19-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | El POST acepta proveedor_id elegido, pero ningún test verifica la elección manual frente al sugerido. |
| `CP-COM-19-E2` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-COM-20-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-COM-20-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **No conforme (DEF-08)** | JUnit `coverage/junit/php.xml` | DEF-08 |
| `CP-COM-20-E2` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-INV-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-01-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-02-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Baja logica a Inactivo y auditoria verificadas solo con articulo con stock; no hay test de baja de articulo sin stock ni de conservacion del historial en ordenes pasadas. |
| `CP-INV-02-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-03-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Servicio actualiza descripcion sin alterar stock (+auditoria) y la pagina Vue hace PUT. No hay test HTTP PUT /inventario/articulos/{id} ni de cambio de tipo/unidad en el flujo feliz. |
| `CP-INV-03-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | UpdateArticuloRequest exige descripcion, tipo y unidad (app/Modules/Inventario/Requests/UpdateArticuloRequest.php:24-32) pero ningun test envia un update incompleto. |
| `CP-INV-04-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Se verifica listado Inertia y render de SKU/nombre en Vue; ningun test asevera stock fisico/comprometido/disponible (calculados en app/Modules/Inventario/Queries/ArticulosQuery.php:21-40). |
| `CP-INV-04-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Mensaje 'No hay artículos registrados.' existe en resources/js/Pages/Inventario/Index.vue:415 pero ningun test lo cubre. |
| `CP-INV-05-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Servicio filtra por texto (descripcion) y tipo; Vue dispara la busqueda via router. Busqueda por SKU no verificada en listar y no hay test HTTP con ?buscar=. |
| `CP-INV-05-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Mensaje existe en resources/js/Pages/Inventario/Index.vue:414 sin test. |
| `CP-INV-06-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-06-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **No conforme (DEF-15)** | JUnit `coverage/junit/php.xml` | DEF-15 |
| `CP-INV-06-E2` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-07-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-INV-07-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-08-N` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **No conforme (DEF-14)** | JUnit `coverage/junit/php.xml` | DEF-14 |
| `CP-INV-08-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Minimo > maximo rechazado (gte:stock_minimo) en alta (POST); la misma regla esta en UpdateArticuloRequest.php:34 pero no hay test del update. |
| `CP-INV-09-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-INV-09-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-INV-10-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-INV-10-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-INV-11-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | El test PHP de update mantiene el mismo nombre 'Litro' (cambia solo permite_decimales); no verifica renombrado ni que los articulos no se alteren. |
| `CP-INV-11-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Regla implementada (GestionUnidadesDeMedidaService.php:61,129-135) pero no hay test de nombre duplicado en update; el existente cubre solo alta. |
| `CP-INV-12-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Listado con nombre y render Vue; la cantidad de articulos solo se infiere por el boton Eliminar deshabilitado, no se asevera el conteo. |
| `CP-INV-12-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Mensaje en resources/js/Pages/Inventario/UnidadesDeMedida/Index.vue:184 sin test. |
| `CP-PROD-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-01-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-02-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-02-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-03-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-03-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | La regla (GestionPlanificacionesService.php:160-165) se ejercita solo en alta; no hay test de modificación con fin anterior a inicio. |
| `CP-PROD-04-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **No conforme (DEF-12)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-12 |
| `CP-PROD-04-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Vue:283 muestra 'No hay planificaciones de producción registradas.' (texto distinto al CU) y ningún test lo cubre. |
| `CP-PROD-05-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **No conforme (DEF-12)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-12 |
| `CP-PROD-05-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-13)** | — | DEF-13 |
| `CP-PROD-06-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-06-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | OP queda 'Pendiente por Insumos' sin reservas y se informan faltantes; la alerta a Compras ('orden_sin_insumos') la emite VigilanteDeAlertasService.php:66-78 de forma diferida y ningún test la cubre. |
| `CP-PROD-06-E2` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-06-E3` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | El bloqueo vive en StoreOrdenDeProduccionRequest.php:47 ('debe ser un producto terminado de origen Fabricado'); solo se prueba el filtro del servicio de artículos, no el rechazo en alta de OP. |
| `CP-PROD-07-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-07-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-08-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-08-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` | El servicio bloquea (GestionOrdenesDeProduccionService.php:547-556) pero no hay test PHP del rechazo; solo Vitest oculta la acción para En Curso. |
| `CP-PROD-08-E2` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Verifica el pase a 'Pendiente por Insumos' al no alcanzar el stock; no se prueba la alerta a Compras. |
| `CP-PROD-09-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-09-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` | — |
| `CP-PROD-10-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Filtra por estado y producto; fecha_desde/fecha_hasta existen en la query (Queries/*OrdenesDeProduccion*.php:23-24) pero sin test. |
| `CP-PROD-10-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Búsqueda sin coincidencias devuelve 0 filas; la UI muestra 'No hay órdenes para los filtros aplicados.' (Index.vue:710), distinto del texto del CU, sin test. |
| `CP-PROD-11-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **No conforme (DEF-11)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-11 |
| `CP-PROD-11-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-11-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-12-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-12-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-13-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-13-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **No conforme (DEF-10)** | JUnit `coverage/junit/php.xml` | DEF-10 |
| `CP-PROD-14-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-14-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-14-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-15-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-15-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-16-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-16-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-17-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-17-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-18-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-18-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-19-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-19-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Etapas/Index.vue:268 muestra 'No hay etapas de producción registradas.' pero ningún test lo cubre. |
| `CP-PROD-20-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-20-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-13)** | — | DEF-13 |
| `CP-PROD-21-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-21-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-21-E2` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | La regla existe (AsignarEtapaRequest.php:21, gt:0) pero ningún test envía tiempo 0 o negativo. |
| `CP-PROD-22-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-22-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-23-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-23-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Cronograma/Index.vue:352 muestra 'No hay órdenes de producción para programar.' sin test que lo cubra. |
| `CP-PROD-23-E2` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-23-E3` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-24-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-24-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Reglas required en StoreOperarioRequest.php:22-39 sin test de datos incompletos. |
| `CP-PROD-25-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-25-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-26-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-26-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Reglas required en UpdateOperarioRequest.php:41 sin test de datos incompletos. |
| `CP-PROD-27-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-27-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Operarios/Index.vue:244 muestra 'No hay operarios registrados.' sin test. |
| `CP-PROD-28-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-28-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **No conforme (DEF-13)** | — | DEF-13 |
| `CP-PROD-29-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-29-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-29-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-29-E3` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-29-E4` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-30-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-30-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | UpdateComponenteDeRecetaRequest.php:21 (gt:0) sin test de actualización con cantidad cero/negativa; el test de cero es solo de alta. |
| `CP-PROD-30-E2` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-31-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-31-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-32-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-32-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` | — |
| `CP-PROD-33-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-33-E1` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-34-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-34-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-PROD-34-E2` | 2026-12-02 | local | Alfa automatizada | 1/1 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-02-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-03-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-04-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **No conforme (DEF-16)** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-16 |
| `CP-MANT-05-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-06-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-07-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Baja del plan con mensaje 'Plan de mantenimiento eliminado.' y registro borrado. No hay test Vue de confirmacion de baja de plan (solo hay para intervenciones: 'deletes an intervention after confirming'); la UI de baja de plan no esta cubierta. |
| `CP-MANT-08-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-09-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-10-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-MANT-11-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-REP-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-USR-01-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-USR-01-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-USR-02-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-USR-02-E1` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |
| `CP-USR-03-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-USR-03-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | UpdateUsuarioRequest.php:37-41 exige nombre/email/rol/estado pero ningun test envia datos incompletos al update. |
| `CP-USR-04-N` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-USR-04-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Mensaje en resources/js/Pages/Usuarios/Index.vue:382 sin test. |
| `CP-USR-05-N` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-USR-05-E1` | 2026-12-02 | local | Alfa automatizada | No ejecutado: sin test automatizado | **Pendiente (manual)** | — | Mensaje en resources/js/Pages/Usuarios/Index.vue:381 sin test. |
| `CP-USR-06-N` | 2026-12-02 | local | Alfa automatizada | 4/4 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | Login redirige a /dashboard y queda autenticado; logout desautentica. No se asevera la habilitacion de modulos segun rol en este flujo. |
| `CP-USR-06-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | — |
| `CP-USR-06-E2` | 2026-12-02 | local | Alfa automatizada | 2/2 tests vinculados en verde | **Pasa parcial (resto manual)** | JUnit `coverage/junit/php.xml` | Inhabilitado no accede y la sesion abierta se cierra; el test no asevera el texto 'Tu cuenta está inhabilitada.' (EnsureUsuarioIsActive.php:30) en el login. |
| `CP-USR-07-N` | 2026-12-02 | local | Alfa automatizada | 5/6 tests vinculados en verde | **Falla** | JUnit `coverage/junit/e2e-sigpap_e2e.xml` + trazas y video en `coverage/e2e/sigpap_e2e/` · JUnit `coverage/junit/js.xml` · JUnit `coverage/junit/php.xml` | DEF-19 |
| `CP-USR-07-E1` | 2026-12-02 | local | Alfa automatizada | 3/3 tests vinculados en verde | **Pasa** | JUnit `coverage/junit/php.xml` | — |

## Beta

Pendiente. Depende del cliente. Protocolo, casos y acta (sin firmar) en `protocolo-beta.md`.

## Corridas

| Fecha | Commit | Dónde | Suite | Tests | Fallidos | Omitidos | Código de salida |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| 2026-12-02 | `2d43e59` | local | PHPUnit | 1278 | 0 | 0 | 0 |
| 2026-12-02 | `2d43e59` | local | Vitest | 342 | 0 | 0 | 0 |
| 2026-12-02 | `2d43e59` | local | pytest | 68 | 0 | 0 | 0 |
| 2026-12-02 | `7c113eb` | local | Playwright | 22 | 0 | 0 | 0 |

El CI (GitHub Actions) de esta rama **no se verificó** desde este entorno: no se hizo push. Los jobs `quality`, `ml-engine` y `e2e` corren al abrir el PR.

## Evidencia TDD (RED → GREEN)

Plan de pruebas §4.2. Un par de commits por regla nueva.

| Regla | Commit RED | Commit GREEN | Test |
| :--- | :--- | :--- | :--- |
| Desgaste y umbral de maquinaria | `472ba00` | `fc75337` | `tests/Unit/Modules/Produccion/DesgasteDeMaquinariaTest.php` |
| Interpretación del calendario laboral | `3b55943` | `5ad4f99` | `tests/Unit/Modules/Produccion/ParserDeCalendarioTest.php` |
| Urgencia de recomendaciones y tolerancia de reordenamiento | `011e109` | `c6674e3` | `tests/Unit/Modules/Predictivo/ReglasDeUrgenciaTest.php` |
| Puntaje de proveedores e informe multicriterio | `3280f2f` | `fb14249` | `tests/Unit/Modules/Compras/CalculadoraDePuntajeDeProveedorTest.php`, `PuntuadorMulticriterioTest.php` |

En cada par, el commit RED agrega solo el test y falla porque la clase todavía no existe (`Class "…" not found`); el commit GREEN extrae la clase y hace delegar a los Services. Los hashes corresponden a la rama `test/fase-1-unitarias` y pueden cambiar si se reescribe el historial antes de mergear.
