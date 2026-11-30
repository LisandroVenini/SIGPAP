<?php

namespace App\Modules\Inventario\Services;

use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\MovimientoDeStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Public entry point for Produccion to add finished goods to the stock when an
 * order is closed.
 */
class GestionProduccionTerminadaService
{
    public function __construct(
        private readonly EvaluarStockMinimoService $stockMinimo,
    ) {}

    /**
     * Adds the finished units of a closed order to the physical stock of the
     * product and records the movement.
     */
    public function ingresar(int $ordenDeProduccionId, int $articuloId, float $cantidad): void
    {
        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'La cantidad producida debe ser mayor a 0.',
            ]);
        }

        DB::transaction(function () use ($ordenDeProduccionId, $articuloId, $cantidad): void {
            $articulo = Articulo::query()
                ->whereKey($articuloId)
                ->lockForUpdate()
                ->firstOrFail();

            $articulo->stock_fisico = round((float) $articulo->stock_fisico + $cantidad, 2);
            $articulo->save();

            MovimientoDeStock::create([
                'articulo_id' => $articulo->id,
                'orden_de_produccion_id' => $ordenDeProduccionId,
                'tipo' => TipoMovimientoStock::ProduccionTerminada->value,
                'cantidad' => $cantidad,
                'fecha' => now()->toDateString(),
                'motivo' => 'Ingreso por producción terminada',
            ]);

            // The new stock may lift the article above its minimum and close the alert.
            $this->stockMinimo->evaluar($articulo->id);
        });
    }
}
