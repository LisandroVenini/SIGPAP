import { randomBytes } from 'node:crypto';
import { existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { ROOT } from './environment';
import { artisan, php } from './artisan';
import { CREDENTIALS_FILE, AUTH_DIR } from './users';

/**
 * Rebuilds the end-to-end database before every run so each execution starts
 * from the same data: schema, base catalog, two months of plant history and
 * one user per role with a password generated for this run only.
 */
export default async function globalSetup(): Promise<void> {
    if (!existsSync(join(ROOT, 'public', 'build', 'manifest.json'))) {
        execFileSync('npm', ['run', 'build'], { cwd: ROOT, stdio: 'inherit' });
    }

    artisan(['config:clear']);

    // E2E_REUSE_DB=1 keeps the current data while iterating on one flow locally.
    // CI and full runs always rebuild the database from scratch.
    if (process.env.E2E_REUSE_DB !== '1') {
        artisan(['migrate:fresh', '--seed', '--force']);
        artisan(['db:seed', '--class=Database\\Seeders\\ReinicioDeDatosSeeder', '--force']);
    }

    const password = randomBytes(18).toString('base64url');
    php(['tests/e2e/support/preparar.php', 'usuarios'], { E2E_PASSWORD: password });

    mkdirSync(AUTH_DIR, { recursive: true });
    writeFileSync(CREDENTIALS_FILE, JSON.stringify({ password }), { mode: 0o600 });
}
