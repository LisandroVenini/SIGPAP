<?php

namespace App\Modules\Demo\Services;

/**
 * Runs an action with the queue in `sync` mode, so the jobs it dispatches
 * finish before it returns and the presenter sees their effect immediately,
 * whether or not a worker is running.
 */
class ColaSincronica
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
        config(['queue.default' => 'sync']);

        try {
            return $accion();
        } finally {
            config(['queue.default' => $anterior]);
        }
    }
}
