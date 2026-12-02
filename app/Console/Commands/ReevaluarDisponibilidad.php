<?php

namespace App\Console\Commands;

use App\Modules\Compras\Services\GestionDisponibilidadService;
use Illuminate\Console\Command;

class ReevaluarDisponibilidad extends Command
{
    /**
     * @var string
     */
    protected $signature = 'disponibilidad:reevaluar';

    /**
     * @var string
     */
    protected $description = 'Reintenta la evaluación de las respuestas de disponibilidad que el motor predictivo no pudo evaluar.';

    public function handle(GestionDisponibilidadService $disponibilidad): int
    {
        $resueltas = $disponibilidad->reevaluarPendientes();

        $this->info("Respuestas de disponibilidad evaluadas: {$resueltas}.");

        return self::SUCCESS;
    }
}
