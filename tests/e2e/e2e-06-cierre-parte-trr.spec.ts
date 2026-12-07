import { expect, test, type Page } from '@playwright/test';
import { prepararEscenario } from './support/artisan';
import { sessionStateFile } from './support/users';

/**
 * E2E-06 — Cierre de Parte Diario que recalcula la TRR y actualiza el Gantt
 * (CU-PRED-02).
 *
 * Starts from the "cuello-de-botella" demo scenario: one order in progress that
 * meets its delivery date with a thin margin. The supervisor loads a weak daily
 * part (a fifth of the usual output) through the form. The queue runs `sync`
 * with the real ML engine, so the projection is recalculated before the page
 * returns. The Gantt of the production schedule must then show a different
 * projection. Whether the new projection also breaks the delivery date depends
 * on the scenario margin and on the model trained in previous runs, so the
 * conflict banner is not part of the assertion.
 */
test.use({ storageState: sessionStateFile('supervisor') });

test.beforeAll(() => {
    test.setTimeout(900_000);
    prepararEscenario('cuello-de-botella');
});

/** Titles of the Gantt bars of every order: stage, projected dates and progress. */
async function barrasDelGantt(page: Page): Promise<string[]> {
    await page.goto('/produccion/cronograma');
    const barras = page.locator('[data-testid^="barra-orden-"]');
    await expect(barras.first()).toBeVisible();

    // Titles read "stage · start → end · … · N% de avance"; drop the progress so only
    // the projected schedule is compared.
    return barras.evaluateAll((elementos) =>
        elementos.map((elemento) =>
            (elemento.getAttribute('title') ?? '').replace(/ · \d+% de avance$/, ''),
        ),
    );
}

test('un parte flojo recalcula la proyección y el Gantt la muestra actualizada', async ({
    page,
}) => {
    test.setTimeout(180_000);

    // Arrange
    const barrasAntes = await barrasDelGantt(page);

    await page.goto('/produccion/partes-diarios');
    const historial = page.locator('[data-testid="partes-historial-table"] tbody tr');
    // evaluateAll does not wait: make sure the history rows are rendered first.
    await expect(historial.first()).toBeVisible();
    const cantidades = await historial.evaluateAll((filas) =>
        filas.map((fila) => Number(fila.querySelectorAll('td')[2]?.textContent?.trim())),
    );
    const cantidadFloja = Math.floor(Math.max(...cantidades) * 0.2);
    expect(cantidadFloja).toBeGreaterThan(0);

    // Act
    await page.getByLabel('Cantidad').fill(String(cantidadFloja));
    await page
        .getByLabel('Observaciones')
        .fill('Falla en la sierra: producción reducida (E2E-06).');
    await page.getByRole('button', { name: 'Registrar parte' }).click();
    // The request waits for the synchronous recalculation with the ML engine.
    await expect(page.locator('[data-testid="partes-hoy-table"]')).toContainText(
        'Falla en la sierra',
        { timeout: 120_000 },
    );

    // Assert
    const barrasDespues = await barrasDelGantt(page);
    expect(barrasDespues).not.toEqual(barrasAntes);
});
