import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick, reactive } from 'vue';

const hoisted = vi.hoisted(() => ({
    page: {
        props: {
            flash: { success: null as string | null },
            errors: {} as Record<string, string>,
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => reactive(hoisted.page),
}));

import ToastContainer from './ToastContainer.vue';
import { mostrarToast, reiniciarToasts, toastsActivos } from '../composables/useToast';

const pagina = reactive(hoisted.page);
const montaje = { attachTo: document.body };

describe('ToastContainer', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reiniciarToasts();
        pagina.props.flash = { success: null };
        pagina.props.errors = {};
    });

    afterEach(() => {
        reiniciarToasts();
        vi.useRealTimers();
        document.body.innerHTML = '';
    });

    it('turns the success flash message into a toast that hides by itself', async () => {
        // Arrange
        pagina.props.flash = { success: 'Orden anulada.' };

        // Act
        const wrapper = mount(ToastContainer, montaje);
        await nextTick();

        // Assert
        const toast = document.body.querySelector('[data-testid="toast-exito"]');
        expect(toast?.textContent).toContain('Orden anulada.');
        expect(toast?.getAttribute('role')).toBe('status');
        vi.advanceTimersByTime(4000);
        await nextTick();
        expect(document.body.querySelector('[data-testid="toast-exito"]')).toBeNull();
        wrapper.unmount();
    });

    it('reports page-level business errors as error toasts, ignoring field errors', async () => {
        // Arrange
        pagina.props.errors = {
            insumos: 'Faltan insumos: Barniz.',
            cantidad: 'La cantidad es obligatoria.',
        };

        // Act
        const wrapper = mount(ToastContainer, montaje);
        await nextTick();

        // Assert
        const errores = document.body.querySelectorAll('[data-testid="toast-error"]');
        expect(errores).toHaveLength(1);
        expect(errores[0].textContent).toContain('Faltan insumos: Barniz.');
        expect(errores[0].getAttribute('role')).toBe('alert');
        wrapper.unmount();
    });

    it('shows a toast again when a new response carries a new message', async () => {
        // Arrange
        const wrapper = mount(ToastContainer, montaje);
        pagina.props.flash = { success: 'Guardado.' };
        await nextTick();
        vi.advanceTimersByTime(4000);
        await nextTick();

        // Act
        pagina.props.flash = { success: 'Guardado.' };
        await nextTick();

        // Assert
        expect(toastsActivos()).toHaveLength(1);
        expect(toastsActivos()[0].mensaje).toBe('Guardado.');
        wrapper.unmount();
    });

    it('lets the user dismiss a toast with its close button', async () => {
        // Arrange
        const wrapper = mount(ToastContainer, montaje);
        mostrarToast('exito', 'Hecho.');
        await nextTick();

        // Act
        document.body.querySelector<HTMLButtonElement>('[aria-label="Cerrar mensaje"]')?.click();
        await nextTick();

        // Assert
        expect(document.body.querySelector('[data-testid="toast-exito"]')).toBeNull();
        wrapper.unmount();
    });
});
