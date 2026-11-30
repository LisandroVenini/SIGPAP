# Plan de implementación: centro de recomendaciones, R3, R1 y R2

> Estado: **implementado** (2026-11-30) en la rama `feat/ajustes-post-revision`. Las diferencias respecto del plan original están en la sección «Desvíos respecto del plan» al final.
> Alcance fijado por el usuario: se implementan la **tabla de recomendaciones**, la **interfaz de recomendaciones** (Centro de recomendaciones) y las recomendaciones **R3, R1 y R2** de `docs/plan-recomendaciones-dss.md`. R1 también se muestra en el simulador. La navegación superior se mantiene y el rediseño global (Salvia & Teja) **no** forma parte de este plan.

## 1. Decisiones asumidas

| # | Decisión | Motivo |
| --- | --- | --- |
| S1 | La tabla `recomendaciones` vive en el **módulo Predictivo** (D1 opción a). | Las tres reglas se calculan en Predictivo. Si en el futuro otro módulo emite recomendaciones, se mueve a `Shared/Recomendaciones` con el mismo esquema. |
| S2 | La interfaz nueva usa **los componentes y estilos actuales** (tablas, drawers, badges, toasts). | Respuesta 6: la nueva UI global todavía no se implementa. |
| S3 | **Aplicar pide confirmación explícita** (D3) y siempre pasa por el Service público del módulo dueño. | Regla 5 de `AGENTS.md`; la acción queda auditada. |
| S4 | **Visibilidad por permiso** (D4): R1 → `produccion.gestionar`, R2 → `compras.gestionar`, R3 → `predictivo.simular`; quien tiene `predictivo.consultar` ve todas en modo lectura. | Reutiliza permisos existentes, sin roles nuevos. |
| S5 | **El motivo de descarte es opcional**, elegido de una lista corta (D7). | Da datos para ajustar umbrales sin frenar al usuario. |
| S6 | **Sin alertas por recomendación** en esta etapa (D9). | Evita duplicar lo que ya avisan `quiebre_de_stock` y `cuello_de_botella_predictivo`. |
| S7 | **El motor Python no se toca.** Las reglas son deterministas en Laravel. | Regla 6. |

## 2. Fundación: tabla, ciclo de vida y Service

### 2.1 Esquema (`recomendaciones`, migración nueva)

| Columna | Tipo | Uso |
| --- | --- | --- |
| `tipo` | string (`reordenar_cola`, `pedir_insumo`, `veredicto_pedido`) | Enum `TipoRecomendacion` |
| `clave` | string | Identidad lógica: `r1:orden:12`, `r2:articulo:7`, `r3:escenario:40` |
| `estado` | string (`nueva`, `aceptada`, `descartada`, `vencida`) | Enum `EstadoRecomendacion` |
| `urgencia` | string (`alta`, `media`, `baja`) | Orden y color en la interfaz |
| `titulo`, `mensaje` | string, text | Acción y motivo en lenguaje llano |
| `impacto_dias` | decimal nullable | Días de retraso evitados o en riesgo |
| `accion` | json | Parámetros para aplicar (prioridad destino, solicitud, etc.) |
| `evidencia` | json | Datos que dispararon la regla y parámetros usados |
| `firma` | string | Hash del estado de origen (cola o stock); si cambió, no se aplica |
| `orden_de_produccion_id`, `articulo_id`, `escenario_de_simulacion_id` | FK nullables | Referencias, como en `alertas` |
| `vence_en` | timestamp | Vigencia (`predictivo_reco_vigencia_horas`, 24) |
| `decidida_por`, `decidida_en`, `motivo_descarte`, `detalle_descarte` | nullables | Trazabilidad de la decisión |

Índices: `(estado, tipo)` y un **índice único parcial** sobre `clave` donde `estado = 'nueva'`, para que no haya dos recomendaciones vivas iguales.

### 2.2 Ciclo de vida

- **Sincronizar** (como `AlertaService::sincronizarPorTipo`): cada regla devuelve el conjunto de recomendaciones vigentes. Las nuevas se crean, las existentes se actualizan (mensaje, impacto, firma) y las que ya no aplican pasan a `vencida`.
- **Cuándo se recalcula**: con un comando `recomendaciones:generar` programado cada `predictivo_intervalo_recalculo_min` (parámetro que ya existe), al abrir el Centro si la última corrida tiene más de ese intervalo, y después de aplicar una recomendación (porque la cola o el stock cambian).
- **Una recomendación descartada no reaparece** con la misma `clave` y la misma `firma`. Si los datos cambian (otra firma), puede volver como nueva.
- **Vencimiento**: el mismo comando pasa a `vencida` lo que superó `vence_en`.

### 2.3 Piezas

- `Models/Recomendacion` (`$table` explícito, casts, scopes `vigentes()` y `deTipo()`).
- `Services/GestionRecomendacionesService`: `sincronizar(tipo, items)`, `aplicar(actor, recomendacion, datos)`, `descartar(actor, recomendacion, motivo, detalle)`, `puedeVer` y `puedeAplicar`. Aplicar bloquea la fila, verifica estado, vigencia y firma, delega en el aplicador del tipo y audita con `AuditoriaService`.
- `Queries/RecomendacionesQuery`: listado filtrado por permiso, contadores y resumen de impacto.
- Aplicadores por tipo (una clase por tipo dentro de `Services/Recomendaciones/`): cada uno llama solo al Service público del módulo dueño.
- `Requests/AplicarRecomendacionRequest` y `Requests/DescartarRecomendacionRequest`.
- `Controllers/RecomendacionController` (delgado): `index`, `aplicar`, `descartar`.

**Tests de la fundación**: sincronizar (crea, actualiza, vence), descartada no reaparece con la misma firma, aplicar rechaza firma vieja, estado no `nueva` y usuario sin permiso, auditoría registrada, índice único (dos corridas concurrentes no duplican).

**Esfuerzo:** 3–4 días.

## 3. Interfaz: Centro de recomendaciones

**Ruta**: `GET /predictivo/recomendaciones` (`predictivo.recomendaciones.index`), con entrada en la navegación superior dentro de Predictivo y un contador de nuevas.

**Pantalla** (`resources/js/Pages/Predictivo/Recomendaciones/Index.vue`, escritorio primero):

1. **Encabezado con contadores**: nuevas, aceptadas esta semana, descartadas esta semana y días de retraso evitados (suma del `impacto_dias` de las aceptadas).
2. **Filtros**: tipo (Producción, Compras, Pedido urgente), urgencia y estado. Por defecto: nuevas.
3. **Lista de tarjetas** ordenadas por urgencia e impacto: título, motivo en una línea, impacto con número, vigencia restante y botones **Aplicar**, **Descartar** y **Ver evidencia**. Los botones solo aparecen con el permiso del tipo.
4. **Drawer de evidencia**: datos de la regla, parámetros usados y, para R1 y R3, la comparación antes/después del cronograma con el Gantt que ya existe.
5. **Confirmación de Aplicar**: resume qué va a cambiar y a quién perjudica, y pide los datos propios del tipo (motivo del cambio de prioridad en R1).
6. **Descartar**: motivo opcional («No aplica ahora», «Datos incorrectos», «Ya resuelto», «Otro») y detalle libre.

**Integraciones en contexto** (leen de la misma tabla):

- **Simulador**: panel «Reordenar la cola» (R1) con Aplicar, y la tarjeta de veredicto (R3) del escenario simulado.
- **Tablero predictivo**: el bloque actual de reordenamientos pasa a mostrar las 3 recomendaciones más urgentes de cualquier tipo, con enlace al Centro. El bloque de abastecimiento muestra la fecha de pedido de R2.

**Tests**: Vitest de la página (contadores, filtros, botones por permiso, confirmación, descarte con motivo) y feature del controller (payload filtrado por permiso, 403).

**Esfuerzo:** 2–3 días.

## 4. R3: veredicto del pedido urgente

**Regla**, sobre la simulación en la posición elegida:

| Veredicto | Condición |
| --- | --- |
| `aceptar` | Pedido viable, ningún compromiso que hoy se cumple pasa a incumplirse y el impacto total ≤ `predictivo_tolerancia_domino_dias` (2) |
| `aceptar_con_condiciones` | Viable, pero incumple compromisos o supera la tolerancia. Lista las órdenes a renegociar y la mejor posición alternativa |
| `rechazar` | No es viable en ninguna posición. Informa la fecha mínima viable (el fin proyectado en la posición 1) |
| `no_evaluable` | Artículo sin hoja de ruta |

**Cómo**: se extrae de `SimularEscenarioService::simular` un `calcular()` puro (sin persistir) para probar posiciones, con un tope de `predictivo_max_posiciones_veredicto` (15). `VeredictoDePedidoUrgenteService` decide y la simulación persiste el escenario y su recomendación `veredicto_pedido`.

**Aplicar** significa aceptar el pedido: registra la decisión y ofrece **Crear orden de producción** con artículo, cantidad y fecha precargados en el formulario que ya existe. Se crea como `nueva`; si se elige otra posición, se aplica luego como R1. **Descartar** equivale a rechazar el pedido, con motivo.

**Tests**: los cuatro veredictos, empate entre posiciones, tope de posiciones, que probar posiciones no persista escenarios extra, y el enlace precargado.

**Esfuerzo:** 2–3 días.

## 5. R1: reordenar la cola

**Generación**: `RecomendarReordenamientosService` sigue calculando. Se agregan la posición sugerida y la `firma` de la cola (ids, prioridades, estados, fechas y fines proyectados). Aplicar mueve la orden con `GestionCronogramaService::moverEnLaCola`, que renumera las prioridades, porque las prioridades suelen empatar y asignar un único valor no garantiza la posición. Su salida se sincroniza como `reordenar_cola`. Cuando la recomendación empeora otra orden más que `predictivo_tolerancia_reordenamiento_dias` (1), se descarta en origen.

**Aplicar**: el aplicador llama a `GestionCronogramaService::reordenar` con la prioridad destino, el motivo elegido y `confirmarConflicto = true` (el usuario ya vio a quién perjudica). Ese método ya escribe `RegistroPrioridad` y la auditoría.

**Punto técnico a fijar primero**: cómo se traduce «posición N» a `prioridad_actual` sin mover otras órdenes. Lo fija un test: aplicar debe producir exactamente la cola proyectada. Si hace falta renumerar, lo expone Produccion, no Predictivo.

**Tests**: el contrato posición → prioridad, aplicar con firma vigente y vieja, y que después de aplicar se recalculen las demás.

**Esfuerzo:** 2 días.

## 6. R2: pedir insumo antes de la fecha límite

**Regla**: `fecha_pedido_prudente = fecha_quiebre − lead_time_p80`. La urgencia es **alta** si `fecha_pedido_prudente − predictivo_margen_pedido_dias (2) ≤ hoy`, media dentro de `predictivo_dias_aviso_riesgo` y baja en el resto.

**Cómo**: Compras agrega el campo `lead_time_p80_dias` en `ConsultaProveedoresService::datosDeProveedores`, sin cambiar lo que ya devuelve. Con pocas entregas cae a la mediana y la evidencia lo rotula. `EvaluarRiesgoSuministroService` calcula la fecha prudente sobre la salida del motor y el resultado se sincroniza como `pedir_insumo` cada vez que corre `riesgo:evaluar`.

**Aplicar**: si no hay borrador para el artículo, lo crea con `crearBorradorPorRiesgo`; después lo envía con `dispararLicitacion`. Ambos son métodos públicos de Compras que ya auditan y bloquean. Si falla (por ejemplo, sin proveedores con email), la recomendación sigue `nueva` y se muestra el motivo.

**Tests**: percentil 80 con pocas entregas, bordes de urgencia, aplicar con y sin borrador, fallo sin proveedores, permiso.

**Esfuerzo:** 3 días.

## 7. Parámetros nuevos (`ParametroGlobal`, categoría «Motor Predictivo»)

| Parámetro | Inicial | Uso |
| --- | --- | --- |
| `predictivo_reco_vigencia_horas` | 24 | Vencimiento |
| `predictivo_tolerancia_reordenamiento_dias` | 1 | R1 |
| `predictivo_tolerancia_domino_dias` | 2 | R3 |
| `predictivo_max_posiciones_veredicto` | 15 | R3, costo de cálculo |
| `predictivo_margen_pedido_dias` | 2 | R2 |

## 8. Orden y entregas

| Paso | Contenido | Commit sugerido | Depende de |
| --- | --- | --- | --- |
| 1 | Migración, enums, modelo, factory, parámetros | `feat(predictivo): agregar la tabla de recomendaciones` | — |
| 2 | Service, Query, aplicadores (interfaz), controller, rutas, comando programado | `feat(predictivo): gestionar el ciclo de vida de las recomendaciones` | 1 |
| 3 | Centro de recomendaciones (página y navegación) | `feat(predictivo): agregar el centro de recomendaciones` | 2 |
| 4 | R3 backend y front (simulador y Centro) | `feat(predictivo): recomendar un veredicto para el pedido urgente` | 2, 3 |
| 5 | R1 backend y front (simulador, Centro y tablero) | `feat(predictivo): aplicar reordenamientos de la cola` | 2, 3 |
| 6 | R2 en Compras (p80) | `feat(compras): exponer el plazo de entrega p80` | — |
| 7 | R2 regla, aplicador y front | `feat(predictivo): recomendar pedidos de insumos a tiempo` | 2, 3, 6 |
| 8 | Verificación: `php artisan test --compact`, `npm run test:js`, vue-tsc, ESLint, Pint | — | todos |

Cada paso lleva sus tests (regla 1 de `AGENTS.md`). Los pasos 1–2 y 6 son independientes y pueden avanzar en paralelo.

**Total estimado: 12–15 días.**

## 9. Riesgos

| Riesgo | Mitigación |
| --- | --- |
| Corridas concurrentes duplican recomendaciones | Índice único parcial sobre `clave` y `upsert` |
| Aplicar sobre datos que cambiaron | `firma` verificada bajo bloqueo de fila |
| Costo de recalcular R3 (una proyección por posición) | Tope de posiciones y medición en un test con 15 órdenes |
| Posición → prioridad mueve otras órdenes (R1) | Test de contrato primero; si hace falta renumerar, lo hace Produccion |
| Pocas entregas para el percentil 80 (R2) | Caer a la mediana y rotularlo en la evidencia |
| Ruido: recomendaciones que vuelven tras descartarlas | Solo reaparecen con otra firma (datos distintos) |
| Acoplamiento entre módulos | Los aplicadores solo usan Services públicos; las FKs son referencias, como en `alertas` |

## 10. Fuera de este plan

R4–R9, alertas por recomendación (D9), «aceptar si se agregan horas extra» (depende de R9), el rediseño visual global y la migración de la tabla a `Shared` si otro módulo emite recomendaciones.

## Desvíos respecto del plan

| Tema | Plan | Implementado | Motivo |
| --- | --- | --- | --- |
| R1: cómo se aplica | `prioridad_destino` único | `moverEnLaCola(orden, posición)` con renumeración y registro de cada prioridad cambiada | Las prioridades empatan (valor por defecto 1); un solo valor no fija la posición |
| R2: dónde se genera | Al correr `riesgo:evaluar` | `GeneradorDePedidosDeInsumo`, junto con las demás reglas (`recomendaciones:generar` cada 30 min y al abrir el Centro) | Un único punto de generación; reutiliza `EvaluarRiesgoSuministroService::evaluar($fecha, prudente: true)` |
| R2: urgencia | `fecha_pedido_prudente − margen ≤ hoy` | Igual; sin historial de entregas es siempre alta | Sin fecha de quiebre solo queda el umbral estático |
| R2: p80 | Con pocas entregas cae a la mediana | Menos de 5 entregas usa la mediana y la evidencia lo rotula (`plazo_aproximado`) | — |
| R2: firma | — | Hash del insumo y su stock disponible; las fechas quedan afuera porque se mueven todos los días | Evita vencer la recomendación a diario |
| Tablero | Las 3 recomendaciones más urgentes | Resumen de reordenamientos pendientes con enlace al Centro; la fila de abastecimiento muestra la fecha prudente y un enlace a decidir | Alcance acotado; el detalle vive en el Centro |
| Generación | — | Si una regla falla (por ejemplo el motor está caído) se informa y se conserva lo ya publicado; las otras reglas siguen | Una regla caída no debe vencer sus recomendaciones ni frenar las demás |
| Veredictos de rechazo | — | No se persisten como recomendación (solo `aceptar` y `aceptar_con_condiciones`) | No hay nada que aplicar |

