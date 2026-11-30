<?php

namespace App\Modules\Compras\Queries;

use App\Modules\Compras\Models\DesempenoProveedor;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class LeadTimePorArticuloQuery
{
    /** Fewer deliveries than this make the 80th percentile unreliable, so the median is used. */
    private const MIN_ENTREGAS_PARA_P80 = 5;

    /**
     * Statistical lead time per supplier, per quoted article and globally.
     *
     * `desempenos_de_proveedor` stores one row per order with the real delivery
     * days, so a median per supplier is meaningful. The article lead time is the
     * median of the suppliers that quoted it recently; when that is unknown the
     * global median is used.
     *
     * `lead_time_p80_dias` is the prudent counterpart (80th percentile of the
     * real deliveries); `entregas` is the sample behind it and `p80_aproximado`
     * tells that it fell back to the median for lack of deliveries.
     *
     * @return array{
     *     por_articulo: array<int, array{lead_time_dias: float|null, lead_time_p80_dias: float|null, entregas: int, p80_aproximado: bool, proveedor_ids: array<int, int>}>,
     *     global: float|null,
     *     global_p80: float|null,
     *     por_proveedor: array<int, array{lead_time_dias: float, entregas: int}>,
     * }
     */
    public function resumen(?CarbonInterface $desde = null): array
    {
        $desde = ($desde ?? now()->subMonths(12))->startOfDay();

        $desempenos = DesempenoProveedor::query()
            ->where('fecha_registro', '>=', $desde->toDateString())
            ->get(['proveedor_id', 'tiempo_entrega_real']);

        $porProveedor = $desempenos
            ->groupBy(fn (DesempenoProveedor $entrega): int => (int) $entrega->proveedor_id)
            ->map(fn ($grupo): array => [
                'lead_time_dias' => $this->mediana($grupo->pluck('tiempo_entrega_real')->all()),
                'entregas' => $grupo->count(),
            ])
            ->all();

        $global = $this->mediana($desempenos->pluck('tiempo_entrega_real')->all());
        $tiemposPorProveedor = $desempenos
            ->groupBy(fn (DesempenoProveedor $entrega): int => (int) $entrega->proveedor_id)
            ->map(fn ($grupo): array => $grupo->pluck('tiempo_entrega_real')->all())
            ->all();
        $tiemposGlobales = $desempenos->pluck('tiempo_entrega_real')->all();

        $cotizaciones = DB::table('lineas_de_cotizacion')
            ->join('cotizaciones', 'cotizaciones.id', '=', 'lineas_de_cotizacion.cotizacion_id')
            ->where('cotizaciones.fecha', '>=', $desde->toDateString())
            ->select('lineas_de_cotizacion.articulo_id', 'cotizaciones.proveedor_id')
            ->distinct()
            ->get();

        $porArticulo = [];

        foreach ($cotizaciones->groupBy('articulo_id') as $articuloId => $filas) {
            $proveedorIds = $filas->pluck('proveedor_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();

            $tiempos = array_values(array_filter(array_map(
                fn (int $proveedorId): ?float => $porProveedor[$proveedorId]['lead_time_dias'] ?? null,
                $proveedorIds,
            )));

            $muestras = array_merge(...array_map(
                fn (int $proveedorId): array => $tiemposPorProveedor[$proveedorId] ?? [],
                $proveedorIds,
            ));
            $prudente = $this->prudente($muestras !== [] ? $muestras : $tiemposGlobales);

            $porArticulo[(int) $articuloId] = [
                'lead_time_dias' => $this->mediana($tiempos) ?? $global,
                'lead_time_p80_dias' => $prudente['dias'],
                'entregas' => $prudente['entregas'],
                'p80_aproximado' => $prudente['aproximado'],
                'proveedor_ids' => $proveedorIds,
            ];
        }

        return [
            'por_articulo' => $porArticulo,
            'global' => $global,
            'global_p80' => $this->prudente($tiemposGlobales)['dias'],
            'por_proveedor' => $porProveedor,
        ];
    }

    /**
     * @param  array<int, int|float|string>  $valores
     * @return array{dias: float|null, entregas: int, aproximado: bool}
     */
    private function prudente(array $valores): array
    {
        $limpios = $this->positivos($valores);
        $entregas = count($limpios);

        if ($entregas === 0) {
            return ['dias' => null, 'entregas' => 0, 'aproximado' => true];
        }

        if ($entregas < self::MIN_ENTREGAS_PARA_P80) {
            return ['dias' => $this->mediana($limpios), 'entregas' => $entregas, 'aproximado' => true];
        }

        sort($limpios);
        $posicion = 0.8 * ($entregas - 1);
        $inferior = (int) floor($posicion);
        $superior = (int) ceil($posicion);
        $dias = $limpios[$inferior] + ($limpios[$superior] - $limpios[$inferior]) * ($posicion - $inferior);

        return ['dias' => round($dias, 2), 'entregas' => $entregas, 'aproximado' => false];
    }

    /**
     * @param  array<int, int|float|string>  $valores
     * @return array<int, float>
     */
    private function positivos(array $valores): array
    {
        return array_values(array_filter(
            array_map(fn ($valor): float => (float) $valor, $valores),
            fn (float $numero): bool => $numero > 0,
        ));
    }

    /**
     * @param  array<int, int|float|string>  $valores
     */
    private function mediana(array $valores): ?float
    {
        $limpios = $this->positivos($valores);

        if ($limpios === []) {
            return null;
        }

        sort($limpios);
        $total = count($limpios);
        $medio = intdiv($total, 2);

        return $total % 2 === 0
            ? round(($limpios[$medio - 1] + $limpios[$medio]) / 2, 2)
            : round($limpios[$medio], 2);
    }
}
