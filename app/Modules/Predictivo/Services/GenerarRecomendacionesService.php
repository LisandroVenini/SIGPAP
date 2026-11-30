<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Predictivo\Services\Recomendaciones\GeneradorDeRecomendaciones;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs every recommendation rule and keeps the table in sync.
 */
class GenerarRecomendacionesService
{
    private const CLAVE_ULTIMA_CORRIDA = 'recomendaciones.ultima_generacion';

    /**
     * @param  iterable<GeneradorDeRecomendaciones>  $generadores
     */
    public function __construct(
        private readonly GestionRecomendacionesService $gestion,
        private readonly ParametroGlobalService $parametros,
        #[Tag('recomendaciones.generadores')] private readonly iterable $generadores = [],
    ) {}

    /**
     * @return array{creadas: int, actualizadas: int, vencidas: int}
     */
    public function generar(): array
    {
        $total = ['creadas' => 0, 'actualizadas' => 0, 'vencidas' => 0];

        foreach ($this->generadores as $generador) {
            try {
                $items = $generador->generar();
            } catch (Throwable $excepcion) {
                // A rule that cannot be calculated (for example the engine is
                // down) must not expire what it already published, nor stop the others.
                report($excepcion);

                continue;
            }

            $resultado = $this->gestion->sincronizar($generador->tipo(), $items);

            foreach ($resultado as $clave => $cantidad) {
                $total[$clave] += $cantidad;
            }
        }

        $total['vencidas'] += $this->gestion->vencerCaducadas();

        Cache::forever(self::CLAVE_ULTIMA_CORRIDA, now()->getTimestamp());

        return $total;
    }

    /**
     * Recalculates only when the last run is older than the recalculation
     * interval, so opening the center does not run every rule each time.
     */
    public function generarSiCorresponde(): bool
    {
        $ultima = Cache::get(self::CLAVE_ULTIMA_CORRIDA);

        if (is_int($ultima) && now()->getTimestamp() - $ultima < $this->intervaloMinutos() * 60) {
            return false;
        }

        $this->generar();

        return true;
    }

    private function intervaloMinutos(): int
    {
        $valor = $this->parametros->parametro('predictivo_intervalo_recalculo_min');

        return max(1, $valor !== null ? (int) $valor : 30);
    }
}
