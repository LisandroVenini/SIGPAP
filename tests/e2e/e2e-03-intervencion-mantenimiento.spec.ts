import { expect, test, type Page } from '@playwright/test';
import { prepararEscenario } from './support/artisan';
import { sessionStateFile } from './support/users';

/**
 * E2E-03 — Registrar una intervención que libera el bloqueo y resetea el
 * desgaste (CU-PROD-xx, mantenimiento).
 *
 * Maintenance lives under `produccion.gestionar`, so the supervisor drives it.
 * Starts from the "cuello-de-botella" demo scenario (order in progress with
 * machinery assigned). The base data has no maintenance plan, so one with a
 * low threshold is created through the UI and a daily part is loaded, which
 * blocks the machine through the real wear rule. Then the intervention is
 * registered.
 */
test.use({ storageState: sessionStateFile('supervisor') });

const UMBRAL = '1';
const UMBRAL_EN_LA_TABLA = '1.00';
const CANTIDAD = 10;

test.beforeAll(() => {
    test.setTimeout(900_000);
    prepararEscenario('cuello-de-botella');
});

async function estadoYDesgaste(
    page: Page,
    maquinaria: string,
): Promise<{ estado: string; desgaste: number }> {
    await page.goto('/produccion/maquinarias');
    await page.getByLabel('Buscar maquinaria').fill(maquinaria);
    await page.getByRole('button', { name: 'Buscar', exact: true }).click();
    const fila = page.getByRole('row').filter({ hasText: maquinaria }).first();
    await expect(fila).toBeVisible();
    const celdas = fila.getByRole('cell');

    return {
        estado: ((await celdas.nth(2).textContent()) ?? '').trim(),
        desgaste: Number(((await celdas.nth(3).textContent()) ?? '').trim()),
    };
}

test('una intervención libera la máquina bloqueada y deja su desgaste en 0', async ({ page }) => {
    test.setTimeout(180_000);

    // Arrange
    await page.goto('/produccion/partes-diarios');
    const maquinaria = (
        (await page.locator('#maquinaria_id option:checked').textContent()) ?? ''
    ).trim();
    expect(maquinaria).not.toBe('');

    await page.goto('/produccion/planes-de-mantenimiento');
    await page.getByRole('button', { name: 'Nuevo plan' }).click();
    await page.getByLabel('Máquina').selectOption({ label: maquinaria });
    await page.getByLabel('Umbral de uso').fill(UMBRAL);
    await page.getByLabel('Descripción').fill('Plan creado por la prueba E2E-03.');
    await page.getByRole('button', { name: 'Guardar', exact: true }).click();
    const filaDelPlan = page.getByRole('row').filter({ hasText: maquinaria });
    await expect(filaDelPlan.getByRole('cell').nth(1)).toHaveText(UMBRAL_EN_LA_TABLA);

    await page.goto('/produccion/partes-diarios');
    await page.getByLabel('Cantidad').fill(String(CANTIDAD));
    // Inertia submits over XHR without a new navigation, so wait for the POST
    // response itself: the table may already be visible before it finishes.
    const envio = page.waitForResponse((respuesta) => respuesta.request().method() === 'POST');
    await page.getByRole('button', { name: 'Registrar parte' }).click();
    await envio;
    await expect(page.locator('[data-testid="partes-hoy-table"]')).toBeVisible({
        timeout: 60_000,
    });

    const bloqueada = await estadoYDesgaste(page, maquinaria);
    expect(bloqueada.estado).toBe('Bloqueada');
    expect(bloqueada.desgaste).toBeGreaterThanOrEqual(CANTIDAD);

    // Act
    await page.goto('/produccion/planes-de-mantenimiento');
    await expect(filaDelPlan.getByText('Bloqueada')).toBeVisible();
    await filaDelPlan.getByRole('button', { name: 'Registrar mantenimiento' }).click();
    await page.getByLabel('Tipo').fill('Correctivo');
    await page.getByLabel('Responsable').fill('Taller interno E2E');
    await page.getByLabel('Observaciones').fill('Intervención registrada por la prueba E2E-03.');
    await page.getByRole('button', { name: 'Guardar', exact: true }).click();

    // Assert
    await expect(filaDelPlan.getByText('Disponible')).toBeVisible();
    await expect(
        page.getByRole('row').filter({ hasText: 'Intervención registrada por la prueba E2E-03.' }),
    ).toContainText(maquinaria);
    const liberada = await estadoYDesgaste(page, maquinaria);
    expect(liberada).toEqual({ estado: 'Disponible', desgaste: 0 });
});
