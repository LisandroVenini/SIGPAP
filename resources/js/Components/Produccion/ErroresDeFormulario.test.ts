import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ErroresDeFormulario from './ErroresDeFormulario.vue';

describe('ErroresDeFormulario', () => {
    it('renders nothing when there are no errors', () => {
        // Act
        const wrapper = mount(ErroresDeFormulario, { props: { errors: {} } });

        // Assert
        expect(wrapper.find('p').exists()).toBe(false);
        expect(wrapper.text()).toBe('');
    });

    it('renders one line per field error', () => {
        // Arrange
        const errors = {
            motivo: 'El motivo es obligatorio.',
            cantidad: 'La cantidad debe ser mayor a cero.',
        };

        // Act
        const wrapper = mount(ErroresDeFormulario, { props: { errors } });

        // Assert
        const lineas = wrapper.findAll('p');
        expect(lineas).toHaveLength(2);
        expect(lineas[0].text()).toBe('El motivo es obligatorio.');
        expect(lineas[1].text()).toBe('La cantidad debe ser mayor a cero.');
    });
});
