<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Usuarios\Models\Usuario;

/**
 * Applies one kind of recommendation.
 *
 * Each implementation talks to the public Service of the module that owns the
 * data, never to its models, and throws a ValidationException when the
 * recommendation can no longer be applied.
 */
interface AplicadorDeRecomendacion
{
    public function tipo(): TipoRecomendacion;

    /**
     * Signature of the state the recommendation would be applied to now, or
     * null when the source no longer produces it. A different value from the
     * stored one means the data changed since it was calculated.
     */
    public function firmaVigente(Recomendacion $recomendacion): ?string;

    /**
     * @param  array<string, mixed>  $datos  what the user chose in the confirmation step
     */
    public function aplicar(Usuario $actor, Recomendacion $recomendacion, array $datos, ?string $direccionIp): void;
}
