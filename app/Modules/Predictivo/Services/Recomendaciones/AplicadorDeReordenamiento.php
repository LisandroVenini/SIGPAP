<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Validation\ValidationException;

/**
 * Applies a queue move through Producción's public service, which registers
 * and audits every priority it changes.
 */
class AplicadorDeReordenamiento implements AplicadorDeRecomendacion
{
    public function __construct(
        private readonly GestionCronogramaService $cronograma,
        private readonly FirmaDeCola $firma,
    ) {}

    public function tipo(): TipoRecomendacion
    {
        return TipoRecomendacion::ReordenarCola;
    }

    public function firmaVigente(Recomendacion $recomendacion): ?string
    {
        return $this->firma->desde($this->cronograma->proyectar()['filas']);
    }

    public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp): void
    {
        $motivo = (string) ($datos['motivo'] ?? '');

        if (! in_array($motivo, MotivoCambioPrioridad::values(), true)) {
            throw ValidationException::withMessages(['motivo' => 'Elegí el motivo del cambio de prioridad.']);
        }

        $accion = $recomendacion->accion ?? [];
        $detalle = trim((string) ($datos['detalle'] ?? '')) ?: $recomendacion->mensaje;

        // The user already saw which orders this move delays, so a new delivery
        // conflict is accepted instead of asking a second time.
        $this->cronograma->moverEnLaCola(
            $actor,
            (int) $accion['orden_id'],
            (int) $accion['posicion_sugerida'],
            $motivo,
            $detalle,
            true,
            $direccionIp,
        );
    }
}
