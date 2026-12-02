import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import PieDeFormulario from './PieDeFormulario.vue';

const props = { procesando: false, texto: 'Guardar', textoProcesando: 'Guardando…' };

describe('PieDeFormulario', () => {
    it('shows the action text and an enabled submit button while idle', () => {
        // Act
        const wrapper = mount(PieDeFormulario, { props });

        // Assert
        const enviar = wrapper.find('button[type="submit"]');
        expect(enviar.text()).toBe('Guardar');
        expect(enviar.attributes('disabled')).toBeUndefined();
        expect(enviar.classes()).toContain('bg-teja');
    });

    it('disables the submit button and shows the processing text while processing', () => {
        // Act
        const wrapper = mount(PieDeFormulario, { props: { ...props, procesando: true } });

        // Assert
        const enviar = wrapper.find('button[type="submit"]');
        expect(enviar.text()).toBe('Guardando…');
        expect(enviar.attributes('disabled')).toBeDefined();
    });

    it('uses the danger style when peligro is set', () => {
        // Act
        const wrapper = mount(PieDeFormulario, { props: { ...props, peligro: true } });

        // Assert
        expect(wrapper.find('button[type="submit"]').classes()).toContain('bg-oxide');
    });

    it('emits cancelar when the cancel button is clicked', async () => {
        // Arrange
        const wrapper = mount(PieDeFormulario, { props });

        // Act
        await wrapper.find('button[type="button"]').trigger('click');

        // Assert
        expect(wrapper.emitted('cancelar')).toHaveLength(1);
    });
});
