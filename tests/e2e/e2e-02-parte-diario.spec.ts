import { expect, test, type Page } from '@playwright/test';
import { prepararEscenario } from './support/artisan';
import { sessionStateFile } from './support/users';

/**
 * E2E-02 — Cargar un Parte Diario y ver el avance y el desgaste actualizados
 * (CU-PROD-xx, CU-PRED-02).
 *
 * Starts from the "cuello-de-botella" demo scenario: one order in progress
 * with machinery assigned and four earlier daily parts. The supervisor loads
 * one more part through the form and checks, in the UI, that the stage
 * progress and the machine wear grew by exactly the loaded quantity.
 */
test.use({ storageState: sessionStateFile('supervisor') });

const CANTIDAD = 50;

test.beforeAll(() => {
    test.setTimeout(900_000);
    prepararEscenario('cuello-de-botella');
});

async function desgasteDe(page: Page, maquinaria: string): Promise<number> {
    await page.goto('/produccion/maquinarias');
    await page.getByLabel('Buscar maquinaria').fill(maquinaria);
    await page.getByRole('button', { name: 'Buscar', exact: true }).click();
    const fila = page.getByRole('row').filter({ hasText: maquinaria }).first();
    await expect(fila).toBeVisible();

    return Number(((await fila.getByRole('cell').nth(3).textContent()) ?? '').trim());
}

test('el parte diario suma al avance de la etapa y al desgaste de la maquinaria', async ({
    page,
}) => {
    test.setTimeout(180_000);

    // Arrange
    await page.goto('/produccion/partes-diarios');
    const primeraFila = page.locator('[data-testid="etapas-table"] tbody tr').first();
    const producidaAntes = Number(
        ((await primeraFila.getByRole('cell').nth(2).textContent()) ?? '').trim(),
    );
    const faltanteAntes = Number(
        ((await primeraFila.getByRole('cell').nth(3).textContent()) ?? '').trim(),
    );
    const maquinaria = (
        (await page.locator('#maquinaria_id option:checked').textContent()) ?? ''
    ).trim();
    expect(maquinaria).not.toBe('');
    const desgasteAntes = await desgasteDe(page, maquinaria);

    // Act
    await page.goto('/produccion/partes-diarios');
    await page.getByLabel('Cantidad').fill(String(CANTIDAD));
    await page.getByLabel('Observaciones').fill('Parte cargado por la prueba E2E-02.');
    await page.getByRole('button', { name: 'Registrar parte' }).click();

    // Assert
    const tablaHoy = page.locator('[data-testid="partes-hoy-table"]');
    await expect(tablaHoy).toContainText('Parte cargado por la prueba E2E-02.', {
        timeout: 60_000,
    });
    await expect(tablaHoy).toContainText(maquinaria);
    const fila = page.locator('[data-testid="etapas-table"] tbody tr').first();
    await expect(fila.getByRole('cell').nth(2)).toHaveText(String(producidaAntes + CANTIDAD));
    await expect(fila.getByRole('cell').nth(3)).toHaveText(String(faltanteAntes - CANTIDAD));
    expect(await desgasteDe(page, maquinaria)).toBe(desgasteAntes + CANTIDAD);
});
