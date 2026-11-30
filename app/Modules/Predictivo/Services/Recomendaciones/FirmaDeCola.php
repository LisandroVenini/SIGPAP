<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

/**
 * Fingerprint of the production queue as the projection sees it.
 *
 * A recommendation stores it when it is calculated; if the queue changed
 * since then (priorities, states, dates or projected ends), the fingerprint
 * differs and the recommendation must not be applied.
 */
class FirmaDeCola
{
    /**
     * @param  array<int, array<string, mixed>>  $filas  rows of the projection
     */
    public function desde(array $filas): string
    {
        $huella = array_map(function (array $fila): array {
            $fin = collect($fila['etapas'] ?? [])->pluck('fin_en')->filter()->max();

            return [
                (int) $fila['orden_id'],
                (int) $fila['prioridad'],
                (string) $fila['estado'],
                $fila['fecha_entrega'],
                $fin,
            ];
        }, array_values($filas));

        return hash('sha256', (string) json_encode($huella));
    }
}
