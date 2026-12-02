# Casos de prueba — <Módulo>

> Plantilla de especificación de casos (plan de pruebas §8.2, basada en ISO/IEC/IEEE 29119-3).
> Copiar este archivo como `<modulo>.md` (por ejemplo `produccion.md`) y reemplazar los ejemplos.

## Casos de aceptación y E2E

Un bloque por caso. Los campos **Dado / Cuando / Entonces** se derivan de la Precondición, la Secuencia normal y la Postcondición del caso de uso; cada Excepción del CU genera un caso negativo.

### CP-<MODULO>-01 — <Nombre del caso>

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-<MOD>-NN` |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso · Valores límite · Tabla de decisión |
| **Prioridad** | Alta · Media · Baja |
| **Precondiciones (Dado)** | Estado inicial, rol y datos. |
| **Pasos (Cuando)** | 1. … <br> 2. … |
| **Datos de prueba** | Valores concretos usados. |
| **Resultado esperado (Entonces)** | Efecto observable y verificable. |
| **Automatización** | `tests/e2e/<archivo>.spec.ts` › `<nombre del test>`, o "manual" |

## Casos unitarios y de integración

El test automatizado es la especificación ("documentación viva"). Se registra una fila por caso que apunta al archivo y al método.

| ID | CU / contrato | Tipo | Técnica | Test automatizado |
| :--- | :--- | :--- | :--- | :--- |
| CP-<MODULO>-10 | `reservar` | Integración | Contrato entre módulos | `tests/Feature/Modules/<Modulo>/<Archivo>Test.php` › `test_<nombre>` |
| CP-<MODULO>-11 | `CU-<MOD>-NN` | Unitaria | Valores límite | `tests/Unit/Modules/<Modulo>/<Archivo>Test.php` › `test_<nombre>` |
