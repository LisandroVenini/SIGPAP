import { expect, test } from '@playwright/test';
import { sessionStateFile } from './support/users';

/**
 * E2E-08 — Consultar la trazabilidad de una operación crítica (Administrador).
 *
 * The administrator changes a global parameter (a critical operation that is
 * audited as `actualizar_parametro`) and then finds the event in the audit log
 * with who, when, the action and the previous and new state.
 */
const PARAMETRO = 'predictivo_reentrenamiento';
const VALORES = ['lunes_0300', 'martes_0400'];

test.use({ storageState: sessionStateFile('administrador') });

test('el cambio de un parámetro global queda registrado en la auditoría', async ({ page }) => {
    // Arrange
    await page.goto('/usuarios/configuracion');
    const campo = page.locator(`#${PARAMETRO}`);
    const valorAnterior = await campo.inputValue();
    // Pick a value different from the current one, so the change is always real.
    const VALOR_NUEVO = VALORES.find((valor) => valor !== valorAnterior) ?? VALORES[0];

    // Act
    await campo.fill(VALOR_NUEVO);
    const guardado = page.waitForResponse(
        (respuesta) =>
            respuesta.url().endsWith('/usuarios/configuracion') &&
            respuesta.request().method() === 'PUT',
    );
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    expect((await guardado).status()).toBeLessThan(400);
    await page.goto('/auditoria');
    await page.getByLabel('Acción').selectOption('actualizar_parametro');
    await page.getByLabel('Usuario').selectOption({ label: 'E2E Administrador' });

    // Assert
    const filas = page.locator('tbody tr');
    await expect(filas.first()).toContainText('actualizar_parametro');
    await expect(filas.first()).toContainText('E2E Administrador');
    await expect(filas.first().locator('td').nth(0)).toHaveText(/^\d{4}-\d{2}-\d{2}$/);
    await expect(filas.first().locator('td').nth(1)).toHaveText(/^\d{2}:\d{2}$/);

    let encontrado = false;
    const cantidad = await filas.count();
    for (let indice = 0; indice < cantidad && !encontrado; indice++) {
        await filas.nth(indice).getByTestId('ver-detalle').click();
        const detalle = page.getByTestId('detalle-auditoria');
        const nuevo = await detalle
            .getByText('Estado nuevo')
            .locator('xpath=following-sibling::pre')
            .innerText();
        if (nuevo.includes(`"${VALOR_NUEVO}"`)) {
            encontrado = true;
            const anterior = await detalle
                .getByText('Estado anterior')
                .locator('xpath=following-sibling::pre')
                .innerText();
            expect(anterior).toContain(`"${valorAnterior}"`);
            await expect(detalle).toContainText('E2E Administrador');
            await expect(detalle).toContainText('actualizar_parametro');
        }
        await detalle.getByRole('button', { name: 'Cerrar' }).click();
    }
    expect(encontrado, 'evento del parámetro modificado en la primera página').toBe(true);
});

/**
 * CU-USR-07: a numeric global parameter edited on the configuration screen is
 * saved and survives a reload.
 *
 * Known defect DEF-19 (informe de pruebas): the number inputs send a JS number,
 * and ActualizarConfiguracionRequest keeps `'parametros.*' => 'string'` for every
 * parameter without its own numeric rule (e.g. prod_umbral_calidad), so those
 * values are rejected. That case is marked as an expected failure until fixed.
 */
for (const { parametro, valores, defecto } of [
    { parametro: 'compras_ranking_ventana_meses', valores: ['24', '18'], defecto: false },
    { parametro: 'prod_umbral_calidad', valores: ['90', '85'], defecto: true },
]) {
    test(`el parámetro numérico ${parametro} editado se guarda`, async ({ page }) => {
        test.fail(defecto, 'DEF-19: numeric value rejected by the parametros.* string rule');

        // Arrange
        await page.goto('/usuarios/configuracion');
        const campo = page.locator(`#${parametro}`);
        const actual = Number(await campo.inputValue());
        const nuevo = valores.find((valor) => Number(valor) !== actual) ?? valores[0];

        // Act
        await campo.fill(nuevo);
        const guardado = page.waitForResponse(
            (respuesta) =>
                respuesta.url().endsWith('/usuarios/configuracion') &&
                respuesta.request().method() === 'PUT',
        );
        await page.getByRole('button', { name: 'Guardar cambios' }).click();
        const respuesta = await guardado;
        await page.waitForLoadState('networkidle');

        // Assert
        expect(respuesta.status()).toBeLessThan(400);
        await expect(page.getByText('Revisá los valores ingresados.')).toHaveCount(0);
        await page.reload();
        expect(Number(await page.locator(`#${parametro}`).inputValue())).toBe(Number(nuevo));
    });
}
