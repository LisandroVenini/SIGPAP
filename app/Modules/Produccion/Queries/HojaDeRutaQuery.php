<?php

namespace App\Modules\Produccion\Queries;

use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use Illuminate\Support\Collection;

class HojaDeRutaQuery
{
    /**
     * Count the etapas assigned to each product.
     *
     * @param  Collection<int, int>  $articuloIds
     * @return array<int, int>
     */
    public function contarEtapasPorArticulo(Collection $articuloIds): array
    {
        return AsignacionDeEtapa::query()
            ->whereIn('articulo_id', $articuloIds)
            ->selectRaw('articulo_id, count(*) as total')
            ->groupBy('articulo_id')
            ->pluck('total', 'articulo_id')
            ->mapWithKeys(fn (int|string $total, int|string $articuloId): array => [(int) $articuloId => (int) $total])
            ->all();
    }

    /**
     * Return the stage names of each product's route sheet, ordered by route order.
     *
     * @param  array<int, int>  $articuloIds
     * @return array<int, array<int, string>>
     */
    public function etapasPorArticulo(array $articuloIds): array
    {
        if ($articuloIds === []) {
            return [];
        }

        return AsignacionDeEtapa::query()
            ->join('etapas', 'etapas.id', '=', 'asignaciones_de_etapa.etapa_id')
            ->whereIn('asignaciones_de_etapa.articulo_id', $articuloIds)
            ->whereNull('etapas.deleted_at')
            ->orderBy('asignaciones_de_etapa.orden')
            ->select('asignaciones_de_etapa.articulo_id', 'etapas.nombre')
            ->get()
            ->groupBy('articulo_id')
            ->map(fn ($filas): array => $filas->pluck('nombre')->values()->all())
            ->all();
    }

    /**
     * Return the stages of each product's route sheet with their ids, ordered by route order.
     *
     * @param  array<int, int>  $articuloIds
     * @return array<int, array<int, array{id:int, nombre:string}>>
     */
    public function etapasConIdPorArticulo(array $articuloIds): array
    {
        if ($articuloIds === []) {
            return [];
        }

        return AsignacionDeEtapa::query()
            ->join('etapas', 'etapas.id', '=', 'asignaciones_de_etapa.etapa_id')
            ->whereIn('asignaciones_de_etapa.articulo_id', $articuloIds)
            ->whereNull('etapas.deleted_at')
            ->orderBy('asignaciones_de_etapa.orden')
            ->select('asignaciones_de_etapa.articulo_id', 'asignaciones_de_etapa.etapa_id as id', 'etapas.nombre')
            ->get()
            ->groupBy('articulo_id')
            ->map(fn ($filas): array => $filas->map(fn ($fila): array => [
                'id' => (int) $fila->id,
                'nombre' => $fila->nombre,
            ])->values()->all())
            ->all();
    }

    /**
     * Route sheet of one product with the stages still available to assign.
     *
     * @return array{asignadas: array<int, array{etapa_id:int, etapa:string|null, tiempo_por_unidad:float, orden:int}>, disponibles: array<int, array{id:int, nombre:string}>}
     */
    public function detalleDeRuta(int $articuloId): array
    {
        $asignadas = AsignacionDeEtapa::query()
            ->join('etapas', 'etapas.id', '=', 'asignaciones_de_etapa.etapa_id')
            ->where('asignaciones_de_etapa.articulo_id', $articuloId)
            ->whereNull('etapas.deleted_at')
            ->orderBy('asignaciones_de_etapa.orden')
            ->select(
                'asignaciones_de_etapa.etapa_id',
                'etapas.nombre as etapa',
                'asignaciones_de_etapa.tiempo_por_unidad',
                'asignaciones_de_etapa.orden',
            )
            ->get()
            ->map(fn ($fila): array => [
                'etapa_id' => (int) $fila->etapa_id,
                'etapa' => $fila->etapa,
                'tiempo_por_unidad' => (float) $fila->tiempo_por_unidad,
                'orden' => (int) $fila->orden,
            ])
            ->values()
            ->all();

        $disponibles = Etapa::query()
            ->whereNotIn('id', array_column($asignadas, 'etapa_id'))
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Etapa $etapa): array => ['id' => $etapa->id, 'nombre' => $etapa->nombre])
            ->values()
            ->all();

        return ['asignadas' => $asignadas, 'disponibles' => $disponibles];
    }

    /**
     * Return the first stage id of each product's route sheet.
     *
     * @param  array<int, int>  $articuloIds
     * @return array<int, int>
     */
    public function primeraEtapaPorArticulo(array $articuloIds): array
    {
        if ($articuloIds === []) {
            return [];
        }

        return AsignacionDeEtapa::query()
            ->whereIn('articulo_id', $articuloIds)
            ->orderBy('orden')
            ->get()
            ->unique('articulo_id')
            ->mapWithKeys(fn (AsignacionDeEtapa $asignacion): array => [
                (int) $asignacion->articulo_id => (int) $asignacion->etapa_id,
            ])
            ->all();
    }

    /**
     * Return the last stage id of each product's route sheet.
     *
     * @param  array<int, int>  $articuloIds
     * @return array<int, int>
     */
    public function ultimaEtapaPorArticulo(array $articuloIds): array
    {
        if ($articuloIds === []) {
            return [];
        }

        return AsignacionDeEtapa::query()
            ->whereIn('articulo_id', $articuloIds)
            ->orderByDesc('orden')
            ->get()
            ->unique('articulo_id')
            ->mapWithKeys(fn (AsignacionDeEtapa $asignacion): array => [
                (int) $asignacion->articulo_id => (int) $asignacion->etapa_id,
            ])
            ->all();
    }

    /**
     * Return the full route sheet of each product, ordered by route order.
     *
     * @param  array<int, int>  $articuloIds
     * @return array<int, array<int, array{etapa_id:int, etapa:string, tiempo_por_unidad:float}>>
     */
    public function rutaPorArticulo(array $articuloIds): array
    {
        if ($articuloIds === []) {
            return [];
        }

        return AsignacionDeEtapa::query()
            ->join('etapas', 'etapas.id', '=', 'asignaciones_de_etapa.etapa_id')
            ->whereIn('asignaciones_de_etapa.articulo_id', $articuloIds)
            ->whereNull('etapas.deleted_at')
            ->orderBy('asignaciones_de_etapa.orden')
            ->select(
                'asignaciones_de_etapa.articulo_id',
                'asignaciones_de_etapa.etapa_id',
                'etapas.nombre',
                'asignaciones_de_etapa.tiempo_por_unidad',
            )
            ->get()
            ->groupBy('articulo_id')
            ->map(fn ($filas): array => $filas->map(fn ($fila): array => [
                'etapa_id' => (int) $fila->etapa_id,
                'etapa' => $fila->nombre,
                'tiempo_por_unidad' => (float) $fila->tiempo_por_unidad,
            ])->values()->all())
            ->all();
    }

    /**
     * Return the names of the route stages of a product that none of the given machines can carry out.
     *
     * @param  array<int, int>  $maquinariaIds
     * @return array<int, string>
     */
    public function etapasSinMaquinaria(int $articuloId, array $maquinariaIds): array
    {
        return AsignacionDeEtapa::query()
            ->where('articulo_id', $articuloId)
            ->whereDoesntHave('etapa.maquinarias', fn ($query) => $query->whereIn('maquinarias.id', $maquinariaIds))
            ->ordenadas()
            ->with('etapa:id,nombre')
            ->get()
            ->map(fn (AsignacionDeEtapa $asignacion): string => $asignacion->etapa->nombre)
            ->all();
    }
}
