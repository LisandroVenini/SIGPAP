/**
 * Units that measure a continuous magnitude. Anything else counts discrete
 * items, so its quantities must be whole numbers.
 */
const UNIDADES_CONTINUAS = ['Kilogramo', 'Gramo', 'Metro', 'Metro cuadrado', 'Litro', 'Mililitro'];

/**
 * The backend decides through the unit's `permite_decimales` flag; the name
 * list only covers payloads that do not carry the flag yet.
 */
export function permiteDecimales(
    unidad: string | null | undefined,
    permite?: boolean | null,
): boolean {
    if (typeof permite === 'boolean') {
        return permite;
    }

    return unidad !== null && unidad !== undefined && UNIDADES_CONTINUAS.includes(unidad);
}

/**
 * Value for the `step` attribute of a quantity input: 1 for discrete units
 * and two decimals for continuous ones.
 */
export function pasoDeCantidad(
    unidad: string | null | undefined,
    permite?: boolean | null,
): number {
    return permiteDecimales(unidad, permite) ? 0.01 : 1;
}
