<?php

namespace App\Modules\Demo\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Demo\Escenarios\EscenarioDeDemo;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Database\Seeders\ReinicioDeDatosSeeder;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates the demonstration scenarios.
 *
 * Only one scenario is prepared at a time: preparing it starts from a clean
 * base, so every run of the presentation begins from the same state.
 */
class EscenariosDeDemoService
{
    private const CLAVE_DE_ESTADO = 'demo.estado';

    /**
     * @param  iterable<EscenarioDeDemo>  $escenarios
     */
    public function __construct(
        private readonly ReinicioDeDatosSeeder $datos,
        private readonly AuditoriaService $auditoria,
        private readonly UsuariosService $usuarios,
        #[Tag('demo.escenarios')] private readonly iterable $escenarios = [],
    ) {}

    /** The panel only exists when it was enabled in a local environment. */
    public function habilitado(): bool
    {
        return (bool) config('sigpap.demo.habilitada') && app()->environment(['local', 'testing']);
    }

    public function disponiblePara(Usuario $actor): bool
    {
        return $this->habilitado() && $this->usuarios->autorizar($actor, 'demo.gestionar');
    }

    /**
     * @return array<int, string>
     */
    public function claves(): array
    {
        return array_map(fn (EscenarioDeDemo $escenario): string => $escenario->clave(), [...$this->escenarios]);
    }

    /**
     * @return array{escenarios: array<int, array<string, mixed>>}
     */
    public function panel(Usuario $actor): array
    {
        $estado = $this->estado();

        return [
            'escenarios' => array_map(function (EscenarioDeDemo $escenario) use ($estado): array {
                $ejecutadas = ($estado['clave'] ?? null) === $escenario->clave() ? ($estado['ejecutadas'] ?? []) : [];
                $preparado = ($estado['clave'] ?? null) === $escenario->clave();

                return [
                    'clave' => $escenario->clave(),
                    'titulo' => $escenario->titulo(),
                    'descripcion' => $escenario->descripcion(),
                    'guion' => $escenario->guion(),
                    'enlaces' => $escenario->enlaces(),
                    'acciones' => array_map(fn (array $accion): array => [
                        ...$accion,
                        'ejecutada' => in_array($accion['clave'], $ejecutadas, true),
                    ], $escenario->acciones()),
                    'mensaje' => $preparado ? ($estado['mensaje'] ?? null) : null,
                    'estado' => match (true) {
                        ! $preparado => 'sin_preparar',
                        $ejecutadas === [] => 'preparado',
                        default => 'disparado',
                    },
                ];
            }, [...$this->escenarios]),
        ];
    }

    public function reiniciar(Usuario $actor, ?string $direccionIp = null): void
    {
        $this->reiniciarDatos();
        Cache::forget(self::CLAVE_DE_ESTADO);

        $this->auditoria->registrarEvento($actor->id, 'demo_reiniciar', null, null, $direccionIp);
    }

    public function preparar(Usuario $actor, string $clave, ?string $direccionIp = null): string
    {
        $escenario = $this->escenario($clave);

        $this->reiniciarDatos();
        $escenario->preparar($actor);
        Cache::put(self::CLAVE_DE_ESTADO, ['clave' => $clave, 'ejecutadas' => []], now()->addDay());

        $this->auditoria->registrarEvento($actor->id, 'demo_preparar', null, ['escenario' => $clave], $direccionIp);

        return "Escenario «{$escenario->titulo()}» preparado.";
    }

    public function ejecutar(Usuario $actor, string $clave, string $accion, ?string $direccionIp = null): string
    {
        $escenario = $this->escenario($clave);
        $estado = $this->estado();

        if (($estado['clave'] ?? null) !== $clave) {
            throw ValidationException::withMessages([
                'escenario' => 'Preparalo primero para poder ejecutar sus acciones.',
            ]);
        }

        if (! in_array($accion, array_column($escenario->acciones(), 'clave'), true)) {
            throw ValidationException::withMessages(['accion' => 'La acción no existe en este escenario.']);
        }

        $mensaje = $escenario->ejecutar($actor, $accion);

        Cache::put(
            self::CLAVE_DE_ESTADO,
            [
                'clave' => $clave,
                'ejecutadas' => array_values(array_unique([...($estado['ejecutadas'] ?? []), $accion])),
                'mensaje' => $mensaje,
            ],
            now()->addDay(),
        );

        $this->auditoria->registrarEvento(
            $actor->id,
            'demo_ejecutar',
            null,
            ['escenario' => $clave, 'accion' => $accion],
            $direccionIp,
        );

        return $mensaje;
    }

    private function reiniciarDatos(): void
    {
        $this->datos->setContainer(app());
        $this->datos->__invoke();
    }

    /**
     * @return array{clave?: string, ejecutadas?: array<int, string>, mensaje?: string}
     */
    private function estado(): array
    {
        return (array) Cache::get(self::CLAVE_DE_ESTADO, []);
    }

    private function escenario(string $clave): EscenarioDeDemo
    {
        foreach ($this->escenarios as $escenario) {
            if ($escenario->clave() === $clave) {
                return $escenario;
            }
        }

        throw ValidationException::withMessages(['escenario' => 'El escenario no existe.']);
    }
}
