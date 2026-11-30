<?php

namespace App\Modules\Predictivo\Queries;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RecomendacionesQuery
{
    /**
     * Recommendations of the visible types, most urgent and most valuable first.
     *
     * @param  array<int, string>  $tiposVisibles
     * @param  array{tipo?: string|null, urgencia?: string|null, estado?: string|null}  $filtros
     * @return Collection<int, Recomendacion>
     */
    public function listar(array $tiposVisibles, array $filtros = []): Collection
    {
        return Recomendacion::query()
            ->whereIn('tipo', $tiposVisibles)
            ->when(($filtros['tipo'] ?? null) !== null, fn (Builder $consulta) => $consulta->where('tipo', $filtros['tipo']))
            ->when(($filtros['urgencia'] ?? null) !== null, fn (Builder $consulta) => $consulta->where('urgencia', $filtros['urgencia']))
            ->when(($filtros['estado'] ?? null) !== null, fn (Builder $consulta) => $consulta->where('estado', $filtros['estado']))
            ->orderByRaw("CASE urgencia WHEN 'alta' THEN 3 WHEN 'media' THEN 2 ELSE 1 END DESC")
            ->orderByRaw('COALESCE(impacto_dias, 0) DESC')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /**
     * @param  array<int, string>  $tiposVisibles
     * @return array{nuevas: int, aceptadas_semana: int, descartadas_semana: int, dias_evitados: float}
     */
    public function contadores(array $tiposVisibles): array
    {
        $base = fn (): Builder => Recomendacion::query()->whereIn('tipo', $tiposVisibles);
        $desde = now()->startOfWeek();

        return [
            'nuevas' => $base()->nuevas()->count(),
            'aceptadas_semana' => $base()
                ->where('estado', EstadoRecomendacion::Aceptada->value)
                ->where('decidida_en', '>=', $desde)
                ->count(),
            'descartadas_semana' => $base()
                ->where('estado', EstadoRecomendacion::Descartada->value)
                ->where('decidida_en', '>=', $desde)
                ->count(),
            'dias_evitados' => round((float) $base()
                ->where('estado', EstadoRecomendacion::Aceptada->value)
                ->sum('impacto_dias'), 2),
        ];
    }
}
