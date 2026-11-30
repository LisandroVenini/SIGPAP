import { describe, expect, it } from 'vitest';
import { enProduccion } from './estadosDeOrden';

describe('enProduccion', () => {
    it('is true for the orders that are on the shop floor', () => {
        expect(enProduccion('En Curso')).toBe(true);
        expect(enProduccion('Pendiente de control de calidad')).toBe(true);
    });

    it('is false for the orders that did not start or already finished', () => {
        for (const estado of [
            'Pendiente de asignación',
            'Pendiente por Insumos',
            'Asignada',
            'Pospuesta',
            'Cerrada',
            'Anulada',
        ]) {
            expect(enProduccion(estado)).toBe(false);
        }
    });
});
