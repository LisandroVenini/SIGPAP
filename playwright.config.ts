import { join } from 'node:path';
import { defineConfig, devices } from '@playwright/test';
import {
    BASE_URL,
    DATABASE,
    PORT,
    ROOT,
    laravelEnvironment,
} from './tests/e2e/support/environment';

/**
 * End-to-end suite (plan de pruebas §5.4). One worker: every flow prepares the
 * shared end-to-end database for its own scenario, so flows must not overlap.
 */
export default defineConfig({
    testDir: './tests/e2e',
    globalSetup: './tests/e2e/support/global-setup.ts',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: 0,
    timeout: 60_000,
    // Separate outputs per database so parallel local runs never overwrite each other.
    outputDir: `./coverage/e2e/${DATABASE}/resultados`,
    reporter: [
        ['list'],
        ['html', { outputFolder: `./coverage/e2e/${DATABASE}/html`, open: 'never' }],
        ['junit', { outputFile: `./coverage/junit/e2e-${DATABASE}.xml` }],
    ],
    use: {
        baseURL: BASE_URL,
        trace: 'on',
        video: 'on',
        screenshot: 'only-on-failure',
        locale: 'es-AR',
        timezoneId: 'America/Argentina/Buenos_Aires',
    },
    projects: [
        { name: 'setup', testMatch: /auth\.setup\.ts/ },
        {
            name: 'chromium',
            testMatch: /.*\.spec\.ts/,
            dependencies: ['setup'],
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        // Laravel's router script serves from the current directory, so the
        // built-in server runs inside public/.
        command: `php -S 127.0.0.1:${PORT} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        cwd: join(ROOT, 'public'),
        // A static file: the readiness probe must not touch the database, which the
        // global setup only rebuilds after the server is up (CI starts with an empty one).
        url: `${BASE_URL}/robots.txt`,
        env: laravelEnvironment(),
        reuseExistingServer: false,
        timeout: 60_000,
    },
});
