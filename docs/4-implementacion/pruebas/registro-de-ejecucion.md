# Registro de ejecución de pruebas — SIGPAP

> Plan de pruebas §8.3. Una fila por ejecución de un caso de aceptación o E2E.
> Las suites automatizadas (unitarias e integración) se registran por corrida de CI en la tabla de corridas.

## Ejecuciones de aceptación y E2E

| Caso | Fecha | Entorno | Ejecutó | Resultado obtenido | Estado | Evidencia | Defecto |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| — | — | — | — | — | — | — | — |

**Estado:** Pasa · Falla · Bloqueado. **Entorno:** local · staging · CI. **Evidencia:** enlace a captura, video, corrida de CI o acta firmada.

## Corridas de CI

Cada corrida publica en GitHub Actions el resumen de cobertura y los artefactos `reports-laravel-vue` y `reports-ml-engine`, con los reportes JUnit XML (`coverage/junit/`) y de cobertura (`coverage/php`, `coverage/js`, `coverage/ml`).

| Fecha | Commit | Corrida de CI | PHP (líneas) | Vue (líneas) | ML (líneas) | Tests fallidos |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| — | — | — | — | — | — | — |

## Evidencia TDD (RED → GREEN)

Plan de pruebas §4.2. Un par de commits por regla nueva.

| Regla | Commit RED | Commit GREEN | Test |
| :--- | :--- | :--- | :--- |
| Desgaste y umbral de maquinaria | `472ba00` | `fc75337` | `tests/Unit/Modules/Produccion/DesgasteDeMaquinariaTest.php` |
| Interpretación del calendario laboral | `3b55943` | `5ad4f99` | `tests/Unit/Modules/Produccion/ParserDeCalendarioTest.php` |
| Urgencia de recomendaciones y tolerancia de reordenamiento | `011e109` | `c6674e3` | `tests/Unit/Modules/Predictivo/ReglasDeUrgenciaTest.php` |
| Puntaje de proveedores e informe multicriterio | `3280f2f` | `fb14249` | `tests/Unit/Modules/Compras/CalculadoraDePuntajeDeProveedorTest.php`, `PuntuadorMulticriterioTest.php` |

En cada par, el commit RED agrega solo el test y falla porque la clase todavía no existe (`Class "…" not found`); el commit GREEN extrae la clase y hace delegar a los Services. Los hashes corresponden a la rama `test/fase-1-unitarias` y pueden cambiar si se reescribe el historial antes de mergear.
