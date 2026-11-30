<?php

namespace App\Modules\Produccion\Queries;

use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use Illuminate\Support\Facades\DB;

class CalidadQuery
{
    public function __construct(
        private readonly PartesDiariosQuery $partesDiarios,
    ) {}

    /**
     * Accumulated rejected units for one order, across all its quality controls.
     */
    public function rechazadasAcumuladas(int $ordenId): float
    {
        return (float) ControlDeCalidad::query()
            ->where('orden_de_produccion_id', $ordenId)
            ->sum('cantidad_rechazada');
    }

    /**
     * Accumulated rejected units of one order in one stage.
     */
    public function rechazadasDeEtapa(int $ordenId, int $etapaId): float
    {
        return (float) ControlDeCalidad::query()
            ->leftJoin('partes_diarios', 'partes_diarios.id', '=', 'controles_de_calidad.parte_diario_id')
            ->where('controles_de_calidad.orden_de_produccion_id', $ordenId)
            ->whereRaw('coalesce(controles_de_calidad.etapa_id, partes_diarios.etapa_id) = ?', [$etapaId])
            ->sum('controles_de_calidad.cantidad_rechazada');
    }

    /**
     * Return the approved quantity that can be used to close each order.
     *
     * The calculation follows these rules, in order:
     * 1. If an order-level control exists (no part and no stage), its approved
     *    quantity is used.
     * 2. Otherwise, if there are parte-level or stage-level controls for the
     *    last route stage,
     *    approved = conformado_total_de_la_ultima_etapa - sum(rechazadas).
     * 3. If neither exists, the result is null.
     *
     * @param  array<int, int>  $ordenIds
     * @param  array<int, int>  $ultimaEtapaPorArticulo
     * @return array<int, array{aprobado: float|null, tiene_control: bool}>
     */
    public function aprobadoParaCierre(array $ordenIds, array $ultimaEtapaPorArticulo): array
    {
        $resultado = [];

        foreach ($ordenIds as $ordenId) {
            $resultado[(int) $ordenId] = [
                'aprobado' => null,
                'tiene_control' => false,
            ];
        }

        if ($ordenIds === []) {
            return $resultado;
        }

        $controlesDeOrden = $this->controlesDeOrdenMasRecientes($ordenIds);
        $conformadoPorOrden = $this->partesDiarios->conformadoPorOrdenes($ordenIds);
        $rechazadasPorOrden = $this->rechazadasPorEtapaDeOrdenes($ordenIds, $ultimaEtapaPorArticulo);

        $articulosPorOrden = OrdenDeProduccion::query()
            ->whereIn('id', $ordenIds)
            ->pluck('articulo_id', 'id')
            ->mapWithKeys(fn (int|string $articuloId, int|string $ordenId): array => [
                (int) $ordenId => (int) $articuloId,
            ])
            ->all();

        foreach ($ordenIds as $ordenId) {
            $ordenId = (int) $ordenId;

            if (array_key_exists($ordenId, $controlesDeOrden)) {
                $resultado[$ordenId] = [
                    'aprobado' => $controlesDeOrden[$ordenId],
                    'tiene_control' => true,
                ];

                continue;
            }

            $articuloId = $articulosPorOrden[$ordenId] ?? null;
            $ultimaEtapaId = $articuloId !== null ? ($ultimaEtapaPorArticulo[$articuloId] ?? null) : null;

            if ($ultimaEtapaId === null) {
                continue;
            }

            if (! array_key_exists($ordenId, $rechazadasPorOrden) || $rechazadasPorOrden[$ordenId] === null) {
                continue;
            }

            $conformado = $conformadoPorOrden[$ordenId][$ultimaEtapaId] ?? 0.0;
            $rechazadas = $rechazadasPorOrden[$ordenId];

            $resultado[$ordenId] = [
                'aprobado' => round($conformado - $rechazadas, 2),
                'tiene_control' => true,
            ];
        }

        return $resultado;
    }

    /**
     * Quality controls of several orders with the stage they belong to.
     *
     * @param  array<int, int>  $ordenIds
     * @return array<int, array<int, array{id:int, fecha:string|null, etapa:string|null, aprobada:float, rechazada:float, motivo:string|null}>>
     */
    public function controlesPorOrdenes(array $ordenIds): array
    {
        if ($ordenIds === []) {
            return [];
        }

        return ControlDeCalidad::query()
            ->leftJoin('partes_diarios', 'partes_diarios.id', '=', 'controles_de_calidad.parte_diario_id')
            ->leftJoin('etapas', 'etapas.id', '=', DB::raw('coalesce(controles_de_calidad.etapa_id, partes_diarios.etapa_id)'))
            ->whereIn('controles_de_calidad.orden_de_produccion_id', $ordenIds)
            ->orderByDesc('controles_de_calidad.fecha')
            ->orderByDesc('controles_de_calidad.id')
            ->select('controles_de_calidad.*', 'etapas.nombre as etapa')
            ->get()
            ->groupBy('orden_de_produccion_id')
            ->map(fn ($grupo) => $grupo->map(fn ($control): array => [
                'id' => (int) $control->id,
                'fecha' => $control->fecha?->toDateString(),
                'etapa' => $control->etapa,
                'aprobada' => (float) $control->cantidad_aprobada,
                'rechazada' => (float) $control->cantidad_rechazada,
                'motivo' => $control->motivo_rechazo,
            ])->values()->all())
            ->all();
    }

    /**
     * Sum rejected quantities for each order considering only the parte-level and
     * stage-level controls that belong to the product's last route stage.
     *
     * Orders without applicable controls keep a null value.
     *
     * @param  array<int, int>  $ordenIds
     * @param  array<int, int>  $ultimaEtapaPorArticulo
     * @return array<int, float|null>
     */
    public function rechazadasPorEtapaDeOrdenes(array $ordenIds, array $ultimaEtapaPorArticulo): array
    {
        $resultado = array_fill_keys(array_map('intval', $ordenIds), null);

        if ($ordenIds === [] || $ultimaEtapaPorArticulo === []) {
            return $resultado;
        }

        $pares = [];
        foreach ($ultimaEtapaPorArticulo as $articuloId => $etapaId) {
            $pares[] = '('.(int) $articuloId.','.(int) $etapaId.')';
        }

        $filas = DB::table('controles_de_calidad')
            ->leftJoin('partes_diarios', 'partes_diarios.id', '=', 'controles_de_calidad.parte_diario_id')
            ->join('ordenes_de_produccion', 'ordenes_de_produccion.id', '=', 'controles_de_calidad.orden_de_produccion_id')
            ->whereIn('controles_de_calidad.orden_de_produccion_id', $ordenIds)
            ->whereRaw('(ordenes_de_produccion.articulo_id, coalesce(controles_de_calidad.etapa_id, partes_diarios.etapa_id)) in ('.implode(',', $pares).')')
            ->selectRaw('controles_de_calidad.orden_de_produccion_id, sum(controles_de_calidad.cantidad_rechazada) as total')
            ->groupBy('controles_de_calidad.orden_de_produccion_id')
            ->get();

        foreach ($filas as $fila) {
            $resultado[(int) $fila->orden_de_produccion_id] = (float) $fila->total;
        }

        return $resultado;
    }

    /**
     * @param  array<int, int>  $ordenIds
     * @return array<int, float>
     */
    private function controlesDeOrdenMasRecientes(array $ordenIds): array
    {
        $filas = ControlDeCalidad::query()
            ->select('controles_de_calidad.orden_de_produccion_id', 'controles_de_calidad.cantidad_aprobada')
            ->selectRaw('row_number() over (partition by controles_de_calidad.orden_de_produccion_id order by controles_de_calidad.fecha desc, controles_de_calidad.id desc) as fila')
            ->whereIn('controles_de_calidad.orden_de_produccion_id', $ordenIds)
            ->whereNull('controles_de_calidad.parte_diario_id')
            ->whereNull('controles_de_calidad.etapa_id')
            ->get()
            ->where('fila', 1);

        $resultado = [];
        foreach ($filas as $fila) {
            $resultado[(int) $fila->orden_de_produccion_id] = (float) $fila->cantidad_aprobada;
        }

        return $resultado;
    }
}
