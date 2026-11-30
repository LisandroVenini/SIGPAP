<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Services\RecomendarReordenamientosService;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Services\ParametroGlobalService;

/**
 * R1: turns the queue moves that recover delay into recommendations.
 *
 * A move that delays another order by more days than the tolerance is not
 * offered: it would only move the problem.
 */
class GeneradorDeReordenamientos implements GeneradorDeRecomendaciones
{
    public function __construct(
        private readonly RecomendarReordenamientosService $reordenamientos,
        private readonly GestionCronogramaService $cronograma,
        private readonly FirmaDeCola $firma,
        private readonly ParametroGlobalService $parametros,
    ) {}

    public function tipo(): TipoRecomendacion
    {
        return TipoRecomendacion::ReordenarCola;
    }

    public function generar(): array
    {
        $recomendaciones = $this->reordenamientos->recomendar();

        if ($recomendaciones === []) {
            return [];
        }

        $firma = $this->firma->desde($this->cronograma->proyectar()['filas']);
        $tolerancia = $this->tolerancia();

        return collect($recomendaciones)
            ->filter(fn (array $recomendacion): bool => collect($recomendacion['perjudicadas'])
                ->every(fn (array $otra): bool => $otra['dias_extra'] <= $tolerancia))
            ->map(fn (array $recomendacion): array => [
                'clave' => 'r1:orden:'.$recomendacion['orden_id'],
                'urgencia' => $this->urgencia($recomendacion['dias_netos_recuperados']),
                'titulo' => "Adelantar la orden #{$recomendacion['orden_id']} a la posición {$recomendacion['posicion_sugerida']}",
                'mensaje' => $recomendacion['mensaje'],
                'impacto_dias' => $recomendacion['dias_netos_recuperados'],
                'accion' => [
                    'orden_id' => $recomendacion['orden_id'],
                    'posicion_actual' => $recomendacion['posicion_actual'],
                    'posicion_sugerida' => $recomendacion['posicion_sugerida'],
                ],
                'evidencia' => [
                    'producto' => $recomendacion['producto'],
                    'fecha_entrega' => $recomendacion['fecha_entrega'],
                    'inicio_sugerido' => $recomendacion['inicio_sugerido'],
                    'posicion_actual' => $recomendacion['posicion_actual'],
                    'posicion_sugerida' => $recomendacion['posicion_sugerida'],
                    'dias_retraso_antes' => $recomendacion['dias_retraso_antes'],
                    'dias_retraso_despues' => $recomendacion['dias_retraso_despues'],
                    'dias_netos_recuperados' => $recomendacion['dias_netos_recuperados'],
                    'ordenes_perjudicadas' => $recomendacion['perjudicadas'],
                    'tolerancia_dias' => $tolerancia,
                ],
                'firma' => $firma,
                'orden_de_produccion_id' => $recomendacion['orden_id'],
            ])
            ->values()
            ->all();
    }

    private function urgencia(int $diasRecuperados): string
    {
        return match (true) {
            $diasRecuperados >= 3 => 'alta',
            $diasRecuperados === 2 => 'media',
            default => 'baja',
        };
    }

    private function tolerancia(): int
    {
        $valor = $this->parametros->parametro('predictivo_tolerancia_reordenamiento_dias');

        return max(0, $valor !== null ? (int) $valor : 1);
    }
}
