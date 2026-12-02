import { execFileSync } from 'node:child_process';
import { ROOT, laravelEnvironment } from './environment';

/**
 * Runs a PHP command against the end-to-end database and returns its output.
 * A non-zero exit code throws, so a failed preparation stops the suite.
 */
export function php(args: string[], extraEnv: Record<string, string> = {}): string {
    return execFileSync('php', args, {
        cwd: ROOT,
        env: { ...process.env, ...laravelEnvironment(), ...extraEnv },
        encoding: 'utf8',
        stdio: ['ignore', 'pipe', 'pipe'],
        timeout: 300_000,
    });
}

export function artisan(args: string[], extraEnv: Record<string, string> = {}): string {
    return php(['artisan', ...args], extraEnv);
}

/**
 * Prepares one of the demonstration scenarios (`app/Modules/Demo/Escenarios`)
 * through the same service the Demo panel uses.
 */
export function prepararEscenario(scenarioKey: string): string {
    return php(['tests/e2e/support/preparar.php', 'escenario', scenarioKey]);
}
