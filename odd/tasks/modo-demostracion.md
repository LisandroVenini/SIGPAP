# Modo demostración

Objetivo: panel de botones para mostrar en vivo los 3 procesos predictivos y el Centro de recomendaciones. Plan aprobado: `docs/plan-modo-demostracion.md`.
Rama: `feat/modo-demostracion` (desde `main` en `a3a8627`). Entrega: `ask-on-risk`; publicar (push/PR) solo si el usuario lo pide.
Test runners: PHPUnit (`php artisan test --compact`), Vitest (`npx vitest run --pool=threads --maxWorkers=4`), `vendor/bin/pint --dirty --format agent`.

Pronóstico: ~1.300 líneas autoradas, repartidas en commits por escenario.

## Specs

- S1 — "para la demostracion del sistema quiero ver la posibilidad de programar botones (los que sean necesarios) para que vaya cambiando el comportamiento del sistema por cada funcionalidad importante que quiero mostrar".
- S2 — Alcance (D4): "el alcance va a ser E1-E4, S1 Y S2". E1 cuello de botella (P1), E2 abastecimiento y licitación (P2), E3 pedido urgente (P3), E4 Centro de recomendaciones; S1 registro de prioridades con justificación (se muestra, no se construye); S2 botón de reentrenar.
- S3 — Reinicio (D1): "A" = cada Preparar deja el mundo demo limpio y determinista sin cerrar la sesión. Realización: truncar solo las tablas transaccionales (con lista explícita, test que obliga a clasificar toda tabla nueva) y volver a sembrar el catálogo base; usuarios, roles, parámetros y auditoría se conservan.
- S4 — Correo (D2): "ya tengo conectado mailtrap". No se toca la configuración de correo.
- S5 — Cola (D3): "el worker (comporser run dev) siempre va a estar prendido ... hacelo como mejor creas recomendable". Decisión: el disparo de E1 corre el job de forma sincrónica (la conexión `sync` solo durante el clic) para que el resultado no dependa del worker y se pueda mostrar de inmediato.
- S6 — Panel (D5): "una entrada 'demostracion'" en el menú; solo Administrador y solo con `SIGPAP_DEMO=true` (apagado por defecto, nunca en producción).
- S7 — Los botones no falsean resultados: preparan datos y ejecutan los mismos servicios, jobs y comandos que corren en producción (`GestionPartesDiariosService`, `riesgo:evaluar`, `recomendaciones:generar`, simulador, motor ML real).
- S8 — Capas (AGENTS.md): Controller thin, lógica en Services, validación en Form Request, módulo `app/Modules/Demo/`, datos de cada escenario en seeders del módulo dueño (solo sus Models propios), sin Repository. Dominio en español, código y comentarios en inglés.
- S9 — Cada escenario lleva test que verifica que Preparar + Disparar producen exactamente el efecto que promete el guion.

## Tasks

- [x] D0 — Flag, módulo Demo, ruta, middleware, página vacía, menú, reinicio (truncate + base). S3, S6, S8.
- [x] D1 — Contrato `Escenario`, orquestador, auditoría, comando `demo:preparar`. S7, S8.
- [x] D2 — E1 cuello de botella. S5, S7, S9.
- [x] D3 — E2 abastecimiento + licitación + respuestas simuladas. S7, S9.
- [x] D4 — E3 pedido urgente. S9.
- [x] D5 — E4 recomendaciones + cambio externo de la cola. S9.
- [x] D6 — S2 reentrenar + pulido del panel. S2.
- [x] D7 — Ensayo completo en el navegador.

## Log

- L1: "okey, para la demostracion del sistema quiero ver la posibilidad de programar botones (los que sean necesarios) para que vaya cambiando el comportamiento del sistema por cada funcionalidad importante que quiero mostrar, en principio, lo mas importante que quiero mostrar son las funcionalidades del modelo predictivo, es decir, los 3 procesos automatizados que definimos, me gustaria tener como minimo 3 botones para poder mostrar uno por uno, tambien quisiera mostrar el poder del apartado de recomendaciones, ya que eso, en conjunto con el modulo predictivo es lo que le da valor al sistema y hace que no sea un sistema de produccion mas. Aparte de estas funcionalidades si tenes sugerencias de cosas importantes del sistema ya implementadas que sean importantes de mostrar y que le den valor tambien podemos incluirlas. Antes de implementar todo esto hagamos un plan..."
- L2: "perfecto, me gusta el plan. Voy con las decisiones / d1. A / d2. ya tengo conectado mailtrap que es una web que sirve para enviar correos de prueba / d3. el worker (comporser run dev) siempre va a estar prendido a la hora de la presentacion, asi que hacelo como mejor creas recomendable / d4. el alcance va a ser E1-E4, S1 Y S2 / d5. una entrada "demostracion""
- L3: Hallazgo de diseño: todas las FK del dominio son `restrictOnDelete` y el modelo de datos de un escenario cruza 4 módulos; borrar "datos DEMO" fila por fila exigiría tocar tablas ajenas. Se reemplaza por truncar las tablas transaccionales (`TRUNCATE ... CASCADE`, lista explícita y clasificada) y resembrar el catálogo base: cumple D1-A (rápido, determinista, sin cerrar sesión) con menos superficie. Cada Preparar parte de un mundo limpio.
- L4: Hallazgo: el motor usa el modelo entrenado `trr_<etapa_id>.joblib` si existe; si no, ajusta una regresión sobre las muestras de la propia orden. Para que E1 sea determinista, usa etapas propias de demostración sin modelo entrenado.
- L5: Decisión: el comando `demo:preparar` (D1) no se construye; el panel cubre el uso y un segundo punto de entrada sería código sin demanda. Los escenarios guardan el último mensaje de su acción en el estado del panel, porque el aviso emergente desaparece y E3 necesita que el presentador lea los valores del pedido de ejemplo.
- L6: Ensayo en el navegador (base descartable `sigpap_ensayo`, ya borrada) con el motor ML real: E1 (parte flojo → alerta "Cuello de botella predictivo" a 14 días de la entrega), E2 (alerta de quiebre, licitación a 3 proveedores, respuestas simuladas, informe multicriterio con proveedor recomendado), E3 (valores sugeridos → veredicto "Aceptar con condiciones" y "Probar la posición 2") y E4 (3 recomendaciones; la vieja se rechaza tras cambiar la cola). Hallazgo corregido: "Cambiar la cola por fuera" movía una orden cerrada del historial; ahora usa solo órdenes activas y el test lo cubre. El reentrenamiento (S2) no se ensayó en el navegador: escribe `ml-engine/models/trr_<id>.joblib` con ids que pueden pisar los modelos reales del entorno.
- L7: Tiempos medidos con el motor real y cola `database`: preparar E1 ≈ 24 s (el reinicio y los partes previos), el resto de los escenarios similar; los botones de acción responden en 4–8 s.
