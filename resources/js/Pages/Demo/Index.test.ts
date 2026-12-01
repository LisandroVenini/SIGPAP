import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { enableAutoUnmount, mount } from '@vue/test-utils';

enableAutoUnmount(afterEach);

const hoisted = vi.hoisted(() => ({ post: vi.fn() }));

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<div />' },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { post: hoisted.post },
}));

vi.mock('@/Layouts/AppLayout.vue', () => ({
    default: { template: '<div><slot /></div>' },
}));

import Demo from './Index.vue';

type Escenario = InstanceType<typeof Demo>['$props']['escenarios'][number];

function escenario(overrides: Partial<Escenario> = {}): Escenario {
    return {
        clave: 'cuello-de-botella',
        titulo: 'Cuello de botella predictivo',
        descripcion: 'El sistema avisa antes de que se incumpla la entrega.',
        guion: ['Mostrar la orden en verde', 'Registrar el parte flojo'],
        enlaces: [{ etiqueta: 'Ver el tablero', url: '/predictivo/tablero' }],
        etiqueta_de_disparo: 'Registrar parte flojo',
        estado: 'sin_preparar',
        ...overrides,
    };
}

describe('Panel de demostración', () => {
    beforeEach(() => {
        hoisted.post.mockReset();
    });

    it('lists every scenario with its script and links', () => {
        const wrapper = mount(Demo, { props: { escenarios: [escenario()] } });

        const tarjeta = wrapper.get('[data-testid="escenario"]');

        expect(tarjeta.text()).toContain('Cuello de botella predictivo');
        expect(tarjeta.text()).toContain('Registrar el parte flojo');
        expect(tarjeta.get('[data-testid="enlace-escenario"]').attributes('href')).toBe(
            '/predictivo/tablero',
        );
    });

    it('prepares a scenario through its own route', async () => {
        const wrapper = mount(Demo, { props: { escenarios: [escenario()] } });

        await wrapper.get('[data-testid="preparar"]').trigger('click');

        expect(hoisted.post).toHaveBeenCalledWith(
            '/demo/cuello-de-botella/preparar',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('only lets the presenter fire a prepared scenario', async () => {
        const sinPreparar = mount(Demo, { props: { escenarios: [escenario()] } });
        expect(sinPreparar.get('[data-testid="disparar"]').attributes('disabled')).toBeDefined();

        const preparado = mount(Demo, {
            props: { escenarios: [escenario({ estado: 'preparado' })] },
        });
        await preparado.get('[data-testid="disparar"]').trigger('click');

        expect(hoisted.post).toHaveBeenCalledWith(
            '/demo/cuello-de-botella/disparar',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('hides the trigger of a scenario the audience completes live', () => {
        const wrapper = mount(Demo, {
            props: { escenarios: [escenario({ etiqueta_de_disparo: null })] },
        });

        expect(wrapper.find('[data-testid="disparar"]').exists()).toBe(false);
    });

    it('asks for confirmation before wiping the plant data', async () => {
        const wrapper = mount(Demo, { props: { escenarios: [] } });

        await wrapper.get('[data-testid="reiniciar"]').trigger('click');
        expect(hoisted.post).not.toHaveBeenCalled();

        await wrapper.get('[data-testid="confirmar-reinicio"]').trigger('click');

        expect(hoisted.post).toHaveBeenCalledWith(
            '/demo/reiniciar',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });
});
