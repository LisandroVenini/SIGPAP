import { test as setup } from '@playwright/test';
import { USUARIOS, sessionStateFile, iniciarSesion, type RolE2E } from './support/users';

/**
 * Signs in once per role and stores the session, so each flow starts already
 * authenticated with the role it exercises.
 */
for (const rol of Object.keys(USUARIOS) as RolE2E[]) {
    setup(`sesión de ${rol}`, async ({ page }) => {
        await iniciarSesion(page, rol);
        await page.context().storageState({ path: sessionStateFile(rol) });
    });
}
