<?php

/**
 * Data preparation for the Playwright suite (tests/e2e).
 *
 * Runs inside the application against the end-to-end database selected by the
 * environment (see tests/e2e/support/entorno.ts). It never runs outside the
 * local/testing environments.
 *
 * Usage:
 *   php tests/e2e/support/preparar.php usuarios        (reads E2E_PASSWORD)
 *   php tests/e2e/support/preparar.php escenario <clave>
 */

use App\Modules\Demo\Services\EscenariosDeDemoService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment(['local', 'testing'])) {
    fwrite(STDERR, "preparar.php only runs in local/testing.\n");
    exit(1);
}

/**
 * One end-to-end user per role. The password is generated per run by the
 * Playwright global setup and never stored in the repository.
 *
 * @var array<string, array{nombre: string, rol: Rol}>
 */
const USUARIOS_E2E = [
    'e2e.administrador@sigpap.test' => ['nombre' => 'E2E Administrador', 'rol' => Rol::Administrador],
    'e2e.gerente@sigpap.test' => ['nombre' => 'E2E Gerente', 'rol' => Rol::Gerente],
    'e2e.supervisor@sigpap.test' => ['nombre' => 'E2E Supervisor', 'rol' => Rol::SupervisorProduccion],
    'e2e.stock@sigpap.test' => ['nombre' => 'E2E Encargado de Stock', 'rol' => Rol::EncargadoStock],
    'e2e.compras@sigpap.test' => ['nombre' => 'E2E Encargado de Compras', 'rol' => Rol::EncargadoCompras],
];

$comando = $argv[1] ?? '';

if ($comando === 'usuarios') {
    $clave = (string) getenv('E2E_PASSWORD');

    if (strlen($clave) < 12) {
        fwrite(STDERR, "E2E_PASSWORD must be set (12+ characters).\n");
        exit(1);
    }

    foreach (USUARIOS_E2E as $email => $datos) {
        $usuario = Usuario::query()->updateOrCreate(
            ['email' => $email],
            ['nombre' => $datos['nombre'], 'clave_acceso' => $clave],
        );
        $usuario->syncRoles([$datos['rol']->value]);
    }

    echo count(USUARIOS_E2E)." usuarios E2E listos\n";
    exit(0);
}

if ($comando === 'escenario') {
    $clave = $argv[2] ?? '';
    $actor = Usuario::query()->where('email', 'e2e.administrador@sigpap.test')->firstOrFail();

    echo app(EscenariosDeDemoService::class)->preparar($actor, $clave, '127.0.0.1')."\n";
    exit(0);
}

fwrite(STDERR, "Unknown command: {$comando}\n");
exit(1);
