# Protocolo de pruebas Beta — SIGPAP

> Plan de pruebas §5.3 (modalidad Beta). **Estado: PENDIENTE.** La Beta depende del cliente y todavía no se ejecutó. El acta del final está **sin firmar**.

## 1. Objetivo

Validar con los usuarios reales de **Confort y Muebles** que el sistema satisface sus necesidades ("¿construimos el producto correcto?"). La Beta complementa a la Alfa: la Alfa la ejecuta el equipo y la Beta los usuarios del cliente, con sus datos y su forma de trabajo.

## 2. Participantes

| Rol en la Beta | Quién | Responsabilidad |
| :--- | :--- | :--- |
| Coordinador | Equipo de desarrollo | Prepara el entorno, guía la sesión, registra resultados y defectos. |
| Usuarios evaluadores | Personal de Confort y Muebles, uno por rol: Gerente, Supervisor de Producción, Encargado de Stock, Encargado de Compras y Administrador | Ejecutan los casos de su rol y dictaminan si el resultado es aceptable. |
| Responsable del cliente | A designar por Confort y Muebles | Firma el acta de aceptación. |

## 3. Entorno

- Entorno de pruebas separado de producción, con la misma versión que se va a entregar (commit indicado en el acta).
- Datos: catálogo y proveedores reales del cliente, o el historial de demostración (`ReinicioDeDatosSeeder`) si el cliente todavía no cargó datos.
- Un usuario por evaluador, con el rol que le corresponde. Las contraseñas las entrega el coordinador en la sesión; no se registran en este documento.

## 4. Casos a ejecutar

Los casos están especificados en `casos/<modulo>.md`. Cada evaluador ejecuta los de su rol:

| Rol | Casos |
| :--- | :--- |
| Supervisor de Producción | `CP-PROD-*` (secuencia normal de los 34 CU y sus excepciones) y `CP-MANT-*` |
| Encargado de Stock | `CP-INV-*` |
| Encargado de Compras | `CP-COM-*`, incluido el portal de proveedores (CU-COM-16 y CU-COM-17) con un proveedor de confianza |
| Gerente | `CP-PRED-*`, `CP-REP-01-N` y la consulta de `CP-AUD-01-N` |
| Administrador | `CP-USR-*` y `CP-AUD-01-N` |

**Prioridad:** primero los casos de secuencia normal de los módulos de prioridad Alta. Después los negativos y el resto de los módulos.

## 5. Procedimiento por caso

1. El coordinador prepara la **precondición** del caso (Dado).
2. El evaluador ejecuta los **pasos** (Cuando) sin ayuda, salvo para destrabar el entorno.
3. El evaluador compara lo que ve con el **resultado esperado** (Entonces) y dictamina **Acepta**, **Rechaza** u **Observa** (acepta con observación).
4. El coordinador anota el resultado en `registro-de-ejecucion.md` (sección Beta), con fecha, evaluador y evidencia: captura o video.
5. Un **Rechaza** abre un defecto con el ID del caso. El caso se repite cuando el defecto se corrige.

## 6. Criterio de aceptación de la Beta

- Todos los casos de secuencia normal de los módulos de prioridad Alta están **Aceptados**.
- No queda ningún defecto de severidad alta abierto.
- Las observaciones quedan registradas con su decisión: corregir antes de la entrega, o después.

## 7. Registro de resultados

| Caso | Fecha | Evaluador (rol) | Dictamen | Evidencia | Defecto / observación |
| :--- | :--- | :--- | :--- | :--- | :--- |
| — | — | — | — | — | — |

## 8. Acta de aceptación Beta

| Campo | Valor |
| :--- | :--- |
| Sistema | SIGPAP — versión (commit): ____________ |
| Fecha de la sesión | ____________ |
| Casos ejecutados / aceptados / rechazados / con observación | ____ / ____ / ____ / ____ |
| Defectos abiertos | ____________ |
| Dictamen | ☐ Aceptado ☐ Aceptado con observaciones ☐ Rechazado |

| Firma | Nombre | Rol | Fecha |
| :--- | :--- | :--- | :--- |
| Responsable del cliente (Confort y Muebles) | | | |
| Equipo de desarrollo | | | |

**Estado del acta: SIN FIRMAR.**
