import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import type { Page } from '@playwright/test';
import { DATABASE } from './environment';

export const AUTH_DIR = join(dirname(fileURLToPath(import.meta.url)), '..', '.auth', DATABASE);

export const CREDENTIALS_FILE = join(AUTH_DIR, 'credenciales.json');

/** One end-to-end user per role, created by tests/e2e/support/preparar.php. */
export const USUARIOS = {
    administrador: 'e2e.administrador@sigpap.test',
    gerente: 'e2e.gerente@sigpap.test',
    supervisor: 'e2e.supervisor@sigpap.test',
    stock: 'e2e.stock@sigpap.test',
    compras: 'e2e.compras@sigpap.test',
} as const;

export type RolE2E = keyof typeof USUARIOS;

export function sessionStateFile(rol: RolE2E): string {
    return join(AUTH_DIR, `${rol}.json`);
}

function password(): string {
    return (JSON.parse(readFileSync(CREDENTIALS_FILE, 'utf8')) as { password: string }).password;
}

/** Signs in through the real login form and waits for the dashboard. */
export async function iniciarSesion(page: Page, rol: RolE2E): Promise<void> {
    await page.goto('/login');
    await page.locator('#email').fill(USUARIOS[rol]);
    await page.locator('#password').fill(password());
    await page.locator('form button[type="submit"]').click();
    await page.waitForURL('**/dashboard');
}
