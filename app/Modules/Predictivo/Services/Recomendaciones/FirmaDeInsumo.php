<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

/**
 * Fingerprint of the stock an order-by recommendation was calculated on.
 *
 * If the available stock of the input changed (a delivery arrived, a
 * movement was registered), the recommendation is stale and must not be
 * applied. Dates are left out on purpose: they move every day.
 */
class FirmaDeInsumo
{
    /**
     * @param  array<string, mixed>  $fila  one row of the criticality list
     */
    public function desde(array $fila): string
    {
        return hash('sha256', (string) json_encode([
            (int) $fila['articulo_id'],
            round((float) $fila['disponible'], 2),
        ]));
    }
}
