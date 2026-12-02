import { expect, test } from '@playwright/test';
import { prepararEscenario } from './support/artisan';
import { BASE_URL } from './support/environment';
import { sessionStateFile } from './support/users';

/**
 * E2E-07 — Dashboard gerencial con KPIs, Gantt y alertas (Gerencia).
 *
 * The "cuello-de-botella" demo scenario leaves one order in progress. The
 * administrator records the weak daily part through the Demo panel, which makes
 * the system raise the predictive bottleneck alert. Then Gerencia reviews the
 * dashboard, the predictive board (KPIs and Gantt) and the alert list.
 */
const TITULO_ESCENARIO = 'Cuello de botella predictivo';

test.describe('E2E-07: dashboard gerencial', () => {
    test.use({ storageState: sessionStateFile('gerente') });

    test.beforeAll(async ({ browser }) => {
        test.setTimeout(20 * 60_000);
        prepararEscenario('cuello-de-botella');

        const contexto = await browser.newContext({
            baseURL: BASE_URL,
            storageState: sessionStateFile('administrador'),
        });
        const pagina = await contexto.newPage();
        await pagina.goto('/demo');
        const escenario = pagina.getByTestId('escenario').filter({ hasText: TITULO_ESCENARIO });
        await escenario.getByRole('button', { name: /Registrar el parte flojo/ }).click();
        await expect(escenario.getByTestId('mensaje-escenario')).toContainText(
            'el sistema recalculó la fecha de la orden',
            { timeout: 5 * 60_000 },
        );
        await contexto.close();
    });

    test('el tablero muestra los KPIs de producción consistentes con los datos', async ({
        page,
    }) => {
        // Arrange
        await page.goto('/dashboard');

        // Act
        const activas = Number(await page.getByTestId('produccion-activas').innerText());
        const enCurso = Number(await page.getByTestId('produccion-en-curso').innerText());

        // Assert
        await expect(page.getByTestId('area-produccion')).toBeVisible();
        expect(activas).toBeGreaterThanOrEqual(1);
        expect(enCurso).toBeGreaterThanOrEqual(1);
        expect(enCurso).toBeLessThanOrEqual(activas);
        await expect(page.getByTestId('proximas-entregas')).toContainText('Banqueta');
    });

    test('el tablero predictivo muestra KPIs, el Gantt con la orden y la alerta', async ({
        page,
    }) => {
        // Arrange
        await page.goto('/dashboard');
        const activasDashboard = Number(await page.getByTestId('produccion-activas').innerText());

        // Act
        await page.goto('/predictivo/tablero');

        // Assert
        await expect(
            page.getByRole('heading', { name: 'Tablero Predictivo' }).last(),
        ).toBeVisible();
        const ordenesKpi = Number(await page.getByTestId('kpi-ordenes').innerText());
        expect(ordenesKpi).toBeGreaterThanOrEqual(1);
        expect(ordenesKpi).toBe(activasDashboard);
        await expect(page.getByTestId('kpi-riesgo')).toHaveText(/^\d+$/);
        await expect(page.getByTestId('kpi-avance')).toHaveText(/^\s*\d+(\.\d+)?%\s*$/);
        await expect(page.getByTestId('kpi-tasa')).toHaveText(/^\s*\d+(\.\d)?%\s*$/);

        const filasDelGantt = page.locator('[data-testid^="fila-orden-"]');
        await expect(filasDelGantt.first()).toBeVisible();
        await expect(page.locator('[data-testid^="barra-orden-"]').first()).toBeVisible();

        await expect(
            page.getByRole('heading', { name: 'Alertas de cuello de botella' }),
        ).toBeVisible();
        await expect(page.getByText('Sin alertas de cuello de botella.')).toHaveCount(0);
    });

    test('la lista de alertas incluye la alerta activa de cuello de botella', async ({ page }) => {
        // Arrange
        await page.goto('/alertas');

        // Act
        const alerta = page.getByRole('listitem').filter({ hasText: 'Cuello de botella' }).first();

        // Assert
        await expect(alerta).toBeVisible();
        await expect(alerta).toContainText('Abierta');
        await expect(alerta).toContainText(/Crítica|Atención/);
    });
});
