/**
 * Units that measure a continuous magnitude. Anything else counts discrete
 * items, so its quantities must be whole numbers.
 */
const UNIDADES_CONTINUAS = ['Kilogramo', 'Gramo', 'Metro', 'Metro cuadrado', 'Litro', 'Mililitro'];

export function permiteDecimales(unidad: string | null | undefined): boolean {
    return unidad !== null && unidad !== undefined && UNIDADES_CONTINUAS.includes(unidad);
}

/**
 * Value for the `step` attribute of a quantity input: 1 for discrete units
 * and two decimals for continuous ones.
 */
export function pasoDeCantidad(unidad: string | null | undefined): number {
    return permiteDecimales(unidad) ? 0.01 : 1;
}
