# Plan de recomendaciones del DSS

> Estado: **propuesta para decisión**. Es solo un plan: no hay código ni commits asociados.
> Las estimaciones de esfuerzo son del asistente (días de una persona, con tests) y sirven para comparar, no para comprometer fechas.

## 1. Punto de partida: qué existe hoy

| Capacidad | Dónde vive | Qué entrega |
| --- | --- | --- |
| Proyección de la cola de producción | `GestionCronogramaService::proyectar` | Fin proyectado por etapa y orden, conflicto de entrega |
| Tasa de rendimiento real por etapa | `Predictivo` (`TasaDeRendimiento`, `PrediccionDeTiemposService`) | Velocidad real vs. estándar |
| Simulador de pedido urgente | `SimularEscenarioService` | Efecto dominó, posición elegida, cronograma simulado |
| Recomendar reordenamientos | `RecomendarReordenamientosService` | "Adelantá la orden X a la posición N: baja el retraso en D días" |
| Riesgo de suministro | `EvaluarRiesgoSuministroService` | Insumos con quiebre inminente y borrador de solicitud |
| Ranking de proveedores | `Compras` | Precio, fecha prometida y riesgo histórico |
| Reentrenamiento y drift | `ReentrenarModeloService` | Métricas del modelo y alerta al administrador |
| Alertas | `Shared/Alertas` | Catálogo de tipos, reglas y bandeja por rol |

Lo que **falta** no es más cálculo, sino convertir los cálculos en **decisiones accionables**: hoy el sistema muestra números y alertas; la recomendación debería decir *qué hacer, por qué, cuánto mejora y permitir hacerlo con un clic*.

## 2. Principios de diseño

1. **Laravel es dueño del estado** (regla 6 de `AGENTS.md`): el motor ML solo calcula y devuelve; las recomendaciones se persisten y se aplican desde Laravel.
2. **Reglas explicables primero, ML después**: cada recomendación nace de una regla determinista sobre la proyección o el stock; el modelo mejora las entradas (tasas, tiempos de entrega), no decide por sí solo.
3. **Una recomendación = acción + motivo + impacto + evidencia + vigencia**. Sin impacto cuantificado no se muestra.
4. **El humano decide**: estados `Nueva → Aceptada | Descartada | Vencida`; descartar pide un motivo opcional (alimenta ajustes de umbrales).
5. **Sin fatiga de alertas**: se limita a las N más valiosas por rol; las demás quedan en el listado.
6. **Se invalida sola**: si cambia la cola o el stock, la recomendación se recalcula o vence.

## 3. Catálogo de recomendaciones propuestas

Cada fila indica datos de entrada, regla y salida. Los datos ya existen salvo donde se aclara.

| ID | Recomendación | Datos | Regla (resumen) | Salida | Rol |
| --- | --- | --- | --- | --- | --- |
| R1 | **Reordenar la cola** (ya existe como E1) | Proyección, prioridades, fechas de entrega | Probar mover cada orden a posiciones candidatas y quedarse con la que más reduce el retraso total sin empeorar a otra más allá de una tolerancia | "Adelantar #12 a la posición 2: −3 d de retraso" + botón **Aplicar** | Supervisor |
| R2 | **Pedir insumo antes de la fecha límite** | Consumo proyectado por la cola, stock, reservas, `DesempenoProveedor` | Fecha de quiebre − plazo de entrega estadístico (p80) − margen < hoy + N días | "Pedí 40 L de barniz antes del 04/12 o se frena la orden #15" + crear solicitud | Compras |
| R3 | **Veredicto del pedido urgente** | Simulador | Aceptable si el efecto dominó no supera una tolerancia y ninguna entrega comprometida se pasa de la penalización | "Aceptar", "Aceptar si se adelantan 6 h extra" o "Rechazar; fecha mínima viable 12/12" | Gerencia |
| R4 | **Fecha de entrega segura al crear una orden** | Proyección con la orden hipotética (ya soportada) | Fin proyectado + colchón según el desvío histórico de la etapa | "Prometé el 09/12 (probabilidad alta)" en el alta de la orden | Supervisor |
| R5 | **Elegir maquinaria sin cuello de botella** | Carga por máquina, estado operativo, desgaste, mantenimiento | Preferir la máquina de la etapa con menor carga y desgaste bajo el umbral | "Asignar Lijadora B: la A acumula 380 de 400" | Supervisor |
| R6 | **Mantenimiento en ventana de baja carga** | `PlanDeMantenimiento`, `desgaste_acumulado`, carga futura | Proponer el día de menor carga antes de llegar al umbral de desgaste | "Mantenimiento de la Encoladora el 03/12: carga 20 %" | Supervisor |
| R7 | **Cambiar de proveedor por puntualidad** | `DesempenoProveedor`, cotizaciones | Proveedor habitual con retraso medio por encima del umbral o tendencia creciente | "Proveedor X llegó tarde 3 de 4 veces; cotizá también con Y" | Compras |
| R8 | **Foco en calidad** | `ControlDeCalidad` por etapa, producto, motivo, máquina | Rechazo móvil sobre el umbral o creciente en dos ventanas | "Lacado de PT-002: 9 % de rechazo (+4 pts); revisar Pistola de lacado" | Supervisor |
| R9 | **Horas extra o refuerzo** | Proyección, tasa real, calendario laboral | Horas necesarias para recuperar el retraso de la orden crítica | "+6 h en Armado el viernes evitan 2 d de retraso" | Gerencia |

## 4. Pantalla propuesta: «Centro de recomendaciones»

- **Ubicación**: nueva pestaña en el módulo Predictivo (`/predictivo/recomendaciones`) y un resumen de las 3 más urgentes en el Tablero predictivo (ya hay un bloque de reordenamientos que pasaría a ser R1 dentro de este centro).
- **Estructura (vista de escritorio)**:
  - Encabezado con contadores: Nuevas · Aceptadas esta semana · Descartadas · Impacto acumulado (días de retraso evitados).
  - Filtros rápidos: tipo (Producción, Compras, Mantenimiento, Calidad), urgencia, estado.
  - Lista de tarjetas ordenadas por valor: título de la acción, motivo en una línea, impacto con número (p. ej. «−3 días»), vigencia y botones **Aplicar** / **Descartar** / **Ver evidencia**.
  - Panel de evidencia (drawer): datos que dispararon la regla, gráfico antes/después del cronograma, parámetros usados.
- **Persistencia**: tabla de recomendaciones con tipo, payload, estado, vencimiento, usuario que decidió y motivo (ver decisión D1 sobre si es un subsistema compartido como `Alerta`).
- **Aplicar**: llama al Service público del módulo dueño (p. ej. cambio de prioridad en Producción, crear solicitud en Compras); nunca escribe en tablas ajenas (regla 5).
- **Auditoría**: aceptar/descartar se registra en `AuditoriaService`.

## 5. Alternativas de bajo costo con valor DSS

Ordenadas por relación valor/esfuerzo. El esfuerzo es una estimación gruesa.

| # | Función | Valor para la decisión | Esfuerzo | Módulos tocados | Depende de |
| --- | --- | --- | --- | --- | --- |
| A1 | **Aplicar con un clic** la recomendación R1 (cambia prioridades reales) | Alto: cierra el ciclo recomendación → acción | 2 d | Predictivo, Producción (prioridades) | — |
| A2 | **Veredicto del simulador** (aceptar / aceptar con condiciones / rechazar + fecha mínima viable) | Alto: responde la pregunta real de la gerencia | 2–3 d | Predictivo | — |
| A3 | **Fecha de entrega sugerida** al crear/modificar una orden | Alto: evita prometer fechas imposibles | 2 d | Producción, Predictivo | Proyección con orden hipotética (existe) |
| A4 | **Semáforo de capacidad** por etapa y semana (carga vs. capacidad) | Medio-alto: anticipa cuellos antes de que haya retraso | 3 d | Producción, Predictivo | Tasas de rendimiento |
| A5 | **Pedido anticipado de insumos** con botón «Crear solicitud» (R2) | Alto: evita paradas por falta de stock | 3 d | Predictivo, Compras, Inventario | `EvaluarRiesgoSuministro` (existe) |
| A6 | **Puntualidad histórica del proveedor** en ranking y ficha (R7) | Medio | 1–2 d | Compras | `DesempenoProveedor` (existe) |
| A7 | **Pareto de rechazos** por producto, etapa y motivo (R8) | Medio | 2 d | Producción, Reportes | `ControlDeCalidad` (existe) |
| A8 | **Mantenimiento por desgaste** con propuesta de día (R6) | Medio | 2–3 d | Producción | Carga futura de la proyección |
| A9 | **Plan vs. real** contra la línea base del cronograma | Medio: da confianza para auditar las recomendaciones | 2 d | Producción | `LineaBaseDeCronograma` (existe) |
| A10 | **Horas extra necesarias** para recuperar un retraso (R9) | Medio | 2 d | Predictivo, Producción | Calendario laboral |
| A11 | **Consolidación de compras** (agrupar insumos de varias órdenes en una solicitud) | Medio-bajo | 3–4 d | Compras, Inventario | R2 |

Recomendación de recorte: **A1 + A2 + A3 + A5** forman un MVP de ~10 días que cubre los cuatro momentos de decisión (producir, aceptar un pedido, prometer una fecha, comprar).

## 6. Parámetros a exponer como `ParametroGlobal` (escritura solo Administrador)

| Parámetro | Valor inicial sugerido | Uso |
| --- | --- | --- |
| `reco.tolerancia_reordenamiento_dias` | 1 | R1: cuánto puede empeorar otra orden |
| `reco.margen_pedido_dias` | 2 | R2: colchón sobre el plazo del proveedor |
| `reco.percentil_entrega_proveedor` | 80 | R2/R7: percentil del tiempo de entrega |
| `reco.colchon_fecha_entrega` | 1 desvío estándar de la etapa | R4 |
| `reco.umbral_desgaste_pct` | 85 | R5/R6 |
| `reco.umbral_rechazo_pct` | 5 (ya existe en la regla de calidad) | R8 |
| `reco.max_visibles_por_rol` | 5 | Evitar fatiga |
| `reco.vigencia_horas` | 24 | Vencimiento automático |

## 7. Orden de implementación sugerido

1. **Fundación**: tabla y estados de recomendaciones, listado, aplicar/descartar, auditoría (sin reglas nuevas; migra R1 al centro).
2. **MVP de decisión**: A1, A2, A3.
3. **Abastecimiento**: A5 y A6.
4. **Capacidad y mantenimiento**: A4, A8, A10.
5. **Calidad y control**: A7, A9.

Cada paso trae sus tests (Service, Query y página Vue) y no toca el motor ML salvo para alimentar tasas y tiempos de entrega.

## 8. Riesgos y cómo mitigarlos

| Riesgo | Mitigación |
| --- | --- |
| Poco historial para tasas y tiempos de entrega | Usar `HistorialProduccionSeeder` para la demo; en producción, caer a umbrales estáticos y rotular la confianza |
| Recomendaciones contradictorias entre sí (p. ej. R1 y R9) | Resolver por jerarquía: se muestra la de mayor impacto por orden y se atenúan las demás |
| Recomendaciones obsoletas | Vigencia + recálculo al cambiar la cola o el stock |
| Fatiga de alertas | Límite por rol y agrupación por tipo |
| Acoplamiento entre módulos | Aplicar siempre vía Service público; Predictivo no escribe en tablas ajenas |
| Confianza en una «caja negra» | Panel de evidencia con datos y parámetros de cada recomendación |

## 9. Decisiones que tenés que tomar

| # | Decisión | Opciones | Recomendación |
| --- | --- | --- | --- |
| D1 | ¿Dónde viven las recomendaciones? | (a) tabla propia en `Predictivo`; (b) subsistema compartido como `Alerta` (`Shared/Recomendaciones`) para que Compras y Producción también las emitan | (b) si más de un módulo va a emitirlas; (a) si el alcance es solo Predictivo |
| D2 | ¿Qué paquete es el MVP? | A1+A2+A3+A5 (~10 d) u otro recorte | A1+A2+A3+A5 |
| D3 | ¿Las recomendaciones se aplican con un clic o requieren segunda confirmación? | Un clic con deshacer / confirmación explícita | Confirmación explícita en producción y compras; es auditable |
| D4 | ¿Quién ve cada tipo? | Por rol (Supervisor, Compras, Gerencia) / todos todo | Por rol, con la gerencia viendo todas |
| D5 | ¿Cuánta penalización por entrega tardía se considera en R3/R4? | Solo días de retraso / costo estimado por día | Días de retraso ahora; costo cuando haya dato de penalización |
| D6 | ¿Reglas puras o también un modelo para la probabilidad de cumplimiento (R4)? | Solo desvío histórico / modelo de Python | Desvío histórico en el MVP; modelo si hay más de 2 meses de datos reales |
| D7 | ¿Se registran los descartes con motivo obligatorio? | Obligatorio / opcional | Opcional con lista corta de motivos |
| D8 | ¿Se permite recomendar horas extra (R9) sin datos de costo ni de personal disponible? | Sí, informativo / esperar al dato | Informativo, sin acción automática |
| D9 | ¿Las recomendaciones llegan también como alerta? | Solo el centro / además alerta para las urgentes | Alerta solo para las de impacto crítico |

## 10. Qué queda fuera de este plan

- Optimización matemática global de la cola (programación lineal o heurísticas avanzadas): la búsqueda local actual alcanza para el tamaño del taller.
- Recomendaciones sobre precios, ventas o clientes.
- Notificaciones por canales externos (correo, mensajería).
