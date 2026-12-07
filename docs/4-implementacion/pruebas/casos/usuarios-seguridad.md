# Casos de prueba — Usuarios y Seguridad

> Especificación de casos de aceptación (plan de pruebas §5.3 y §8.2, plantilla `_plantilla.md`).
> Derivados de `docs/1-requisitos/casos-de-uso/`: **Dado** = Precondición, **Cuando** = Secuencia normal,
> **Entonces** = Postcondición; cada Excepción de un CU de prioridad Alta genera un caso negativo.
> El resultado de cada ejecución no va aquí: está en `../registro-de-ejecucion.md` y en la matriz de `../informe-de-pruebas.md`.

**Prioridad del módulo:** Alta · **CU:** 7 · **Casos:** 15 (7 de secuencia normal, 8 negativos)

## Resumen

| Caso | CU | Tipo | Cobertura automatizada |
| :--- | :--- | :--- | :--- |
| [CP-USR-01-N](#cp-usr-01-n) | `CU-USR-01` | Normal | completa |
| [CP-USR-01-E1](#cp-usr-01-e1) | `CU-USR-01` | Excepción (paso 6) | completa |
| [CP-USR-02-N](#cp-usr-02-n) | `CU-USR-02` | Normal | completa |
| [CP-USR-02-E1](#cp-usr-02-e1) | `CU-USR-02` | Excepción (paso 6) | completa |
| [CP-USR-03-N](#cp-usr-03-n) | `CU-USR-03` | Normal | completa |
| [CP-USR-03-E1](#cp-usr-03-e1) | `CU-USR-03` | Excepción (paso 7) | ninguna |
| [CP-USR-04-N](#cp-usr-04-n) | `CU-USR-04` | Normal | completa |
| [CP-USR-04-E1](#cp-usr-04-e1) | `CU-USR-04` | Excepción (paso 2) | ninguna |
| [CP-USR-05-N](#cp-usr-05-n) | `CU-USR-05` | Normal | completa |
| [CP-USR-05-E1](#cp-usr-05-e1) | `CU-USR-05` | Excepción (paso 5) | ninguna |
| [CP-USR-06-N](#cp-usr-06-n) | `CU-USR-06` | Normal | parcial |
| [CP-USR-06-E1](#cp-usr-06-e1) | `CU-USR-06` | Excepción (paso 3) | completa |
| [CP-USR-06-E2](#cp-usr-06-e2) | `CU-USR-06` | Excepción (paso 3) | parcial |
| [CP-USR-07-N](#cp-usr-07-n) | `CU-USR-07` | Normal | parcial |
| [CP-USR-07-E1](#cp-usr-07-e1) | `CU-USR-07` | Excepción (paso 4) | completa |

## Casos de aceptación y E2E

### CU-USR-01 — Alta de Usuario

#### CP-USR-01-N — Secuencia normal de CU-USR-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-01` Alta de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona "Registrar nuevo usuario".<br>4. El Administrador ingresa los datos personales (Nombre, Email), define una contraseña temporal y selecciona el Nivel de Acceso/Rol.<br>5. El Administrador confirma el guardado.<br>6. El sistema valida que el email no esté en uso y crea la cuenta.<br>7. El sistema informa del éxito y actualiza la lista. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El nuevo usuario queda habilitado para iniciar sesión y operar los módulos según su rol. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_an_administrador_can_create_a_usuario`<br>`tests/Feature/Modules/Usuarios/GestionUsuariosServiceTest.php::test_crear_persists_the_usuario_with_role_and_audits`<br>`resources/js/Pages/Usuarios/Index.test.ts › Usuarios Index page › opens the create drawer and posts a new usuario` |
| **Cobertura automatizada** | completa — Alta con nombre, email, contrasena y rol; asigna rol, audita y redirige al listado. |

#### CP-USR-01-E1 — Excepción del paso 6 de CU-USR-01

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-01` Alta de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona "Registrar nuevo usuario".<br>4. El Administrador ingresa los datos personales (Nombre, Email), define una contraseña temporal y selecciona el Nivel de Acceso/Rol.<br>5. El Administrador confirma el guardado.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el correo ingresado ya pertenece a otro usuario, el sistema bloquea el registro y solicita un email diferente. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_a_duplicate_email_is_rejected`<br>`tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_a_duplicate_email_ignoring_case_is_rejected` |
| **Cobertura automatizada** | completa — Email duplicado (incluso con otra capitalizacion) da error en email y no crea usuario. |

### CU-USR-02 — Baja de Usuario

#### CP-USR-02-N — Secuencia normal de CU-USR-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-02` Baja de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. El usuario a inhabilitar existe en el sistema. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona un usuario y elige la opción "Inhabilitar Usuario".<br>4. El sistema solicita la confirmación de la baja.<br>5. El Administrador confirma la operación.<br>6. El sistema realiza una baja lógica: el usuario ya no puede iniciar sesión, pero su historial se mantiene intacto en la auditoría.<br>7. El sistema informa al Administrador que la inhabilitación se completó con éxito y actualiza el listado. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario queda inhabilitado y no puede volver a iniciar sesión, conservando su historial de auditoría. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_an_administrador_can_toggle_a_usuario_state`<br>`tests/Feature/Modules/Usuarios/GestionUsuariosServiceTest.php::test_alternar_estado_inhabilitates_and_audits`<br>`tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_an_inhabilitado_usuario_cannot_authenticate` |
| **Cobertura automatizada** | completa — Inhabilitar cambia estado (baja logica, sin borrar), audita y el usuario ya no puede iniciar sesion. Confirmacion previa solo en UI. |

#### CP-USR-02-E1 — Excepción del paso 6 de CU-USR-02

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-02` Baja de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. El usuario a inhabilitar existe en el sistema. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona un usuario y elige la opción "Inhabilitar Usuario".<br>4. El sistema solicita la confirmación de la baja.<br>5. El Administrador confirma la operación.<br>6. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el Administrador intenta inhabilitarse a sí mismo, el sistema bloquea la operación e informa que no es posible. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_an_administrador_cannot_inhabilitate_self`<br>`tests/Feature/Modules/Usuarios/GestionUsuariosServiceTest.php::test_an_administrador_cannot_inhabilitate_self` |
| **Cobertura automatizada** | completa — Auto-inhabilitacion bloqueada con error en estado; el admin sigue Activo. |

### CU-USR-03 — Modificación de Usuario

#### CP-USR-03-N — Secuencia normal de CU-USR-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-03` Modificación de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. El usuario a modificar existe en el sistema. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona un usuario y elige la opción "Editar".<br>4. El sistema carga los datos del usuario en el formulario para su edición.<br>5. El Administrador modifica el rol del usuario o fuerza un blanqueo de contraseña.<br>6. El Administrador confirma la operación.<br>7. El sistema valida los datos y actualiza el registro.<br>8. El sistema informa al Administrador que la modificación se completó con éxito. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario queda actualizado con su nuevo rol o contraseña. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_an_administrador_can_update_a_usuario`<br>`tests/Feature/Modules/Usuarios/GestionUsuariosServiceTest.php::test_actualizar_updates_role_password_and_state_and_audits`<br>`resources/js/Pages/Usuarios/Index.test.ts › Usuarios Index page › opens the edit drawer and puts the changes` |
| **Cobertura automatizada** | completa — Cambio de rol y blanqueo de contrasena (hash verificado) con auditoria. |

#### CP-USR-03-E1 — Excepción del paso 7 de CU-USR-03

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-03` Modificación de Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. El usuario a modificar existe en el sistema. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios registrados.<br>3. El Administrador selecciona un usuario y elige la opción "Editar".<br>4. El sistema carga los datos del usuario en el formulario para su edición.<br>5. El Administrador modifica el rol del usuario o fuerza un blanqueo de contraseña.<br>6. El Administrador confirma la operación.<br>7. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si los datos modificados quedan incompletos, el sistema bloquea el guardado e informa al Administrador. |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — UpdateUsuarioRequest.php:37-41 exige nombre/email/rol/estado pero ningun test envia datos incompletos al update. |

### CU-USR-04 — Listado de Usuarios

#### CP-USR-04-N — Secuencia normal de CU-USR-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-04` Listado de Usuarios |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios, mostrando para cada uno su nombre, email, rol y estado (activo/inhabilitado). |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El Administrador visualiza el listado de usuarios del sistema. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuarioControllerTest.php::test_an_administrador_can_list_usuarios`<br>`resources/js/Pages/Usuarios/Index.test.ts › Usuarios Index page › renders the users with their role and state` |
| **Cobertura automatizada** | completa — Listado Inertia y render de usuarios con rol y estado. |

#### CP-USR-04-E1 — Excepción del paso 2 de CU-USR-04

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-04` Listado de Usuarios |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen usuarios registrados, el sistema muestra el mensaje "No hay usuarios registrados". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Mensaje en resources/js/Pages/Usuarios/Index.vue:382 sin test. |

### CU-USR-05 — Buscar Usuario

#### CP-USR-05-N — Secuencia normal de CU-USR-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-05` Buscar Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios y un campo de búsqueda.<br>3. El Administrador ingresa un criterio de búsqueda (ej. nombre, email o rol).<br>4. El Administrador ejecuta la búsqueda.<br>5. El sistema filtra los usuarios y muestra los resultados coincidentes. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El Administrador visualiza los usuarios que coinciden con el criterio ingresado. |
| **Automatización** | `tests/Feature/Modules/Usuarios/UsuariosQueryTest.php::test_listar_filters_by_search_role_and_state`<br>`tests/Feature/Modules/Usuarios/GestionUsuariosServiceTest.php::test_listar_filters_by_search_and_role`<br>`resources/js/Pages/Usuarios/Index.test.ts › Usuarios Index page › applies the filters through the router` |
| **Cobertura automatizada** | completa — Filtro por nombre/email, rol y estado en query/servicio; Vue dispara la busqueda. |

#### CP-USR-05-E1 — Excepción del paso 5 de CU-USR-05

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-05` Buscar Usuario |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El Administrador solicita al sistema acceder al gestor de usuarios.<br>2. El sistema presenta el listado de usuarios y un campo de búsqueda.<br>3. El Administrador ingresa un criterio de búsqueda (ej. nombre, email o rol).<br>4. El Administrador ejecuta la búsqueda.<br>5. Se da la condición de la excepción. |
| **Datos de prueba** | A definir en la ejecución manual (Alfa/Beta) |
| **Resultado esperado (Entonces)** | Si no existen usuarios que coincidan con el criterio, el sistema muestra el mensaje "No se encontraron usuarios para el criterio especificado". |
| **Automatización** | Manual (sin test automatizado) |
| **Cobertura automatizada** | ninguna — Mensaje en resources/js/Pages/Usuarios/Index.vue:381 sin test. |

### CU-USR-06 — Iniciar/Cerrar Sesión

#### CP-USR-06-N — Secuencia normal de CU-USR-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-06` Iniciar/Cerrar Sesión |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario existe en el sistema y se encuentra en estado activo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema iniciar sesión.<br>2. El usuario ingresa su email y contraseña.<br>3. El sistema valida las credenciales y carga el rol del usuario.<br>4. El sistema habilita los módulos correspondientes a su rol y muestra la pantalla principal.<br>5. Al finalizar, el usuario solicita cerrar sesión.<br>6. El sistema finaliza la sesión activa del usuario. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El usuario queda autenticado (al iniciar) y desautenticado (al cerrar), con acceso limitado según su rol. |
| **Automatización** | `tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_a_usuario_can_authenticate_with_the_domain_password_column`<br>`tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_a_usuario_can_logout`<br>`resources/js/Pages/Auth/Login.test.ts › Login page › posts the credentials and resets the password on finish`<br>`tests/e2e/e2e-01-acceso-por-rol.spec.ts › inicia sesión y solo entra a sus áreas` |
| **Cobertura automatizada** | parcial — Login redirige a /dashboard y queda autenticado; logout desautentica. No se asevera la habilitacion de modulos segun rol en este flujo. |

#### CP-USR-06-E1 — Excepción del paso 3 de CU-USR-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-06` Iniciar/Cerrar Sesión |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario existe en el sistema y se encuentra en estado activo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema iniciar sesión.<br>2. El usuario ingresa su email y contraseña.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si las credenciales son inválidas, el sistema muestra un error de autenticación y no concede el acceso. |
| **Automatización** | `tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_a_usuario_cannot_authenticate_with_an_invalid_password`<br>`resources/js/Pages/Auth/Login.test.ts › Login page › renders validation errors`<br>`tests/e2e/e2e-01-acceso-por-rol.spec.ts › credenciales inválidas: el login rechaza y no abre sesión` |
| **Cobertura automatizada** | completa — Credenciales invalidas: error en email y sigue invitado. |

#### CP-USR-06-E2 — Excepción del paso 3 de CU-USR-06

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-06` Iniciar/Cerrar Sesión |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario existe en el sistema y se encuentra en estado activo. |
| **Pasos (Cuando)** | 1. El usuario solicita al sistema iniciar sesión.<br>2. El usuario ingresa su email y contraseña.<br>3. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario está inhabilitado, el sistema bloquea el acceso y muestra un mensaje informando que la cuenta fue desactivada. |
| **Automatización** | `tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_an_inhabilitado_usuario_cannot_authenticate`<br>`tests/Feature/Modules/Usuarios/AuthenticationTest.php::test_an_inhabilitado_usuario_with_an_open_session_is_logged_out` |
| **Cobertura automatizada** | parcial — Inhabilitado no accede y la sesion abierta se cierra; el test no asevera el texto 'Tu cuenta está inhabilitada.' (EnsureUsuarioIsActive.php:30) en el login. |

### CU-USR-07 — Configurar Parámetros del Sistema

#### CP-USR-07-N — Secuencia normal de CU-USR-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-07` Configurar Parámetros del Sistema |
| **Tipo** | Aceptación · E2E |
| **Técnica** | Caso de uso (secuencia normal) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la vista de "Configuración del Sistema".<br>2. El sistema muestra los parámetros globales agrupados por categoría (Producción, Compras, Motor Predictivo). La categoría Compras incluye los criterios de adjudicación: cota máxima de compra directa, pesos del Informe Multicriterio y umbral de tolerancia de disponibilidad.<br>3. El usuario modifica un parámetro (ej. cambiar los días estándar de vigencia de una Solicitud de Cotización de 7 a 5 días) y presiona "Guardar Cambios".<br>4. El sistema valida el formato de los datos ingresados.<br>5. El sistema sobrescribe los parámetros y notifica que los cambios se aplicaron correctamente. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | El sistema adopta las nuevas variables de configuración para su funcionamiento. |
| **Automatización** | `tests/Feature/Modules/Usuarios/ConfiguracionTest.php::test_an_administrador_can_update_parameters_and_the_change_is_audited`<br>`tests/Feature/Modules/Usuarios/ConfiguracionTest.php::test_an_administrador_can_view_and_edit_the_configuration`<br>`resources/js/Pages/Usuarios/Configuracion.test.ts › Configuracion page › renders one section per categoria with its inputs`<br>`tests/e2e/e2e-08-trazabilidad-auditoria.spec.ts › el cambio de un parámetro global queda registrado en la auditoría`<br>`tests/e2e/e2e-08-trazabilidad-auditoria.spec.ts › el parámetro numérico compras_ranking_ventana_meses editado se guarda`<br>`tests/e2e/e2e-08-trazabilidad-auditoria.spec.ts › el parámetro numérico prod_umbral_calidad editado se guarda` |
| **Cobertura automatizada** | parcial — Vista agrupada por categoria, update de compras_vigencia_cotizacion_dias (valor persistido y auditado). La categoria Motor Predictivo y los parametros de adjudicacion se cubren solo parcialmente (ConfiguracionMulticriterioTest/RankingTest). |

#### CP-USR-07-E1 — Excepción del paso 4 de CU-USR-07

| Campo | Contenido |
| :--- | :--- |
| **CU / contrato** | `CU-USR-07` Configurar Parámetros del Sistema |
| **Tipo** | Aceptación |
| **Técnica** | Caso de uso (excepción) |
| **Prioridad** | Alta |
| **Precondiciones (Dado)** | El usuario ha iniciado sesión con el rol de Administrador. |
| **Pasos (Cuando)** | 1. El usuario ingresa a la vista de "Configuración del Sistema".<br>2. El sistema muestra los parámetros globales agrupados por categoría (Producción, Compras, Motor Predictivo). La categoría Compras incluye los criterios de adjudicación: cota máxima de compra directa, pesos del Informe Multicriterio y umbral de tolerancia de disponibilidad.<br>3. El usuario modifica un parámetro (ej. cambiar los días estándar de vigencia de una Solicitud de Cotización de 7 a 5 días) y presiona "Guardar Cambios".<br>4. Se da la condición de la excepción. |
| **Datos de prueba** | Los del test vinculado |
| **Resultado esperado (Entonces)** | Si el usuario ingresa valores incompatibles, el sistema rechaza el cambio indicando el campo erróneo. |
| **Automatización** | `tests/Feature/Modules/Usuarios/ConfiguracionMulticriterioTest.php::test_a_weight_outside_the_zero_one_range_is_rejected`<br>`tests/Feature/Modules/Usuarios/ConfiguracionRankingTest.php::test_a_window_outside_the_allowed_range_is_rejected`<br>`tests/Feature/Modules/Usuarios/ParametroGlobalServiceTest.php::test_actualizar_rejects_an_unknown_key_and_rolls_back` |
| **Cobertura automatizada** | completa — Valores fuera de rango o no numericos rechazados con error sobre el campo parametros.<clave>; clave desconocida revierte. |
