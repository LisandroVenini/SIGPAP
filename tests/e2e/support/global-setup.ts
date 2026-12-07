import { randomBytes } from 'node:crypto';
import { existsSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { DATABASE, MODEL_DIR, ROOT } from './environment';
import { artisan, php } from './artisan';
import { CREDENTIALS_FILE, AUTH_DIR } from './users';

/**
 * Rebuilds the end-to-end database before every run so each execution starts
 * from the same data: schema, base catalog, two months of plant history and
 * one user per role with a password generated for this run only.
 */
export default async function globalSetup(): Promise<void> {
    // migrate:fresh drops every table: refuse anything that is not an end-to-end database.
    if (!/_e2e(_\w+)?$/.test(DATABASE)) {
        throw new Error(
            `E2E_DB must name an end-to-end database (…_e2e or …_e2e_<suffix>), got "${DATABASE}".`,
        );
    }

    if (!existsSync(join(ROOT, 'public', 'build', 'manifest.json'))) {
        execFileSync('npm', ['run', 'build'], { cwd: ROOT, stdio: 'inherit' });
    }

    artisan(['config:clear']);

    // E2E_REUSE_DB=1 keeps the current data while iterating on one flow locally.
    // CI and full runs always rebuild the database from scratch.
    if (process.env.E2E_REUSE_DB !== '1') {
        // Models trained in an earlier run must not leak into a freshly rebuilt database.
        rmSync(MODEL_DIR, { recursive: true, force: true });
        mkdirSync(MODEL_DIR, { recursive: true });
        artisan(['migrate:fresh', '--seed', '--force']);
        artisan(['db:seed', '--class=Database\\Seeders\\ReinicioDeDatosSeeder', '--force']);
    }

    const password = randomBytes(18).toString('base64url');
    php(['tests/e2e/support/preparar.php', 'usuarios'], { E2E_PASSWORD: password });

    mkdirSync(AUTH_DIR, { recursive: true });
    writeFileSync(CREDENTIALS_FILE, JSON.stringify({ password }), { mode: 0o600 });
}
