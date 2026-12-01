# Plan — Modo demostración

> Estado: **propuesta para revisar**. No hay código escrito. Al final están las decisiones que necesito que tomes antes de implementar.

## 1. Objetivo

Durante la defensa, poder mostrar **en vivo y en orden** lo que diferencia a SIGPAP de un sistema de producción común: los tres procesos automatizados del módulo predictivo y el Centro de recomendaciones que los convierte en decisiones.

Cada funcionalidad se muestra con el mismo ritmo:

1. **Antes:** la pantalla en su estado normal (Gantt, stock, cola).
2. **Disparo:** un botón provoca el hecho de negocio (un parte diario flojo, un consumo que se acelera, un pedido urgente).
3. **Después:** el sistema reacciona solo (alerta, fecha nueva, borrador de cotización, recomendación) y se navega a verlo.

**Regla de oro:** los botones **no falsean resultados**. Solo preparan datos y ejecutan los mismos servicios y comandos que corren en producción (`GestionPartesDiariosService`, `riesgo:evaluar`, `recomendaciones:generar`, el motor ML real). Lo que el tribunal ve es el sistema funcionando de verdad, con el reloj acelerado.

## 2. Qué mostrar

### Núcleo (lo que pediste)

| # | Escenario | Proceso | Qué se ve en pantalla | Valor que demuestra |
|---|---|---|---|---|
| E1 | **Cuello de botella predictivo** | P1 — Ajuste de TRR | Gantt del tablero: la barra de la orden se estira, la fecha proyectada pasa la de entrega, aparece la alerta "Cuello de Botella Predictivo" para el Gerente. | El sistema avisa **antes** de que se incumpla la entrega, a partir de los partes diarios. |
| E2 | **Abastecimiento inteligente y licitación** | P2 — Licitación predictiva | Alerta "Quiebre de stock" con fecha límite de pedido adelantada, marcador en la capa de abastecimiento del Gantt, borrador de solicitud con los mejores proveedores, respuestas de proveedores e informe multicriterio con la opción recomendada. | Compra antes de quedarse sin insumo y elige proveedor con criterio (precio, fecha prometida, riesgo de retraso). |
| E3 | **Pedido urgente** | P3 — Simulador | Se carga un pedido urgente en vivo, el simulador muestra el efecto dominó (qué órdenes se atrasan y cuántos días), el veredicto (aceptar / aceptar con condiciones / rechazar) y la posición sugerida. | La gerencia decide con números si acepta, renegocia o rechaza. |
| E4 | **Centro de recomendaciones** | R1 + R2 + R3 | El Centro con recomendaciones de los tres tipos, ordenadas por urgencia, con evidencia. Se **aplica** una (reordenar la cola) y se ve el cambio en el cronograma y en el registro de prioridades. Se muestra que una recomendación vieja **se rechaza sola** si la cola cambió. | El sistema no solo informa: propone la acción, la ejecuta con un clic y deja trazabilidad. |

E4 es el que "cierra" la historia: E1, E2 y E3 detectan problemas, y E4 los convierte en acciones. Conviene presentarlo último o intercalado después de cada proceso. Ver §5.

### Sugerencias (ya implementadas, suman valor)

| # | Escenario | Por qué lo sumaría |
|---|---|---|
| S1 | **Registro de prioridades con justificación** | Fue la observación de la 2.ª presentación. Sale gratis dentro de E4: al aplicar R1 queda el registro con motivo y detalle. Solo hay que **mostrarlo** en el guion. |
| S2 | **Reentrenamiento del modelo** (CU-PRED-01) | Botón "Reentrenar ahora": el motor aprende de la historia, queda el evento de auditoría "Reentrenamiento del Modelo" y se ve la métrica. Muestra que el ML no es decorativo. |
| S3 | **Disponibilidad inmediata (Flujo A)** | El proveedor responde "sin stock" o con "variación fuerte" desde el portal y el sistema sugiere el siguiente proveedor. Opcional: solo si sobra tiempo. |
| S4 | **Calendario laboral y feriados en el Gantt** | Las barras se cortan en fines de semana y feriados reales. No necesita botón: se nombra mientras se muestra E1. |

No sumaría más que esto. Más escenarios diluyen el mensaje.

## 3. Cómo se implementan los botones

### 3.1 Panel de demostración

- Una página nueva **Demostración** (`resources/js/Pages/Demo/Index.vue`), visible **solo para el Administrador** y **solo si el modo demo está habilitado** por configuración (`config('sigpap.demo.habilitada')`, variable `SIGPAP_DEMO`, apagada por defecto y **nunca** activa en producción).
- Una tarjeta por escenario con:
  - título y una línea de "qué demuestra";
  - el **guion** corto: qué mirar antes, qué botón tocar, a qué pantalla ir después;
  - botones **Preparar** (deja el antes listo) y **Disparar** (provoca el hecho), más un enlace **Ir a la pantalla**;
  - el estado del escenario: no preparado, listo o disparado.
- Un botón global **Reiniciar demo**. Su comportamiento depende de la decisión D1 (§7).

### 3.2 Backend, respetando la arquitectura

```
app/Modules/Demo/
├── Controllers/DemoController.php       # thin: recibe el clic, delega, redirige con flash
├── Requests/EjecutarEscenarioRequest.php
├── Services/EjecutarEscenarioDemoService.php
└── Escenarios/                          # un escenario = una clase
    ├── Escenario.php                    # contrato: preparar(), disparar(), estado()
    ├── CuelloDeBotellaEscenario.php
    ├── AbastecimientoEscenario.php
    ├── PedidoUrgenteEscenario.php
    └── RecomendacionesEscenario.php
```

- **Preparar** usa **seeders** (capa de datos, como los que ya existen) para crear el "antes". Los seeders son el único lugar que toca Models de varios módulos, igual que `ProduccionSeeder` hoy.
- **Disparar** llama **solo a Services públicos y comandos** de los módulos dueños, por ejemplo `GestionPartesDiariosService::registrar(...)`, `Artisan::call('riesgo:evaluar')` o `GenerarRecomendacionesService::generar()`. El módulo Demo no escribe en tablas ajenas.
- Los escenarios se registran con `#[Tag('demo.escenarios')]`, el mismo patrón que generadores y aplicadores de recomendaciones. Sumar un escenario es sumar una clase.
- Cada clic queda auditado (`AuditoriaService`, acción "Demo: <escenario>") y la ruta lleva un middleware que responde 404 si el modo demo está apagado.
- Alternativa también disponible: `php artisan demo:preparar {escenario?}`, para dejar todo listo antes de entrar a la sala.

### 3.3 Datos de cada escenario

Todas las fechas son **relativas a hoy**, así la demo funciona el día que sea. Cada escenario usa **sus propios artículos y órdenes**, con SKU con prefijo `DEMO-`, para no pisarse con los otros.

| Escenario | Preparar crea | Disparar hace |
|---|---|---|
| E1 | Un producto con hoja de ruta, una orden **En curso** con entrega ajustada y 4 o 5 partes diarios previos con rendimiento en caída. La orden queda en verde por poco. | Registra un parte diario más, bajo, con el servicio real. Eso dispara el job → motor ML → TRR → nueva fecha → alerta. Con la cola en `database`, el escenario lo ejecuta **sincrónico** para no depender del worker (ver D3). |
| E2 | Un insumo con 60 días de consumo creciente, 3 o 4 proveedores con historial de entregas (lead time variado, p80 calculable) y licitación automática encendida. | Corre `riesgo:evaluar`: alerta de quiebre, borrador y licitación. Un segundo botón, **Simular respuestas**, carga cotizaciones de los proveedores con precio, fecha y riesgo distintos para que el informe multicriterio tenga qué comparar. |
| E3 | Una cola cargada cerca de la capacidad, con 2 o 3 órdenes que tienen poca holgura. El panel muestra los **valores sugeridos** para tipear en el simulador (producto, cantidad, fecha) que producen "aceptar con condiciones". | Sin disparo: el pedido se carga **a mano en vivo**, que impresiona más. Hay un botón opcional "Cargar ejemplo" que completa el formulario. |
| E4 | Una cola con una orden atrasada que se puede adelantar sin perjudicar a otras (genera R1), más los datos de E2 (genera R2) y un veredicto de E3 (genera R3). | Corre `recomendaciones:generar` (sin el throttle de 30 min). Un segundo botón, **Cambiar la cola por fuera**, altera una prioridad para mostrar que la recomendación vieja pasa a **Vencida** al intentar aplicarla. |

Además, como requisito para todos, el **historial de producción** (`HistorialProduccionSeeder`, que ya existe, 58 días y 24 órdenes) le da al motor datos para entrenar y para la TRR. Se carga una vez y se reentrena (S2).

## 4. Qué se necesita en el entorno de la demo

- **Motor ML** instalado (`uv` + `ml-engine/`) y **un modelo entrenado**, con `predictivo:reentrenar` corrido sobre el historial.
- **Correo:** hoy `mail.default = smtp`. Para que la licitación "envíe" sin internet ni casillas reales: **Mailpit** (se ven los mails en una bandeja local, ideal para mostrar) o el driver `log`. Ver D2.
- **Cola:** hoy `queue.default = database`. O se levanta el worker (`composer run dev` → `php artisan dev`) o E1 corre el job sincrónico. Ver D3.
- **Usuarios demo:** Administrador (opera el panel) y un **Gerente** para mostrar que las alertas y recomendaciones le llegan a quien corresponde. Conviene tener dos ventanas con sesiones distintas.
- **Base:** la que ya armamos (`db:seed` con el catálogo base), más `HistorialProduccionSeeder`.

## 5. Guion sugerido (≈ 12–15 min)

1. **Contexto (1 min):** tablero predictivo con el Gantt de tres capas.
2. **E1 (3 min):** Preparar → mostrar la orden en verde → Disparar → volver al tablero: fecha corrida, alerta al Gerente. Mencionar calendario y feriados (S4).
3. **E2 (4 min):** Preparar → stock que "parece bien" → Disparar → alerta con fecha límite adelantada, borrador, mails en Mailpit → Simular respuestas → informe multicriterio con la recomendada.
4. **E3 (3 min):** Simulador en vivo → efecto dominó → veredicto → "probar la posición sugerida".
5. **E4 (3 min):** Centro de recomendaciones → aplicar R1 con motivo → cronograma reordenado + registro de prioridades (S1) → "Cambiar la cola por fuera" → la recomendación vieja se rechaza sola.
6. **Cierre (1 min):** reentrenamiento (S2) y auditoría de todo lo que pasó.

## 6. Plan de implementación

| Paso | Contenido | Tamaño aprox. |
|---|---|---|
| D0 | Flag `sigpap.demo.habilitada`, middleware, rutas, página del panel vacía, permisos y test de acceso (404 si está apagado y 403 si no es Administrador). | ~150 líneas |
| D1 | Contrato `Escenario`, servicio orquestador, auditoría, comando `demo:preparar`. | ~150 |
| D2 | E1 (seeder + disparo + test que verifica la alerta y la fecha). | ~200 |
| D3 | E2 (seeder de consumo y proveedores + disparo + respuestas simuladas + test). | ~300 |
| D4 | E3 (cola cargada + valores sugeridos + test del veredicto). | ~150 |
| D5 | E4 (cola para R1 + generar + cambio externo + test). | ~200 |
| D6 | S2 (botón de reentrenar) y pulido del panel (guion, estados). | ~150 |
| D7 | Ensayo completo en el navegador con el guion de §5. | — |

Son ~1.300 líneas: tarea grande, con documento ODD, commits por escenario y una rama nueva desde `main`. Cada escenario lleva su test: preparar y disparar deben producir **exactamente** el efecto que el guion promete. Así el día de la defensa no hay sorpresas.

## 7. Decisiones que necesito de vos

- **D1 — Reinicio.** ¿Cómo se vuelve al "antes"?
  - (a) **Escenarios aditivos e idempotentes**: cada Preparar borra y recrea solo sus propios datos `DEMO-`. Es rápido y no te desloguea. **Recomendado.**
  - (b) `migrate:fresh --seed` desde el botón: queda todo limpio, pero tarda y cierra la sesión.
- **D2 — Correo de la licitación:** Mailpit (se ven los mails, recomendado) o driver `log`.
- **D3 — Cola en E1:** job sincrónico dentro del escenario (no depende del worker, recomendado) o levantar el worker.
- **D4 — Alcance:** ¿núcleo E1–E4 + S1 + S2 (recomendado), o sumás S3 (Flujo A)?
- **D5 — ¿Dónde se ve el panel?** Una entrada "Demostración" en el menú del Administrador, o solo por URL directa (`/demo`) para que no aparezca en capturas.
