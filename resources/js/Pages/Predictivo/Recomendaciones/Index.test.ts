import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { enableAutoUnmount, mount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

const hoisted = vi.hoisted(() => {
    const makeForm = () => ({
        motivo: '',
        detalle: '',
        errors: {} as Record<string, string>,
        processing: false,
        reset: vi.fn(),
        clearErrors: vi.fn(),
        post: vi.fn(),
    });

    return {
        aplicar: makeForm(),
        descartar: makeForm(),
        forms: [] as unknown[],
        get: vi.fn(),
        postRouter: vi.fn(),
    };
});

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    router: { get: hoisted.get, post: hoisted.postRouter },
    useForm: () =>
        hoisted.forms.length === 0 ? (hoisted.forms.push(1), hoisted.aplicar) : hoisted.descartar,
}));

vi.mock('@/Layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

import Recomendaciones from './Index.vue';

function recomendacion(overrides: Record<string, unknown> = {}) {
    return {
        id: 1,
        tipo: 'reordenar_cola',
        tipo_etiqueta: 'Reordenar la cola',
        estado: 'nueva',
        estado_etiqueta: 'Nueva',
        urgencia: 'alta',
        urgencia_etiqueta: 'Alta',
        titulo: 'Adelantar la orden #12 a la posición 2',
        mensaje: 'Baja el retraso de 3 a 0 días.',
        impacto_dias: 3,
        evidencia: { retraso_antes: 3 },
        accion: {},
        motivos_al_aplicar: ['Urgencia comercial', 'Decisión gerencial'],
        vence_en: '2026-12-03T08:00:00Z',
        decidida_en: null,
        motivo_descarte: null,
        enlace: null,
        puede_decidir: true,
        ...overrides,
    };
}

function props(overrides: Record<string, unknown> = {}) {
    return {
        recomendaciones: [recomendacion()],
        contadores: { nuevas: 1, aceptadas_semana: 2, descartadas_semana: 0, dias_evitados: 5 },
        filtros: { tipo: null, urgencia: null, estado: 'nueva' },
        tipos: [{ valor: 'reordenar_cola', etiqueta: 'Reordenar la cola' }],
        urgencias: [{ valor: 'alta', etiqueta: 'Alta' }],
        estados: [{ valor: 'nueva', etiqueta: 'Nueva' }],
        ...overrides,
    };
}

describe('Recomendaciones/Index', () => {
    beforeEach(() => {
        hoisted.forms.length = 0;
        hoisted.aplicar.post.mockReset();
        hoisted.descartar.post.mockReset();
        hoisted.get.mockReset();
        hoisted.postRouter.mockReset();
        hoisted.aplicar.errors = {};
        hoisted.descartar.errors = {};
    });

    it('shows the counters and the recommendation with its impact', () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        expect(wrapper.get('[data-testid="contador-nuevas"]').text()).toBe('1');
        expect(wrapper.get('[data-testid="contador-dias"]').text()).toBe('5');
        expect(wrapper.get('[data-testid="recomendacion"]').text()).toContain(
            'Adelantar la orden #12',
        );
        expect(wrapper.get('[data-testid="impacto"]').text()).toBe('3 d');
        expect(wrapper.get('[data-testid="urgencia"]').text()).toContain('alta');
    });

    it('shows an empty message when there is nothing to show', () => {
        const wrapper = mount(Recomendaciones, { props: props({ recomendaciones: [] }) });

        expect(wrapper.find('[data-testid="sin-recomendaciones"]').exists()).toBe(true);
    });

    it('hides apply and discard when the user cannot decide', () => {
        const wrapper = mount(Recomendaciones, {
            props: props({ recomendaciones: [recomendacion({ puede_decidir: false })] }),
        });

        expect(wrapper.find('[data-testid="aplicar"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="descartar"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="ver-evidencia"]').exists()).toBe(true);
    });

    it('applies with the chosen reason after the confirmation step', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="aplicar"]').trigger('click');
        await wrapper.get('[data-testid="motivo-aplicar"]').setValue('Decisión gerencial');
        await wrapper.get('[data-testid="dialogo-aplicar"] form').trigger('submit');

        expect(hoisted.aplicar.post).toHaveBeenCalledTimes(1);
        expect(hoisted.aplicar.post.mock.calls[0][0]).toBe('/predictivo/recomendaciones/1/aplicar');
        expect(hoisted.aplicar.motivo).toBe('Decisión gerencial');
    });

    it('does not apply until the user confirms', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="aplicar"]').trigger('click');

        expect(wrapper.find('[data-testid="dialogo-aplicar"]').exists()).toBe(true);
        expect(hoisted.aplicar.post).not.toHaveBeenCalled();
    });

    it('shows the errors returned when applying', async () => {
        hoisted.aplicar.errors = { recomendacion: 'Los datos cambiaron.' };
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="aplicar"]').trigger('click');

        expect(wrapper.get('[data-testid="errores-aplicar"]').text()).toContain(
            'Los datos cambiaron.',
        );
    });

    it('discards with an optional reason', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="descartar"]').trigger('click');
        await wrapper.get('[data-testid="motivo-descarte"]').setValue('Ya resuelto');
        await wrapper.get('[data-testid="dialogo-descartar"] form').trigger('submit');

        expect(hoisted.descartar.post).toHaveBeenCalledTimes(1);
        expect(hoisted.descartar.post.mock.calls[0][0]).toBe(
            '/predictivo/recomendaciones/1/descartar',
        );
        expect(hoisted.descartar.motivo).toBe('Ya resuelto');
    });

    it('opens the evidence drawer with the rule data', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="ver-evidencia"]').trigger('click');

        expect(wrapper.get('[data-testid="drawer-evidencia"]').text()).toContain('retraso antes');
        expect(wrapper.get('[data-testid="drawer-evidencia"]').text()).toContain('3');

        await wrapper.get('[data-testid="cerrar-evidencia"]').trigger('click');

        expect(wrapper.find('[data-testid="drawer-evidencia"]').exists()).toBe(false);
    });

    it('reloads with the chosen filters', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="filtro-urgencia"]').setValue('alta');

        expect(hoisted.get).toHaveBeenCalledWith(
            '/predictivo/recomendaciones',
            { tipo: undefined, urgencia: 'alta', estado: 'nueva' },
            expect.objectContaining({ preserveState: true }),
        );
    });

    it('recalculates on demand', async () => {
        const wrapper = mount(Recomendaciones, { props: props() });

        await wrapper.get('[data-testid="recalcular"]').trigger('click');

        expect(hoisted.postRouter).toHaveBeenCalledWith(
            '/predictivo/recomendaciones/recalcular',
            {},
            expect.anything(),
        );
    });

    it('offers the next step of an accepted recommendation', () => {
        const wrapper = mount(Recomendaciones, {
            props: props({
                recomendaciones: [
                    recomendacion({
                        estado: 'aceptada',
                        estado_etiqueta: 'Aceptada',
                        puede_decidir: false,
                        enlace: {
                            etiqueta: 'Crear la orden',
                            url: '/produccion/ordenes-de-produccion?nueva=1',
                        },
                    }),
                ],
            }),
        });

        expect(wrapper.get('[data-testid="enlace-siguiente"]').attributes('href')).toBe(
            '/produccion/ordenes-de-produccion?nueva=1',
        );
        expect(wrapper.find('[data-testid="aplicar"]').exists()).toBe(false);
    });
});
