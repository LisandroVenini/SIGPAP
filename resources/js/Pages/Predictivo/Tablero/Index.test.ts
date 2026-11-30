import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { enableAutoUnmount, mount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

const hoisted = vi.hoisted(() => {
    return { get: vi.fn() };
});

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    Deferred: { template: '<div><slot /></div>' },
    router: { get: hoisted.get },
}));

vi.mock('@/Layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/Components/Cronograma/GanttTimeline.vue', () => ({
    default: {
        props: ['filas', 'desde', 'dias', 'hoy', 'marcas'],
        template: '<div data-testid="gantt" />',
    },
}));

import GanttTimeline from '@/Components/Cronograma/GanttTimeline.vue';
import Tablero from './Index.vue';

const fila = {
    orden_id: 1,
    producto: 'Silla de pino',
    estado: 'En Curso',
    prioridad: 1,
    fecha_entrega: '2026-11-30',
    reubicable: false,
    conflicto_entrega: false,
    cantidad_requerida: 10,
    etapa_actual: 'Corte',
    avance: 40,
    dias_totales: 3,
    etapas: [],
    historial: [],
};

function props(overrides: Record<string, unknown> = {}) {
    return {
        cronograma: {
            inicio: '2026-11-02',
            hoy: '2026-11-02',
            dias: 14,
            filas: [fila],
        },
        kpis: {
            ordenes_activas: 3,
            en_riesgo: 1,
            avance_promedio: 42.5,
            tasa_promedio: 0.875,
        },
        alertas: [],
        abastecimiento: [],
        tasas: {},
        estados: ['Pendiente de asignación', 'En Curso'],
        filtros: { estado: null, solo_riesgo: false },
        sinDatos: false,
        calendarioConfigurado: true,
        ...overrides,
    };
}

describe('Tablero Predictivo', () => {
    beforeEach(() => {
        hoisted.get.mockReset();
    });

    it('summarises the pending reorderings and links to the recommendation center', () => {
        const wrapper = mount(Tablero, {
            props: props({ reordenamientos: { cantidad: 2, dias_recuperables: 3 } }),
        });

        expect(wrapper.get('[data-testid="resumen-reordenamientos"]').text()).toContain(
            'Hay 2 reordenamientos recomendados que recuperarían 3 días',
        );
        expect(wrapper.get('[data-testid="ver-reordenamientos"]').attributes('href')).toBe(
            '/predictivo/recomendaciones?tipo=reordenar_cola',
        );
    });

    it('says so when no reordering reduces the delays', () => {
        const wrapper = mount(Tablero, {
            props: props({ reordenamientos: { cantidad: 0, dias_recuperables: 0 } }),
        });

        expect(wrapper.get('[data-testid="recomendaciones"]').text()).toContain(
            'No hay reordenamientos',
        );
        expect(wrapper.find('[data-testid="ver-reordenamientos"]').exists()).toBe(false);
    });

    it('lists each order with its progress and projected delay', () => {
        const atrasada = {
            ...fila,
            orden_id: 8,
            producto: 'Mesa',
            fecha_entrega: '2026-11-03',
            etapas: [
                {
                    etapa_id: 1,
                    etapa: 'Corte',
                    inicio: '2026-11-02',
                    fin: '2026-11-05',
                    inicio_en: '2026-11-02 08:00:00',
                    fin_en: '2026-11-05 17:00:00',
                    dias: 4,
                    minutos: 480,
                    segmentos: [],
                    producida: 0,
                    plan: null,
                },
            ],
        };
        const wrapper = mount(Tablero, {
            props: props({
                cronograma: {
                    inicio: '2026-11-02',
                    hoy: '2026-11-02',
                    dias: 14,
                    filas: [fila, atrasada],
                },
            }),
        });

        const filas = wrapper.findAll('[data-testid="fila-orden-riesgo"]');

        expect(filas).toHaveLength(2);
        expect(filas[0].text()).toContain('#8');
        expect(filas[0].get('[data-testid="retraso"]').text()).toBe('+2 d');
        expect(filas[1].get('[data-testid="retraso"]').text()).toBe('En fecha');
    });

    it('renders the KPIs and the shared gantt', () => {
        const wrapper = mount(Tablero, { props: props() });

        expect(wrapper.get('[data-testid="kpi-ordenes"]').text()).toBe('3');
        expect(wrapper.get('[data-testid="kpi-riesgo"]').text()).toBe('1');
        expect(wrapper.get('[data-testid="kpi-avance"]').text()).toBe('42.5%');
        expect(wrapper.get('[data-testid="kpi-tasa"]').text()).toBe('87.5%');
        expect(wrapper.find('[data-testid="gantt"]').exists()).toBe(true);
    });

    it('shows the exact empty state when there is no data', () => {
        const wrapper = mount(Tablero, {
            props: props({
                sinDatos: true,
                cronograma: { inicio: '2026-11-02', hoy: '2026-11-02', dias: 14, filas: [] },
            }),
        });

        expect(wrapper.get('[data-testid="estado-vacio"]').text()).toContain(
            'Recolectando datos de planta para primeras predicciones',
        );
        expect(wrapper.find('[data-testid="gantt"]').exists()).toBe(false);
    });

    it('lists the bottleneck alerts', () => {
        const wrapper = mount(Tablero, {
            props: props({
                alertas: [
                    {
                        id: 7,
                        descripcion: 'La orden 4 se proyecta con 6 días de atraso.',
                        severidad: 'Atencion',
                        fecha: '2026-11-23 10:00:00',
                        orden_de_produccion_id: 4,
                    },
                ],
            }),
        });

        expect(wrapper.text()).toContain('La orden 4 se proyecta con 6 días de atraso.');
    });

    it('warns when the working calendar is not configured', () => {
        const wrapper = mount(Tablero, { props: props({ calendarioConfigurado: false }) });

        expect(wrapper.text()).toContain('El calendario laboral no está configurado');
    });

    it('sends the filters to the server', async () => {
        const wrapper = mount(Tablero, { props: props() });

        await wrapper.find('input[type="checkbox"]').setValue(true);
        await wrapper.get('[data-testid="aplicar-filtros"]').trigger('click');

        expect(hoisted.get).toHaveBeenCalledWith(
            '/predictivo/tablero',
            { estado: undefined, solo_riesgo: 1 },
            { preserveState: true, preserveScroll: true },
        );
    });
    it('renders the supply layer and passes its order-by dates as markers', () => {
        const wrapper = mount(Tablero, {
            props: props({
                abastecimiento: [
                    {
                        articulo_id: 9,
                        articulo: 'Tabla de pino',
                        disponible: 80,
                        minimo: 20,
                        dias_hasta_quiebre: 16,
                        fecha_limite_pedido: '2026-11-05',
                        fecha_quiebre: '2026-12-10',
                        cantidad_sugerida: 120,
                        riesgo: 'alto',
                    },
                ],
            }),
        });

        const fila = wrapper.get('[data-testid="fila-abastecimiento"]');

        expect(fila.text()).toContain('Tabla de pino');
        expect(fila.text()).toContain('2026-11-05');

        expect(wrapper.findComponent(GanttTimeline).props('marcas')).toEqual([
            {
                fecha: '2026-11-05',
                etiqueta: 'Pedir Tabla de pino antes del 2026-11-05',
                tono: 'riesgo',
            },
        ]);
    });

    it('shows the prudent order-by date and links to the recommendation', () => {
        const item = {
            articulo_id: 9,
            articulo: 'Tabla de pino',
            disponible: 80,
            minimo: 20,
            dias_hasta_quiebre: 16,
            fecha_limite_pedido: '2026-11-05',
            fecha_quiebre: '2026-12-10',
            cantidad_sugerida: 120,
            riesgo: 'alto',
        };
        const wrapper = mount(Tablero, {
            props: props({
                abastecimiento: [
                    {
                        ...item,
                        recomendacion: {
                            id: 4,
                            urgencia: 'alta',
                            urgencia_etiqueta: 'Alta',
                            fecha_pedido_prudente: '2026-11-02',
                            puede_decidir: true,
                        },
                    },
                    { ...item, articulo_id: 10, articulo: 'Lija', recomendacion: null },
                ],
            }),
        });

        const filas = wrapper.findAll('[data-testid="fila-abastecimiento"]');

        expect(filas[0].get('[data-testid="fecha-prudente"]').text()).toBe('2026-11-02');
        expect(filas[0].get('[data-testid="decidir-pedido"]').text()).toBe('Pedir ahora');
        expect(filas[0].get('[data-testid="decidir-pedido"]').attributes('href')).toBe(
            '/predictivo/recomendaciones?tipo=pedir_insumo',
        );
        expect(filas[1].get('[data-testid="fecha-prudente"]').text()).toBe('—');
        expect(filas[1].find('[data-testid="decidir-pedido"]').exists()).toBe(false);
    });

    it('shows the empty supply message', () => {
        const wrapper = mount(Tablero, { props: props() });

        expect(wrapper.text()).toContain('Sin insumos en riesgo de quiebre.');
    });
    it('switches to the hourly view', async () => {
        const wrapper = mount(Tablero, { props: props() });

        await wrapper.get('[data-testid="vista-horas"]').trigger('click');

        expect(wrapper.find('[data-testid="fecha-detalle"]').exists()).toBe(true);
    });
});
