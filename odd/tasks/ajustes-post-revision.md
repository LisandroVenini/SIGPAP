# Ajustes de la revisión del sistema (Producción, Inventario, Predictivo)

Objetivo: resolver las observaciones de `Obsidian/Trabajo Final/7-Observaciones/Cosas a modificar.md` más los hallazgos derivados. Branch: `feat/ajustes-post-revision` (a crear). Delivery: `ask-on-risk`. Tests: `php artisan test --compact` y `npm run test:js`.

## Specs

### S1 — Filtros
"Arreglar todos los filtros: que la busqueda no difiera de mayusuclas o minusculas, que no haga falta tocar el boton filtar para que filtre"

### S2 — Toast
"Todos los mensajes de exito y demas deben cambiar a un componente toast que se muestre y se esconda."

### S3 — Enteros
"Todos los input de numeros que no van a tener decimales necesitamos que sean enteros". Supuesto: los insumos con unidad continua (m², kg, litros) conservan decimales; decide la unidad de medida.

### S4 — Estados de la orden
"falta estado de "pendiente de asignacion" o algo por el estilo, sino no se entiende cuando falta asignas recursos"
"falta estado de "pendiente de control de calidad" cuando se terminan todas las etapas de produccion y solo queda el control de calidad"

### S5 — Etapa ↔ maquinaria
"Esta faltando asignar que maquinaria se utiliza en que etapa, una relacion entre etapas y maquinaria en la bd."
- Una orden no puede iniciar sin tener asignadas las maquinarias para cada una de sus etapas.
- En el parte diario, al seleccionar la etapa solo se muestra la maquinaria de esa etapa.
- "etapa sin maquinaria no se puede registrar" — aclarado: se refiere al parte diario (L2).

### S6 — Barra de avance
"La barra de estado de avance de la orden de produccion debe ser porcentual y dividirse por la cantidad de etapas que tiene la orden y cuantas unidades tiene"

### S7 — Cierre de orden
"El input al cerrar la orden de produccion debe ser entero positivo"

### S8 — Control de calidad
"La interfaz del control de calidad debe cambiar [...] Necesitamos que sea al revez, que sea facil registar sin rechazos y si necesita seleccione para cargar rechazos."
El control sigue siendo por orden y por etapa (L2). Solo cambia la interfaz.

### S9 — Orden omitida sin explicación
"me la omitio sin dar alertas, solo salto un aviso que decia "Creadas: 0, pendientes por insumos: 0, omitidas: 1" sin darme explicacion de porque no se podria crear esa orden"
Caso: 415 banquetas alta eucalipto, con el stock que el usuario calculó suficiente, para dentro de 4 días y de 2 semanas. Hay que reproducirlo y corregir la causa.

### S10 — Insumos faltantes visibles
"Que deje ver que productos faltan en el estado pendiente por insumos orden de produccion"

### S11 — Parte diario
"la cantidad debe ser entero real y no decimal"
"No tiene que poder dejar seleccionar etapas que ya se terminaron. Una vez que se terminen todas las etapas de la orden ya no debe figurar para poder registrarle partes diarios"

### S12 — Cronograma
Copiar la UI de Stitch (P-09): órdenes, etapas, pendientes de insumo, asignadas, atrasadas; filtro por horas como el tablero predictivo.
"Que en el gantt solo salgan las ordenes de produccion basadas en el filtro aplicado"
"Que el cronograma del produccion sea correlativo al de analisis predictivo"

### S13 — Stock del producto terminado
"Al terminar una orden de produccion de un producto terminado no se suma al stock"

### S14 — Simulador (UI)
Copiar la UI de Stitch (BI-03 v2): Gantt con dónde entraría la orden y cómo se moverían las demás.

### S15 — Tablero predictivo (UI)
Copiar la UI de Stitch (BI-02): etapas y órdenes con porcentajes, días de retraso, cuellos de botella.

### S16 — Recomendaciones del motor
"adelantar x orden de produccion a tal dia para mitigar x dias de retraso o cosas asi"

### S17 — Posición de la orden simulada
"el usuario [...] pueda tomar la decision de no crear la orden simulada al principio, sino por ejemplo dejar las siguientes 2 ordenes como estan y crearla como tercer orden"

### Propuestas del asistente (pendientes de aprobación del usuario)
- P-A (ya cubierto por C5 y el tope de unidades pendientes): el parte diario no admite más unidades que las pendientes de la etapa.
- P-B (hecho, `4142d9b`): datos de demo de 1–2 meses (P9 de `modulo-predictivo.md`).
- P-C (hecho: `ProduccionBaseSeeder` y pivote sembrados): cerrar el refactor de seeders (`ProduccionBaseSeeder`) y sembrar la relación etapa ↔ maquinaria.
- P-D: corregir `docs/README.md` (Predictivo figura como no implementado).

## Tasks

- [x] A1 — S13: sumar al stock el producto terminado al cerrar la orden, vía `GestionProduccionTerminadaService` (Inventario) y movimiento de tipo `Producción terminada`. Inline. Commit `3f65037`.
- [x] A2 — S9, S10: el aviso de alta lista los insumos faltantes, el listado expone `insumos_faltantes` y el mensaje de reanudación nombra los insumos. Backend `9c89b68`; front `cb24758` (componente `InsumosFaltantes` y página partida en componentes). Inline.
- [x] A3 — S9: reproducido contra la base de desarrollo. No es un tema de plazos: para 415 unidades hacen falta 207,5 L de barniz (disponible 54,5), 498 m² de tabla (disponible 486,8) y 4.980 tornillos (disponible 4.868); la reserva es todo o nada y el modo "solo disponibles" descartaba la orden sin explicar. Resuelto por A2. Sin código propio.
- [x] B1 — S1: `ilike` en los scopes de búsqueda (`645db92`) y composable `useFiltrosEnVivo` aplicado en 17 listados (`34883cf`…`db37780`, `af26497`). Inline.
- [x] B2 — S2: `ToastContainer` global en `AppLayout`, alimentado por el flash y por los errores de negocio de página; banners eliminados de las páginas (`508aff4`…`e24cfc7`). Inline.
- [x] B3 — S3, S7, S11: B3a (`749677e`, `36f99e3`): cantidades de producto enteras en alta/modificación/cierre de orden, calidad, parte diario y simulador. B3b (`f336d54`, `769aede`, `b86093e`): columna `permite_decimales` en `unidades_de_medida` (migración con datos: continuas en true, el resto en false), regla `CantidadSegunUnidad` en los Form Requests de stock mínimo/máximo, ajuste, ingresos, solicitudes, cotización del portal, órdenes de compra y receta; la unidad se administra con una casilla y no se puede pasar a solo enteras si hay stock decimal. Inline.
- [x] C1 — S5: pivote `etapa_maquinaria` (migración nueva), alta/edición de maquinaria por etapa, `iniciar` exige cobertura de todas las etapas de la ruta y el parte diario exige una máquina de la etapa asignada a la orden. Backend `25b0e4d`, `45b95e9`; front `062f182`, `6447b40`. Inline.
- [x] C2 — S4: `Pendiente` pasó a llamarse `Pendiente de asignación` (migración de datos y default) y nuevo estado `Pendiente de control de calidad` que `GestionEstadoDeProduccionService::sincronizar` aplica tras cada parte diario o control de calidad (todas las etapas sin faltante y sin control de la última etapa u orden; los rechazos o el control lo devuelven a En Curso). Calidad y cierre aceptan ambos estados; el cronograma, el tablero y el dashboard lo cuentan como en producción. Commits `983ff4c`, `e1649ff`, `c525c66`, `39f4431`, `57f0abc`. Inline.
- [x] C3 — S8: interfaz de calidad invertida: un clic aprueba todo lo conformado, los rechazos aparecen con un interruptor (cantidad con tope, motivo obligatorio), el control se registra por orden o por etapa completa de una vez (migración `etapa_id` nullable en `controles_de_calidad`; las etapas controladas cuentan para los rechazos) y tras registrar se ofrece «Cerrar orden». Commits `95b679f`, `6885134`. Inline.
- [x] C4 — S6: componente `BarraDeAvance` proporcional al avance de cada etapa y de la orden, con `avance` expuesto por `GestionOrdenesDeProduccionService`. Commit `6af47a7`. Inline.
- [x] C5 — S11: el parte diario ya no ofrece órdenes terminadas ni etapas completas. Commit `522769a`. Inline.
- [x] D1 — S12: cronograma con chips de filtro rápido y vista por horas, inspirado en Stitch P-09. Commit `5855a31`.
- [x] D2 — S15: el tablero predictivo lista cada orden con su avance y su retraso proyectado (`OrdenesConRiesgo`). Commit `ef85412`. Equivalente funcional de BI-02, sin copiar el HTML de Stitch.
- [x] D3 — S14: el simulador muestra el cronograma con el pedido simulado resaltado. Commit `ef24208`.
- [x] E1 — S16: `RecomendarReordenamientosService` busca reordenamientos que reducen el retraso total sobre la proyección actual; el tablero los carga diferidos (`Inertia::defer`). Commit `8e547d7`.
- [x] E2 — S17: el simulador permite elegir la posición de la orden simulada en la cola. Commit `e28483f`.

## Log

- **L1** (pedido del usuario, verbatim): "comencemos generando un plan para hacer todas esas modificaciones y demas que capaz me saltee en esos modulos y a vos se te ocurren"
- **L2** (2026-11-30, correcciones del usuario, verbatim): "el control de calidad no va a ser solol al finalizar toda la orden, eso va a seguir como esta ahora que se puede hacer por orden y por etapa." / "Sobre tu pregunta, se refiere al parte diario." / "Los datos que hay en la base de datos no son importante, son datos de prueba asi que no te preocupes por borrarlos y eso"
- **L3** (hallazgos, verificados en código): `GestionCierreService::cerrar` no registra ingreso de stock (S13). `GestionOrdenesDeProduccionService::crear` en modo "solo disponibles" borra la orden y suma `omitidas` sin guardar los faltantes que `GestionReservasService::reservar` ya calcula (S9).
- **L4** (consecuencia de L2): al ser datos de prueba, C1 y C2 no migran datos; se regenera con seeders. Por eso P-C es prerrequisito: sin la relación etapa ↔ maquinaria sembrada, ninguna orden de demo puede iniciar.
- **L5** (A3, diagnóstico): con el stock actual el máximo producible de banqueta alta eucalipto es 119 unidades, limitado por el barniz (54,5 L / 0,5 L). La receta es 0,5 L barniz + 1,2 m² tabla + 12 tornillos por unidad.
- **L6** (bloqueo): `gga` falla con `Argument list too long` al revisar `resources/js/Pages/Produccion/OrdenesDeProduccion/Index.vue` (80 KB): el payload manda el archivo entero más `AGENTS.md` como un único argumento y supera `MAX_ARG_STRLEN` (128 KB). Sacar el bloque nuevo a un componente no alcanzó. Resuelto (L8): se partió la página.
- **L7** (higiene): el hook `gga` contamina el índice con blobs inexistentes aun con PASSED; remedio documentado en Engram #801: `git read-tree HEAD`, volver a stagear el slice y commitear con la cache.
- **L8** (2026-11-29, decisión del usuario: "Partir la página"): `Index.vue` pasó de 80 KB a 35 KB al extraer a `Components/Produccion/` los formularios de cada drawer (nueva, modificar, anular, asignar, calidad, cerrar, posponer, reanudar), el detalle de etapas y piezas compartidas (`ErroresDeFormulario`, `PieDeFormulario`, tipos en `ordenes.ts`). Cada formulario es dueño de su `useForm`; los tests de la página no cambiaron y pasan (102 de Vitest). Commit `cb24758`. Fase A cerrada.
- **L9** (2026-11-29, B1-B3a): gga rechazó una vez por timeout del proveedor (300 s) con slices de ~60 KB: se reintenta o se divide el slice. La clave de error `estado` es ambigua (campo en Reportes y Cronograma, negocio en órdenes): en esas pantallas el error sale inline y como toast. `Portal/Cotizacion.test.ts` falla desde antes (no es de esta feature).
- **L10** (2026-11-30, C1): la cobertura se valida en `iniciar` y no en `asignar` (se puede asignar parcialmente y el formulario avisa qué etapas faltan). `HojaDeRutaQuery::etapasSinMaquinaria` resuelve la consulta (gga rechazó dejarla en el Service). El commit `45b95e9` arrastró también el slice de parte diario y seeder (índice sucio) aunque su mensaje solo menciona `iniciar`. El seeder asigna una máquina por etapa a cada orden Asignada/EnCurso/Cerrada/Pospuesta y la Lijadora orbital quedó con desgaste 380 para no bloquearse sola.
- **L11** (2026-11-30, C2): gga exigió reemplazar `CronogramaQuery` por el scope `activasEnElCronograma` del modelo y pasar los estados de Reportes desde el backend (`estadosDeProduccion`). El predicado `enProduccion` del front vive en `lib/estadosDeOrden.ts`. El seeder agrega una orden de 6 unidades con todas las etapas hechas y sin calidad, que queda en `Pendiente de control de calidad`.
- **L12** (2026-11-30, Fase 1): C3–C5, D1–D3, E1, E2 y las propuestas P-B, P-C, P-D terminadas. P-A ya estaba cubierta. `HistorialProduccionSeeder` (opt-in: `php artisan db:seed --class="App\\Modules\\Produccion\\Database\\Seeders\\HistorialProduccionSeeder"`) siembra 24 órdenes cerradas en ~58 días con partes fechados, retrasos variables y rechazos con retrabajo; reserva insumos por orden y repone stock vía `InventarioHistorialSeeder`. No se agregó a `DatabaseSeeder` para no inflar el stock del demo habitual. `docs/README.md` ya marca Predictivo y Disponibilidad de compra como implementados.
- **L13** (2026-11-30, verificación final de la Fase 1): `php artisan test --compact`: 957 pasaron, 0 fallaron (3599 aserciones). `npm run test:js`: 299 pasaron, 1 falló: `Portal/Cotizacion.test.ts > submits the quoted prices for every line` (el payload sale con `fecha_prometida: ""` en lugar de las fechas del fixture; archivo sin cambios en esta rama, falla desde antes y depende de la fecha actual). `vue-tsc --noEmit`: 0 errores. ESLint: sin hallazgos.
- **L14** (2026-11-30, Fase 2, sin código ni commits): plan de recomendaciones del DSS en `docs/plan-recomendaciones-dss.md` (sin commitear). Propone 9 recomendaciones (R1 reordenar la cola, R2 pedir insumo a tiempo, R3 veredicto del pedido urgente, R4 fecha de entrega segura, R5 maquinaria sin cuello de botella, R6 mantenimiento en ventana de baja carga, R7 cambio de proveedor por puntualidad, R8 foco en calidad, R9 horas extra), un «Centro de recomendaciones», 11 alternativas con valor, esfuerzo y módulos (MVP sugerido A1+A2+A3+A5, ~10 días) y 9 decisiones para el usuario (D1–D9).
- **L15** (2026-11-30, Fase 3, sin código ni commits): rediseño visual publicado como Design canvas privado: https://claude.ai/artifact/HstegnfkVMJVjNtbPUugTj. Representa las 33 páginas de `resources/js/Pages` (todas las rutas GET de `route:list` salvo `reportes/exportar`, que descarga un archivo), más 2 pantallas nuevas (Centro de recomendaciones y el panel de calidad invertido C3 como drawer) y 2 componentes compartidos (barra lateral y barra superior). Es una propuesta estática de escritorio con el lenguaje Salvia & Teja del proyecto Stitch; propone pasar de la navegación superior actual a una barra lateral.
- **L16** (resumen final, actualizado tras el aviso del hook): HECHO: Fase 1 completa (A1–A3, B1, B2, B3 con B3b, C1–C5, D1–D3, E1, E2, P-B, P-C, P-D; P-A ya cubierta), Fase 2 y Fase 3 entregadas. `Portal/Cotizacion.test.ts` fallaba porque su fixture tenía el vencimiento fijo `2026-11-30` y las fechas de los renglones se calculan desde hoy (hoy+3 superaba el máximo); ahora el vencimiento es relativo (`7031a8a`). VERIFICADO: PHPUnit 964/964; Vitest 303/303; vue-tsc y ESLint sin hallazgos. NO verificado: el aspecto visual del artifact de la Fase 3 (publicado sin abrirlo ni capturarlo) y los portales/recepciones con unidades enteras en el navegador. PENDIENTE: decidir las preguntas siguientes; la disponibilidad del portal (`cantidad_disponible`) y los datos de simulación no validan unidad todavía.
- **L17** (2026-11-30, respuestas del usuario a las preguntas): (1) lista de unidades continuas confirmada; (2) el historial de demo queda opt-in en seeders aparte (`InventarioHistorialSeeder` y `HistorialProduccionSeeder`), fuera de `DatabaseSeeder`: ya era así; (3) el test del portal se corrige en esta rama: ya hecho en `7031a8a`; (4) y (5) quedan como están; (6) se conserva la navegación superior y todavía no se implementa la nueva UI; (7) se implementan R1 (en el simulador), R2 y R3: plan en `docs/plan-implementacion-recomendaciones-r1-r3.md` (pendiente de aprobación, sin código).
- **L18** (2026-11-30, decisión del usuario: "vamos a incluir la tabla y la nueva interfaz de recomendaciones"): el plan `docs/plan-implementacion-recomendaciones-r1-r3.md` se reescribió con tabla `recomendaciones` en Predictivo, ciclo de vida (nueva/aceptada/descartada/vencida), Centro de recomendaciones con estilos actuales, y R3, R1 y R2 persistidos. Estimación 12–15 días. Pendiente de aprobación, sin código.

- **L19** (2026-11-30, el usuario aprobó el plan: "Aprobado, empezá"): implementado en la rama `feat/ajustes-post-revision` en 11 commits (`113c5c0` tabla, `d7fdc3c` ciclo de vida, `434dc7d` Centro, `745c97c` simulación sin guardar, `aa67471` veredicto R3, `b802662` precarga de la orden, `aab218e`/`301bb89` R1 backend, `3d2b582`/`01fb446` R1 en simulador y tablero, `7478a62` p80 de Compras, `54668ae` R2 backend, `a37c3d3` R2 en el tablero). VERIFICADO: PHPUnit 1051/1051; Vitest 325/325; vue-tsc, ESLint y Pint sin hallazgos. Prettier marca `resources/js/Pages/Alertas/Index.test.ts`, archivo ajeno a este trabajo (sin tocar). NO verificado en el navegador: el Centro, el panel de R1 del simulador, el diálogo de aplicar y la columna de fecha prudente del tablero. Desvíos del plan en `docs/plan-implementacion-recomendaciones-r1-r3.md`.

- **L20** (2026-11-30, el usuario pidió: "dale al gerente el permiso de producción"): el Gerente recibe `produccion.gestionar` en `PermissionSeeder`. Efecto: aplica R1 y gestiona producción completa (etapas, máquinas, operarios, órdenes, planes de mantenimiento, planificación) y ve los resúmenes de producción y mantenimiento del panel. Se actualizaron los 10 tests que fijaban lo contrario. El Supervisor sigue sin `predictivo.simular`.

- **L21** (2026-11-30, el usuario pidió: "agregá el contador de recomendaciones nuevas en el menú y los dos problemas de gga"): (a) contador `recomendaciones_nuevas` compartido por Inertia (solo cuenta los tipos que el usuario ve) y mostrado en el grupo «Predictivo» y en «Recomendaciones»; (b) `alertas.gestionar` ahora se verifica en `ReglaDeAlertaPolicy` (gestiona reglas de cualquier módulo); (c) `usuarios.gestionar` se crea en el seeder y se asigna al Administrador, con un test que exige que todo permiso de `ModuloDeAlerta` exista tras sembrar. Queda sin hacer el `Permiso` enum que sugirió gga como fuente única de nombres.

## Preguntas pendientes

1. **Veredictos de rechazo (R3)** no se guardan como recomendación (no hay nada que aplicar). ¿Se quiere dejar registro de los rechazos?
