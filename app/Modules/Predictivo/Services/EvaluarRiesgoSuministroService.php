<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Compras\Services\ConsultaProveedoresService;
use App\Modules\Inventario\Services\ConsultaInventarioService;
use App\Modules\Usuarios\Services\ParametroGlobalService;

/**
 * CU-PRED-03: evaluate the supply risk.
 *
 * The module prepares the inputs from the owner modules, delegates the
 * statistical calculation to the engine and enriches the result for the
 * callers. It never creates drafts nor alerts: those belong to the origin
 * modules.
 */
class EvaluarRiesgoSuministroService
{
    public function __construct(
        private readonly MLEngine $engine,
        private readonly ConsultaInventarioService $inventario,
        private readonly ConsultaProveedoresService $proveedores,
        private readonly ParametroGlobalService $parametros,
    ) {}

    /**
     * With `$prudente` the engine plans with the 80th percentile of the real
     * deliveries instead of the median, which is what the order-by date of a
     * recommendation needs: a late delivery should not break the stock.
     *
     * @return array{fecha_base: string, criticidad: array<int, array<string, mixed>>, evaluados: int}
     */
    public function evaluar(?string $fechaBase = null, bool $prudente = false): array
    {
        $fecha = $fechaBase ?? now()->toDateString();
        $inventario = $this->inventario->datosDeInventario();
        $proveedores = $this->proveedores->datosDeProveedores();

        $insumos = collect($inventario['articulos'])
            ->map(fn (array $articulo): array => [
                'articulo_id' => $articulo['id'],
                'stock_fisico' => $articulo['stock_fisico'],
                'comprometido' => $articulo['comprometido'],
                'consumo_diario' => $articulo['consumo_diario'],
                'lead_time_dias' => $this->leadTime($proveedores, $articulo['id'], $prudente),
                'stock_minimo' => $articulo['stock_minimo'],
                'stock_maximo' => $articulo['stock_maximo'],
            ])
            ->all();

        $resultado = $this->engine->evaluarRiesgoSuministro([
            'fecha_base' => $fecha,
            'dias_aviso' => $this->diasAviso(),
            'insumos' => $insumos,
        ]);

        $porArticulo = collect($inventario['articulos'])->keyBy('id');

        return [
            'fecha_base' => $fecha,
            'criticidad' => collect($resultado['criticidad'])
                ->map(function (array $fila) use ($porArticulo, $proveedores): array {
                    $articulo = $porArticulo[$fila['articulo_id']] ?? null;
                    $leadTime = $proveedores['por_articulo'][$fila['articulo_id']] ?? null;

                    return [
                        ...$fila,
                        'lead_time_entregas' => $leadTime['entregas'] ?? null,
                        'lead_time_aproximado' => $leadTime['p80_aproximado'] ?? null,
                        'descripcion' => $articulo['descripcion'] ?? null,
                        'stock_minimo' => $articulo['stock_minimo'] ?? 0.0,
                        'stock_maximo' => $articulo['stock_maximo'] ?? 0.0,
                    ];
                })
                ->values()
                ->all(),
            'evaluados' => (int) $resultado['evaluados'],
        ];
    }

    /**
     * @param  array<string, mixed>  $proveedores
     */
    private function leadTime(array $proveedores, int $articuloId, bool $prudente): float
    {
        $fila = $proveedores['por_articulo'][$articuloId] ?? null;

        if ($prudente) {
            return $fila['lead_time_p80_dias'] ?? $proveedores['global_p80'] ?? 0.0;
        }

        return $fila['lead_time_dias'] ?? $proveedores['global'] ?? 0.0;
    }

    private function diasAviso(): int
    {
        $valor = $this->parametros->parametro('predictivo_dias_aviso_riesgo');

        return max(0, $valor !== null ? (int) $valor : 7);
    }
}
