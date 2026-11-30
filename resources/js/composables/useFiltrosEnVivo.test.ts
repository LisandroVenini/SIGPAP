import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick, ref } from 'vue';
import { useFiltrosEnVivo } from './useFiltrosEnVivo';

function montar(aplicar: () => void) {
    const busqueda = ref('');
    const estado = ref('');

    const wrapper = mount(
        defineComponent({
            setup() {
                useFiltrosEnVivo(() => [busqueda.value, estado.value], aplicar, 300);

                return () => null;
            },
        }),
    );

    return { wrapper, busqueda, estado };
}

describe('useFiltrosEnVivo', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('applies the filters after the wait time without any button press', async () => {
        // Arrange
        const aplicar = vi.fn();
        const { busqueda } = montar(aplicar);

        // Act
        busqueda.value = 'mesa';
        await nextTick();

        // Assert
        expect(aplicar).not.toHaveBeenCalled();
        vi.advanceTimersByTime(300);
        expect(aplicar).toHaveBeenCalledTimes(1);
    });

    it('coalesces rapid changes into a single call', async () => {
        // Arrange
        const aplicar = vi.fn();
        const { busqueda, estado } = montar(aplicar);

        // Act
        busqueda.value = 'm';
        await nextTick();
        vi.advanceTimersByTime(100);
        busqueda.value = 'me';
        estado.value = 'Activo';
        await nextTick();
        vi.advanceTimersByTime(299);

        // Assert
        expect(aplicar).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(aplicar).toHaveBeenCalledTimes(1);
    });

    it('does not apply anything on mount nor after unmounting', async () => {
        // Arrange
        const aplicar = vi.fn();
        const { wrapper, busqueda } = montar(aplicar);

        // Act
        vi.advanceTimersByTime(1000);
        busqueda.value = 'x';
        await nextTick();
        wrapper.unmount();
        vi.advanceTimersByTime(1000);

        // Assert
        expect(aplicar).not.toHaveBeenCalled();
    });
});
