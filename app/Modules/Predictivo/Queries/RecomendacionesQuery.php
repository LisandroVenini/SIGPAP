<?php

namespace App\Modules\Predictivo\Queries;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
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
            ->when(($filtros['tipo'] ?? null) !== null, fn (Builder $consulta) => $consulta->delTipo(TipoRecomendacion::from($filtros['tipo'])))
            ->when(($filtros['urgencia'] ?? null) !== null, fn (Builder $consulta) => $consulta->conUrgencia(UrgenciaRecomendacion::from($filtros['urgencia'])))
            ->when(($filtros['estado'] ?? null) !== null, fn (Builder $consulta) => $consulta->enEstado(EstadoRecomendacion::from($filtros['estado'])))
            ->orderByRaw($this->ordenPorUrgencia())
            ->orderByRaw('COALESCE(impacto_dias, 0) DESC')
            ->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /**
     * @param  array<int, string>  $tiposVisibles
     */
    public function contarNuevas(array $tiposVisibles): int
    {
        return Recomendacion::query()->whereIn('tipo', $tiposVisibles)->nuevas()->count();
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
            'nuevas' => $this->contarNuevas($tiposVisibles),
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

    /**
     * SQL ordering built from the enum weights, so it cannot drift from them.
     */
    private function ordenPorUrgencia(): string
    {
        $casos = array_map(
            fn (UrgenciaRecomendacion $urgencia): string => "WHEN '{$urgencia->value}' THEN {$urgencia->peso()}",
            UrgenciaRecomendacion::cases(),
        );

        return 'CASE urgencia '.implode(' ', $casos).' ELSE 0 END DESC';
    }
}
