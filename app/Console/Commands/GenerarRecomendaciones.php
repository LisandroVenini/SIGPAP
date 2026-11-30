<?php

namespace App\Console\Commands;

use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use Illuminate\Console\Command;

class GenerarRecomendaciones extends Command
{
    /**
     * @var string
     */
    protected $signature = 'recomendaciones:generar';

    /**
     * @var string
     */
    protected $description = 'Recalcula las recomendaciones del módulo predictivo.';

    public function handle(GenerarRecomendacionesService $recomendaciones): int
    {
        $resultado = $recomendaciones->generar();

        $this->info("Recomendaciones: {$resultado['creadas']} nuevas, {$resultado['actualizadas']} actualizadas, {$resultado['vencidas']} vencidas.");

        return self::SUCCESS;
    }
}
