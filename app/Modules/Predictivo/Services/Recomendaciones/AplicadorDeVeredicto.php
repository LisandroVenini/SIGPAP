<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\Usuario;

/**
 * Accepting an urgent order changes no data by itself: the decision is kept
 * on record and the order is then created from the production screen with
 * the quantity and date already filled in. What it guards is that the queue
 * the verdict was calculated on has not changed.
 */
class AplicadorDeVeredicto implements AplicadorDeRecomendacion
{
    public function __construct(
        private readonly GestionCronogramaService $cronograma,
        private readonly FirmaDeCola $firma,
    ) {}

    public function tipo(): TipoRecomendacion
    {
        return TipoRecomendacion::VeredictoPedido;
    }

    public function firmaVigente(Recomendacion $recomendacion): ?string
    {
        return $this->firma->desde($this->cronograma->proyectar()['filas']);
    }

    public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp): void
    {
        // Nothing to write: the accepted state and its audit entry are the decision.
    }
}
