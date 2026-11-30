import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import InsumosFaltantes from './InsumosFaltantes.vue';

describe('InsumosFaltantes', () => {
    it('lists each missing supply with its quantity and unit', () => {
        // Arrange
        const insumos = [
            { articulo: 'Barniz poliuretánico', unidad: 'Litro', falta: 153 },
            { articulo: 'Tornillos surtidos', unidad: null, falta: 112 },
        ];

        // Act
        const wrapper = mount(InsumosFaltantes, { props: { ordenId: 7, insumos } });

        // Assert
        const bloque = wrapper.find('[data-testid="insumos-faltantes-7"]');
        expect(bloque.exists()).toBe(true);
        expect(bloque.findAll('li')).toHaveLength(2);
        expect(bloque.text()).toContain('Barniz poliuretánico');
        expect(bloque.text()).toContain('153 Litro');
        expect(bloque.text()).toContain('Tornillos surtidos');
        expect(bloque.text()).toContain('112');
    });
});
