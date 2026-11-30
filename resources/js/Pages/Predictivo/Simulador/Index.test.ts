import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { enableAutoUnmount, mount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

const hoisted = vi.hoisted(() => {
    const post = vi.fn();

    return {
        post,
        form: {
            articulo_id: '',
            cantidad: '',
            fecha_limite: '',
            posicion: 1,
            motivo: '',
            detalle: '',
            errors: {} as Record<string, string>,
            reset: vi.fn(),
            clearErrors: vi.fn(),
            processing: false,
            post,
        },
    };
});

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    useForm: () => hoisted.form,
}));

vi.mock('@/Layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

vi.mock('@/Components/Cronograma/GanttTimeline.vue', () => ({
    default: {
        props: ['filas', 'desde', 'dias', 'hoy'],
        template: '<div data-testid="gantt-simulado">{{ filas.length }}</div>',
    },
}));

import Simulador from './Index.vue';

const productos = [{ id: 1, codigo_sku: 'SKU-1', descripcion: 'Mesa de pino', unidad: 'u' }];

function props(overrides: Record<string, unknown> = {}) {
    return {
        productos,
        resultado: null,
        reordenamientos: [],
        cola: [
            { posicion: 1, orden_id: 7, producto: 'Silla' },
            { posicion: 2, orden_id: 9, producto: 'Mesa' },
        ],
        filtros: { articulo_id: null, cantidad: null, fecha_limite: null, posicion: 1 },
        ...overrides,
    };
}

describe('Simulador Predictivo', () => {
    beforeEach(() => {
        hoisted.post.mockReset();
    });

    function reordenamiento(overrides: Record<string, unknown> = {}) {
        return {
            id: 5,
            titulo: 'Adelantar la orden #9 a la posición 1',
            mensaje: 'Adelantar la orden #9 (Mesa) a la posición 1.',
            urgencia: 'baja',
            urgencia_etiqueta: 'Baja',
            impacto_dias: 1,
            evidencia: {
                posicion_actual: 2,
                posicion_sugerida: 1,
                dias_retraso_antes: 1,
                dias_retraso_despues: 0,
                ordenes_perjudicadas: [{ orden_id: 7, producto: 'Silla', dias_extra: 1 }],
            },
            motivos_al_aplicar: ['Urgencia comercial', 'Decisión gerencial'],
            puede_decidir: true,
            ...overrides,
        };
    }

    it('shows the queue reorderings and who they delay', () => {
        const wrapper = mount(Simulador, { props: props({ reordenamientos: [reordenamiento()] }) });

        const item = wrapper.get('[data-testid="reordenamiento"]');

        expect(item.text()).toContain('Adelantar la orden #9');
        expect(item.text()).toContain('Posición 2 → 1');
        expect(wrapper.get('[data-testid="perjudicadas"]').text()).toContain('#7 Silla (+1 d)');
    });

    it('hides the reordering panel when there is nothing to reorder', () => {
        const wrapper = mount(Simulador, { props: props() });

        expect(wrapper.find('[data-testid="reordenamientos"]').exists()).toBe(false);
    });

    it('applies a reordering from the simulator with the chosen reason', async () => {
        const wrapper = mount(Simulador, { props: props({ reordenamientos: [reordenamiento()] }) });

        await wrapper.get('[data-testid="aplicar-reordenamiento"]').trigger('click');
        await wrapper.get('[data-testid="motivo-aplicar"]').setValue('Decisión gerencial');
        await wrapper.get('[data-testid="dialogo-aplicar"] form').trigger('submit');

        expect(hoisted.post).toHaveBeenCalledWith('/predictivo/recomendaciones/5/aplicar', {
            preserveScroll: true,
            onSuccess: expect.any(Function),
        });
        expect(hoisted.form.motivo).toBe('Decisión gerencial');
    });

    it('only informs who cannot decide', () => {
        const wrapper = mount(Simulador, {
            props: props({ reordenamientos: [reordenamiento({ puede_decidir: false })] }),
        });

        expect(wrapper.find('[data-testid="aplicar-reordenamiento"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="sin-permiso-reordenar"]').text()).toContain(
            'gestiona la producción',
        );
    });

    it('renders the form and sends the simulation', async () => {
        const wrapper = mount(Simulador, { props: props() });

        await wrapper.get('form').trigger('submit');

        expect(hoisted.post).toHaveBeenCalledWith('/predictivo/simulador', {
            preserveScroll: true,
        });
    });

    it('lets the user place the simulated order after any real order', () => {
        const wrapper = mount(Simulador, { props: props() });

        const opciones = wrapper.findAll('[data-testid="posicion"] option');

        expect(opciones).toHaveLength(3);
        expect(opciones[0].text()).toContain('Al principio');
        expect(opciones[1].text()).toContain('Después de #7');
        expect(opciones[2].text()).toContain('Después de #9');
        expect((opciones[2].element as HTMLOptionElement).value).toBe('3');
    });

    it('draws the simulated schedule with the simulated order included', () => {
        const wrapper = mount(Simulador, {
            props: props({
                resultado: {
                    escenario_id: 1,
                    viable: true,
                    motivo: null,
                    pedido: {
                        articulo_id: 1,
                        articulo: 'Mesa de pino',
                        cantidad: 1,
                        fecha_limite: '2026-11-05',
                        fecha_fin_proyectada: '2026-11-02',
                        posicion: 2,
                    },
                    retrasos: [],
                    impacto_proyectado: 0,
                    cronograma: {
                        inicio: '2026-11-02',
                        hoy: '2026-11-02',
                        dias: 14,
                        filas: [{ orden_id: 7 }, { orden_id: -1 }, { orden_id: 9 }],
                    },
                },
            }),
        });

        const gantt = wrapper.get('[data-testid="gantt-simulado"]');

        expect(gantt.text()).toBe('3');
        expect(wrapper.get('[data-testid="cronograma-simulado"]').text()).toContain('posición 2');
    });

    it('asks for parameters before showing a result', () => {
        const wrapper = mount(Simulador, { props: props() });

        expect(wrapper.text()).toContain('para ver el impacto');
        expect(wrapper.find('[data-testid="resultado"]').exists()).toBe(false);
    });

    it('shows a viable scenario with the delayed orders', () => {
        const wrapper = mount(Simulador, {
            props: props({
                resultado: {
                    escenario_id: 7,
                    viable: true,
                    motivo: null,
                    pedido: {
                        articulo_id: 1,
                        articulo: 'Mesa de pino',
                        cantidad: 1,
                        fecha_limite: '2026-11-05',
                        fecha_fin_proyectada: '2026-11-02',
                        posicion: 1,
                    },
                    retrasos: [
                        {
                            orden_id: 3,
                            producto: 'Silla',
                            fecha_entrega: '2026-11-10',
                            dias_retraso: 1,
                        },
                    ],
                    impacto_proyectado: 1,
                    cronograma: null,
                },
            }),
        });

        expect(wrapper.get('[data-testid="resultado"]').text()).toContain('Escenario viable');
        expect(wrapper.get('[data-testid="fila-retraso"]').text()).toContain('Silla');
        expect(wrapper.text()).toContain('Impacto acumulado: 1 días');
    });

    it('shows an inviable scenario with its reason', () => {
        const wrapper = mount(Simulador, {
            props: props({
                resultado: {
                    escenario_id: 8,
                    viable: false,
                    motivo: 'no_llega_a_la_fecha_limite',
                    pedido: {
                        articulo_id: 1,
                        articulo: 'Mesa de pino',
                        cantidad: 2,
                        fecha_limite: '2026-11-02',
                        fecha_fin_proyectada: '2026-11-03',
                        posicion: 1,
                    },
                    retrasos: [],
                    impacto_proyectado: 0,
                    cronograma: null,
                },
            }),
        });

        expect(wrapper.get('[data-testid="resultado"]').text()).toContain('Escenario inviable');
        expect(wrapper.text()).toContain('no llega a la fecha límite');
        expect(wrapper.text()).toContain('No se retrasa ninguna orden existente.');
    });

    describe('verdict', () => {
        const resultado = {
            escenario_id: 1,
            viable: true,
            motivo: null,
            pedido: {
                articulo_id: 1,
                articulo: 'Mesa de pino',
                cantidad: 1,
                fecha_limite: '2026-11-05',
                fecha_fin_proyectada: '2026-11-02',
                posicion: 1,
            },
            retrasos: [],
            impacto_proyectado: 1,
            cronograma: null,
        };

        function veredicto(overrides: Record<string, unknown> = {}) {
            return {
                veredicto: 'aceptar_con_condiciones',
                titulo: 'Aceptar con condiciones',
                mensaje: 'Solo conviene si se renegocian las entregas de #7 (+1 d).',
                posicion_evaluada: 1,
                mejor_posicion: 2,
                fecha_minima_viable: null,
                ordenes_a_renegociar: [
                    {
                        orden_id: 7,
                        producto: 'Silla',
                        fecha_entrega: '2026-11-02',
                        dias_retraso: 1,
                    },
                ],
                impacto_dias: 1,
                tolerancia_dias: 2,
                recomendacion_id: 5,
                ...overrides,
            };
        }

        it('shows no verdict before simulating', () => {
            const wrapper = mount(Simulador, { props: props() });

            expect(wrapper.find('[data-testid="veredicto"]').exists()).toBe(false);
        });

        it('shows the verdict with the orders to renegotiate and the link to the center', () => {
            const wrapper = mount(Simulador, {
                props: props({ resultado, veredicto: veredicto() }),
            });

            expect(wrapper.get('[data-testid="veredicto-titulo"]').text()).toBe(
                'Aceptar con condiciones',
            );
            expect(wrapper.get('[data-testid="ordenes-a-renegociar"]').text()).toContain(
                '#7 · Silla',
            );
            expect(wrapper.get('[data-testid="ir-al-centro"]').attributes('href')).toBe(
                '/predictivo/recomendaciones',
            );
        });

        it('tries the suggested position by sending the form again', async () => {
            const wrapper = mount(Simulador, {
                props: props({ resultado, veredicto: veredicto() }),
            });

            await wrapper.get('[data-testid="probar-posicion"]').trigger('click');

            expect(hoisted.form.posicion).toBe(2);
            expect(hoisted.post).toHaveBeenCalledWith('/predictivo/simulador', {
                preserveScroll: true,
            });
        });

        it('shows the minimum viable date of a rejection and no extra actions', () => {
            const wrapper = mount(Simulador, {
                props: props({
                    resultado,
                    veredicto: veredicto({
                        veredicto: 'rechazar',
                        titulo: 'Rechazar el pedido',
                        mejor_posicion: null,
                        fecha_minima_viable: '2026-11-03',
                        ordenes_a_renegociar: [],
                        recomendacion_id: null,
                    }),
                }),
            });

            expect(wrapper.get('[data-testid="fecha-minima"]').text()).toContain('2026-11-03');
            expect(wrapper.find('[data-testid="probar-posicion"]').exists()).toBe(false);
            expect(wrapper.find('[data-testid="ir-al-centro"]').exists()).toBe(false);
        });
    });
});
