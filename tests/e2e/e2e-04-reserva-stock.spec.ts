import { expect, test, type Page } from '@playwright/test';
import { BASE_URL } from './support/environment';
import { sessionStateFile } from './support/users';

/**
 * E2E-04 — Crear una reserva y ver que baja el stock disponible sin tocar el
 * físico (CU-INV).
 *
 * Reservations are only created by production orders (there is no manual
 * reservation screen), so the supervisor creates a covered order through the
 * UI and the stock manager checks the effect in the inventory screen. It runs
 * on the base catalog: the order is for the "Mesa Paraíso Extensible 1,80 m",
 * whose recipe takes 4 units of "Tablero de guatambú 18 mm" per table. The
 * assertions compare the stock before and after, so earlier reservations do
 * not matter.
 */
test.use({ storageState: sessionStateFile('stock') });

const SKU_INSUMO = 'MP-002';
const PRODUCTO = 'Mesa Paraíso Extensible 1,80 m';
const PLANIFICACION = 'Historial de producción';
const CONSUMO_POR_UNIDAD = 4;
const UNIDADES = 10;
const RESERVADO = CONSUMO_POR_UNIDAD * UNIDADES;

function diasDesdeHoy(dias: number): string {
    const fecha = new Date();
    fecha.setDate(fecha.getDate() + dias);
    const dd = String(fecha.getDate()).padStart(2, '0');
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');

    return `${dd}/${mm}/${fecha.getFullYear()}`;
}

/** Parses a quantity as the screen shows it (es-AR: "12.184,5"). */
function aNumero(texto: string | null): number {
    return Number((texto ?? '0').trim().replace(/\./g, '').replace(',', '.'));
}

/** Physical, committed and available stock shown for the raw material. */
async function stockDelInsumo(page: Page): Promise<{
    fisico: number;
    comprometido: number;
    disponible: number;
}> {
    await page.goto(`/inventario/articulos?buscar=${SKU_INSUMO}`);
    const celdas = page.getByRole('row').filter({ hasText: SKU_INSUMO }).getByRole('cell');
    await expect(celdas.first()).toHaveText(SKU_INSUMO);

    return {
        fisico: aNumero(await celdas.nth(4).textContent()),
        comprometido: aNumero(await celdas.nth(5).textContent()),
        disponible: aNumero(await celdas.nth(6).textContent()),
    };
}

test('una orden con insumos cubiertos reserva stock: baja el disponible y el físico no cambia', async ({
    page,
    browser,
}) => {
    // Arrange
    const antes = await stockDelInsumo(page);
    expect(antes.disponible).toBeGreaterThanOrEqual(RESERVADO);

    // Act: the supervisor creates a production order that the stock fully covers.
    const contexto = await browser.newContext({
        baseURL: BASE_URL,
        locale: 'es-AR',
        storageState: sessionStateFile('supervisor'),
    });
    const supervisor = await contexto.newPage();
    await supervisor.goto('/produccion/ordenes-de-produccion');
    await supervisor.getByRole('button', { name: 'Nueva orden' }).click();
    const orden = supervisor.getByTestId('nueva-orden-form');
    await orden.getByLabel('Planificación').selectOption({ label: PLANIFICACION });
    await orden.getByLabel('Fecha de entrega').fill(diasDesdeHoy(20));
    await supervisor.getByRole('heading', { name: 'Nueva orden' }).click();
    await orden.getByRole('combobox').nth(1).selectOption({ label: PRODUCTO });
    await orden.getByLabel('Cantidad por artículo').fill(String(UNIDADES));
    await orden.getByRole('button', { name: 'Guardar' }).click();

    // Assert: the order was created and it is not waiting for supplies.
    await expect(supervisor.getByTestId('nueva-orden-form')).toBeHidden();
    await supervisor.goto(
        `/produccion/ordenes-de-produccion?buscar=${encodeURIComponent(PRODUCTO)}`,
    );
    const filas = supervisor.getByRole('row').filter({ hasText: PRODUCTO });
    await expect(filas.first()).toBeVisible();
    // The stock deltas below prove the new order reserved its supplies; the first
    // matching row may belong to an older order of the same product.
    await contexto.close();

    // Assert: available stock dropped by the recipe quantity, physical stock did not.
    const despues = await stockDelInsumo(page);
    expect(despues.fisico).toBe(antes.fisico);
    expect(despues.comprometido).toBe(antes.comprometido + RESERVADO);
    expect(despues.disponible).toBe(antes.disponible - RESERVADO);
});
