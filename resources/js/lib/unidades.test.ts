import { describe, it, expect } from 'vitest';
import { pasoDeCantidad, permiteDecimales } from './unidades';

describe('unidades helpers', () => {
    it('allows decimals only for continuous units', () => {
        expect(permiteDecimales('Metro cuadrado')).toBe(true);
        expect(permiteDecimales('Litro')).toBe(true);
        expect(permiteDecimales('Unidad')).toBe(false);
    });

    it('treats a missing unit as discrete', () => {
        expect(permiteDecimales(null)).toBe(false);
        expect(permiteDecimales(undefined)).toBe(false);
    });

    it('prefers the flag sent by the backend over the unit name', () => {
        expect(permiteDecimales('Unidad', true)).toBe(true);
        expect(permiteDecimales('Litro', false)).toBe(false);
        expect(pasoDeCantidad('Litro', false)).toBe(1);
        expect(pasoDeCantidad('Caja', true)).toBe(0.01);
    });

    it('returns the input step for the unit', () => {
        expect(pasoDeCantidad('Kilogramo')).toBe(0.01);
        expect(pasoDeCantidad('Unidad')).toBe(1);
    });
});
