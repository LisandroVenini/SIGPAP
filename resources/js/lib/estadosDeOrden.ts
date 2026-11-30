/** States of a production order that already started on the shop floor and is not closed yet. */
const ESTADOS_EN_PRODUCCION = ['En Curso', 'Pendiente de control de calidad'];

export function enProduccion(estado: string): boolean {
    return ESTADOS_EN_PRODUCCION.includes(estado);
}
