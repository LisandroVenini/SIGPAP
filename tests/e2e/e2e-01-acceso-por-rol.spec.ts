import { expect, test } from '@playwright/test';
import { iniciarSesion, type RolE2E } from './support/users';

/**
 * E2E-01 — Iniciar sesión por rol y verificar los accesos permitidos (CU-USR-01).
 *
 * Each role signs in through the login form and then opens one screen per
 * protected area. The expected matrix is the role/permission matrix of
 * database/seeders/PermissionSeeder.php.
 */
const AREAS = {
    inventario: '/inventario/articulos',
    produccion: '/produccion/ordenes-de-produccion',
    compras: '/compras/proveedores',
    auditoria: '/auditoria',
    usuarios: '/usuarios',
} as const;

type Area = keyof typeof AREAS;

const PERMITIDAS: Record<RolE2E, Area[]> = {
    administrador: ['inventario', 'produccion', 'compras', 'auditoria', 'usuarios'],
    gerente: ['produccion', 'auditoria'],
    supervisor: ['produccion'],
    stock: ['inventario'],
    compras: ['compras'],
};

for (const [rol, permitidas] of Object.entries(PERMITIDAS) as [RolE2E, Area[]][]) {
    test(`${rol}: inicia sesión y solo entra a sus áreas`, async ({ page }) => {
        // Arrange
        await iniciarSesion(page, rol);
        await expect(page).toHaveURL(/\/dashboard$/);

        for (const [area, ruta] of Object.entries(AREAS) as [Area, string][]) {
            // Act
            const respuesta = await page.goto(ruta);

            // Assert
            const esperado = permitidas.includes(area) ? 200 : 403;
            expect(respuesta?.status(), `${rol} → ${ruta}`).toBe(esperado);
        }
    });
}

test('credenciales inválidas: el login rechaza y no abre sesión', async ({ page }) => {
    // Arrange
    await page.goto('/login');

    // Act
    await page.locator('#email').fill('e2e.supervisor@sigpap.test');
    await page.locator('#password').fill('clave-incorrecta-123');
    await page.locator('form button[type="submit"]').click();

    // Assert
    await expect(page).toHaveURL(/\/login$/);
    const respuesta = await page.goto('/dashboard');
    expect(page.url()).toMatch(/\/login$/);
    expect(respuesta?.ok()).toBe(true);
});
