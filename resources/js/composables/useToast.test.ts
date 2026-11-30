import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mostrarToast, quitarToast, reiniciarToasts, toastsActivos } from './useToast';

describe('useToast', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reiniciarToasts();
    });

    afterEach(() => {
        reiniciarToasts();
        vi.useRealTimers();
    });

    it('shows a toast and hides it by itself after its duration', () => {
        // Arrange / Act
        mostrarToast('exito', 'Orden anulada.');

        // Assert
        expect(toastsActivos()).toHaveLength(1);
        expect(toastsActivos()[0]).toMatchObject({ tipo: 'exito', mensaje: 'Orden anulada.' });
        vi.advanceTimersByTime(3999);
        expect(toastsActivos()).toHaveLength(1);
        vi.advanceTimersByTime(1);
        expect(toastsActivos()).toHaveLength(0);
    });

    it('keeps error toasts visible longer than success toasts', () => {
        // Arrange
        mostrarToast('error', 'Sin stock.');

        // Act
        vi.advanceTimersByTime(4000);

        // Assert
        expect(toastsActivos()).toHaveLength(1);
        vi.advanceTimersByTime(4000);
        expect(toastsActivos()).toHaveLength(0);
    });

    it('stacks several toasts and removes only the dismissed one', () => {
        // Arrange
        const primero = mostrarToast('exito', 'Uno');
        mostrarToast('exito', 'Dos');

        // Act
        quitarToast(primero);

        // Assert
        expect(toastsActivos().map((toast) => toast.mensaje)).toEqual(['Dos']);
    });
});
