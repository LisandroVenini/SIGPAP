<?php

namespace App\Modules\Demo\Services;

/**
 * Runs an action with a queue that throws every dispatched job away, so
 * loading ordinary data never wakes the predictive processes: the day starts
 * quiet and the presenter only shows what was loaded.
 */
class ColaDescartada
{
    /**
     * @template T
     *
     * @param  callable(): T  $accion
     * @return T
     */
    public function ejecutar(callable $accion): mixed
    {
        $anterior = config('queue.default');
        config([
            'queue.connections.descartada' => ['driver' => 'null'],
            'queue.default' => 'descartada',
        ]);

        try {
            return $accion();
        } finally {
            config(['queue.default' => $anterior]);
        }
    }
}
