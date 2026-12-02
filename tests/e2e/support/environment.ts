import { mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

/**
 * Isolated environment for the end-to-end run. Real environment variables take
 * precedence over `.env` in Laravel, so the PHP server and every artisan call
 * started by the suite read this database and these drivers instead of the
 * developer's local configuration.
 */
export const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..', '..');

export const PORT = Number(process.env.E2E_PORT ?? 8010);

export const BASE_URL = `http://127.0.0.1:${PORT}`;

export const DATABASE = process.env.E2E_DB ?? 'sigpap_e2e';

export const MODEL_DIR = join(tmpdir(), `sigpap-e2e-modelos-${DATABASE}`);

mkdirSync(MODEL_DIR, { recursive: true });

export function laravelEnvironment(): Record<string, string> {
    return {
        APP_ENV: 'testing',
        APP_DEBUG: 'true',
        APP_URL: BASE_URL,
        DB_CONNECTION: 'pgsql',
        DB_DATABASE: DATABASE,
        // Sessions and cache live in the end-to-end database, so parallel runs and the
        // developer's own environment never share them.
        SESSION_DRIVER: 'database',
        CACHE_STORE: 'database',
        QUEUE_CONNECTION: 'sync',
        MAIL_MAILER: 'log',
        BROADCAST_CONNECTION: 'log',
        SIGPAP_DEMO: 'true',
        PREDICTIVO_ML_BINARY: join(ROOT, 'ml-engine', '.venv', 'bin', 'python'),
        PREDICTIVO_MODEL_DIR: MODEL_DIR,
    };
}
