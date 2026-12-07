# Casos de prueba — Auditoría

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Baja · **CU:** 1 · **Casos:** 1 (1 de secuencia normal, 0 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-AUD-01-N](#cp-aud-01-n) | `CU-AUD-01` | Normal | completa |

## Casos de aceptación y E2E

### CU-AUD-01 — Consultar Registro de Auditoría

#### CP-AUD-01-N — Secuencia normal de CU-AUD-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-AUD-01` Consultar Registro de Auditoría |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Baja |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con rol de Administrador o Gerente. |
| **Pasos (Cuando)** | 1. El usuario solicita acceder al Registro de Auditoría (Log del sistema).<br>2. El sistema despliega una grilla con los eventos críticos ordenados cronológicamente (Fecha, Hora, IP, Usuario, Acción).<br>3. El usuario ingresa parámetros de búsqueda (ej. filtrar por "Acciones del Encargado de Stock" entre dos fechas).<br>4. El usuario ejecuta la búsqueda.<br>5. El sistema procesa los filtros y actualiza el listado en pantalla con los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario obtiene el detalle de los eventos de auditoría que coinciden con los filtros aplicados. |
| **Automatización** | `tests/Feature/Modules/Auditoria/RegistroAuditoriaControllerTest.php::test_an_administrador_can_view_the_audit_log`<br>`tests/Feature/Modules/Auditoria/ConsultaAuditoriaServiceTest.php::test_listar_filters_by_date_range`<br>`resources/js/Pages/Auditoria/Index.test.ts › Auditoria Index page › renders each event with fecha, hora, usuario, accion and IP`<br>`tests/e2e/e2e-08-trazabilidad-auditoria.spec.ts › el cambio de un parámetro global queda registrado en la auditoría` |
| **Cobertura automatizada** | completa — Grilla con fecha, hora, usuario, accion e IP (Vue), orden cronologico descendente (EventosDeAuditoriaQueryTest::test_listar_paginates_25_events_ordered_by_fecha_hora_and_id_descending), filtro por usuario y rango de fechas en ConsultaAuditoriaServiceTest (test_listar_filters_by_usuario) y envio de filtros por router. |
