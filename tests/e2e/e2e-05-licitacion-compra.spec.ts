import { expect, test } from '@playwright/test';
import { artisan } from './support/artisan';
import { BASE_URL } from './support/environment';
import { sessionStateFile } from './support/users';

/**
 * E2E-05 — Licitación completa: solicitud de cotización → cotizaciones →
 * adjudicación → orden de compra (CU-COM).
 *
 * The base catalog has no suppliers, so the spec creates two active ones with
 * an e-mail (the only data prepared outside the UI). The supplier links are
 * single-use tokens stored in the pivot table of the request, so the spec reads
 * them from the end-to-end database instead of from the log mailer.
 */
test.use({ storageState: sessionStateFile('compras') });

const INSUMO = 'Tablero de guatambú 18 mm';
const CANTIDAD = 100;
const OFERTAS = [
    {
        proveedor: 'Proveedor E2E Norte S.A.',
        cuit: '30-71000001-1',
        email: 'ventas@norte-e2e.test',
        precio: 18500,
    },
    {
        proveedor: 'Proveedor E2E Sur S.R.L.',
        cuit: '30-71000002-2',
        email: 'ventas@sur-e2e.test',
        precio: 16800,
    },
];
const GANADORA = OFERTAS[1];

function diasDesdeHoy(dias: number): string {
    const fecha = new Date();
    fecha.setDate(fecha.getDate() + dias);
    const dd = String(fecha.getDate()).padStart(2, '0');
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');

    return `${dd}/${mm}/${fecha.getFullYear()}`;
}

function formatoMoneda(valor: number): string {
    return valor.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/** Returns the id of the newest request and the portal token of each invited supplier. */
function invitacionesDeLaUltimaSolicitud(): {
    solicitudId: number;
    tokens: Record<string, string>;
} {
    const salida = artisan([
        'tinker',
        '--execute',
        [
            '$id = DB::table("solicitudes_de_cotizacion")->max("id");',
            '$filas = DB::table("solicitud_de_cotizacion_proveedor as sp")',
            '->join("proveedores as p", "p.id", "=", "sp.proveedor_id")',
            '->where("sp.solicitud_de_cotizacion_id", $id)',
            '->pluck("sp.token", "p.razon_social");',
            'echo "E2E_JSON=" . json_encode(["solicitudId" => $id, "tokens" => $filas]);',
        ].join(' '),
    ]);
    const linea = salida.split('\n').find((texto) => texto.includes('E2E_JSON='));

    return JSON.parse((linea ?? '').split('E2E_JSON=')[1]);
}

test.beforeAll(() => {
    for (const oferta of OFERTAS) {
        artisan([
            'tinker',
            '--execute',
            `App\\Modules\\Compras\\Models\\Proveedor::firstOrCreate(["cuit" => "${oferta.cuit}"], ["razon_social" => "${oferta.proveedor}", "email" => "${oferta.email}", "telefono" => "+54 376 4000000", "estado" => "Activo"]);`,
        ]);
    }
});

test('licitación completa: solicitud, cotizaciones de dos proveedores, adjudicación y orden de compra', async ({
    page,
    browser,
}) => {
    // Arrange
    await page.goto('/compras/solicitudes-de-cotizacion');

    // Act: the buyer creates the request for two suppliers.
    await page.getByRole('button', { name: 'Nueva solicitud' }).click();
    const formulario = page.getByTestId('solicitud-form');
    await formulario.getByLabel('Fecha de vencimiento').fill(diasDesdeHoy(10));
    await page.getByRole('heading', { name: 'Nueva solicitud' }).click();
    await formulario.getByRole('combobox').selectOption({ label: INSUMO });
    await formulario.getByLabel('Cantidad solicitada').fill(String(CANTIDAD));
    for (const oferta of OFERTAS) {
        await formulario.getByLabel(oferta.proveedor).check();
    }
    await formulario.getByRole('button', { name: 'Guardar' }).click();
    await expect(page.getByText('Solicitud de cotización creada.')).toBeVisible();

    // Assert: the request is open and waiting for the two answers.
    const { solicitudId, tokens } = invitacionesDeLaUltimaSolicitud();
    const respuestas = page.getByTestId(`respuestas-${solicitudId}`);
    await expect(respuestas).toHaveText('0 / 2');
    for (const oferta of OFERTAS) {
        expect(tokens[oferta.proveedor], `token de ${oferta.proveedor}`).toBeTruthy();
    }

    // Act: each supplier answers through the public portal, without a session.
    for (const oferta of OFERTAS) {
        const contexto = await browser.newContext({
            baseURL: BASE_URL,
            locale: 'es-AR',
            storageState: { cookies: [], origins: [] },
        });
        const portal = await contexto.newPage();
        await portal.goto(`/portal/cotizaciones/${tokens[oferta.proveedor]}`);
        await expect(portal.getByText(oferta.proveedor)).toBeVisible();
        await portal.getByTestId('precio-0').fill(String(oferta.precio));
        await portal.getByTestId('cantidad-0').fill(String(CANTIDAD));
        await portal.getByTestId('fecha-0').fill(diasDesdeHoy(5));
        await portal.keyboard.press('Escape');
        await portal.getByRole('button', { name: 'Enviar cotización' }).click();
        await expect(portal.getByText('Cotización enviada correctamente.')).toBeVisible();
        await contexto.close();
    }

    // Assert: the buyer sees both answers and both quotes in the request detail.
    await page.goto('/compras/solicitudes-de-cotizacion');
    await expect(page.getByTestId(`respuestas-${solicitudId}`)).toHaveText('2 / 2');
    await page.getByTestId(`detalle-${solicitudId}`).click();
    const detalle = page.getByTestId('detalle-drawer');
    for (const oferta of OFERTAS) {
        await expect(detalle.getByText(oferta.proveedor).first()).toBeVisible();
        await expect(detalle.getByText(`$ ${formatoMoneda(oferta.precio)}`).first()).toBeVisible();
    }

    // Act: award the cheaper quote and issue the purchase order.
    const cotizacionGanadora = detalle
        .locator('[data-testid^="cotizacion-"]')
        .filter({ hasText: GANADORA.proveedor });
    await cotizacionGanadora.getByRole('button', { name: 'Adjudicar y emitir OC' }).click();
    // Wait for the award and purchase-order POST to answer before leaving the page:
    // Inertia submits over XHR, so there is no navigation to wait for.
    const adjudicacion = page.waitForResponse(
        (respuesta) => respuesta.request().method() === 'POST',
    );
    await page.getByRole('alertdialog').getByRole('button', { name: 'Adjudicar' }).click();
    expect((await adjudicacion).status()).toBeLessThan(400);
    await expect(page.getByRole('alertdialog')).toBeHidden();

    // Assert: the purchase order exists with the winning supplier and amounts.
    await page.goto('/compras/ordenes-de-compra');
    const fila = page.getByRole('row').filter({ hasText: GANADORA.proveedor });
    await expect(fila).toHaveCount(1);
    await expect(fila).toContainText('Emitida');
    await expect(fila).toContainText(`$ ${formatoMoneda(GANADORA.precio * CANTIDAD)}`);
    await expect(
        page
            .getByRole('row')
            .filter({ hasText: OFERTAS[0].proveedor })
            .filter({ hasText: 'Emitida' }),
    ).toHaveCount(0);

    // Assert: the request itself is now awarded.
    await page.goto('/compras/solicitudes-de-cotizacion');
    await expect(
        page.getByRole('row').filter({ has: page.getByTestId(`respuestas-${solicitudId}`) }),
    ).toContainText('Adjudicada');
});
