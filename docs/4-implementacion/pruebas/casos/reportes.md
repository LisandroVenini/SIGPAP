# Casos de prueba — Reportes

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Media · **CU:** 1 · **Casos:** 1 (1 de secuencia normal, 0 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-REP-01-N](#cp-rep-01-n) | `CU-REP-01` | Normal | completa |

## Casos de aceptación y E2E

### CU-REP-01 — Generar Reportes

#### CP-REP-01-N — Secuencia normal de CU-REP-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-REP-01` Generar Reportes |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Media |
| **Precondiciones (Dado)** | El usuario tiene los permisos adecuados para el área de la cual solicita el reporte. |
| **Pasos (Cuando)** | 1. El usuario ingresa al generador de reportes.<br>2. El sistema muestra los tipos de reportes disponibles (ej. Producción, Inventario, Compras).<br>3. El usuario selecciona un tipo de reporte, define el rango de fechas y parámetros específicos.<br>4. El usuario presiona "Generar y Exportar".<br>5. El sistema consulta la base de datos, consolida la información y genera el archivo en el formato deseado (PDF o Excel).<br>6. El sistema presenta el reporte en pantalla con la opción de descargar. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El reporte queda generado y disponible para su visualización y descarga en el formato elegido. |
| **Automatización** | `tests/Feature/Modules/Reportes/ReporteControllerTest.php::test_the_index_builds_a_preview_when_filters_are_present`<br>`tests/Feature/Modules/Reportes/ReporteControllerTest.php::test_exporting_a_pdf_returns_an_application_pdf_download`<br>`tests/Feature/Modules/Reportes/ReporteControllerTest.php::test_exporting_an_xlsx_returns_a_spreadsheet_download` |
| **Cobertura automatizada** | completa — Tipos disponibles segun permisos (test_an_administrador_sees_every_available_report_type_on_the_index), filtros por rango y vista previa en pantalla, exportacion PDF (%PDF) y XLSX (download). UI: Reportes/Index.test.ts › renders the PDF and Excel download links with the current filters. |
