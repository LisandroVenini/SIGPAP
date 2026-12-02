<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use Carbon\CarbonImmutable;

/**
 * Pure urgency and tolerance rules of the recommendation generators.
 *
 * It reads no clock, configuration or persistence: every input comes as an
 * argument so the rules can be tested in isolation.
 */
final class ReglasDeUrgencia
{
    public function urgenciaDeReordenamiento(int $diasRecuperados): UrgenciaRecomendacion
    {
        return match (true) {
            $diasRecuperados >= 3 => UrgenciaRecomendacion::Alta,
            $diasRecuperados === 2 => UrgenciaRecomendacion::Media,
            default => UrgenciaRecomendacion::Baja,
        };
    }

    public function urgenciaDePedido(?CarbonImmutable $fechaPedido, CarbonImmutable $hoy, int $margenDias, int $diasAviso): UrgenciaRecomendacion
    {
        // Without history there is no date: the static minimum is already crossed.
        if ($fechaPedido === null || $fechaPedido->subDays($margenDias)->lessThanOrEqualTo($hoy)) {
            return UrgenciaRecomendacion::Alta;
        }

        return $fechaPedido->lessThanOrEqualTo($hoy->addDays($diasAviso))
            ? UrgenciaRecomendacion::Media
            : UrgenciaRecomendacion::Baja;
    }

    /**
     * Drops the recommendations that delay another order by more days than
     * the tolerance. Keys of the kept items are preserved.
     *
     * @param  array<int, array{perjudicadas: array<int, array{dias_extra: int|float}>}&array<string, mixed>>  $recomendaciones
     * @return array<int, array<string, mixed>>
     */
    public function filtrarPorTolerancia(array $recomendaciones, int $tolerancia): array
    {
        return array_filter(
            $recomendaciones,
            fn (array $recomendacion): bool => collect($recomendacion['perjudicadas'])
                ->every(fn (array $otra): bool => $otra['dias_extra'] <= $tolerancia),
        );
    }
}
