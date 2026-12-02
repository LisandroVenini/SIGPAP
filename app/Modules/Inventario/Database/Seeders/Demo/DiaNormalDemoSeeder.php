<?php

namespace App\Modules\Inventario\Database\Seeders\Demo;

use App\Modules\Inventario\Enums\EstadoReserva;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\Reserva;
use Illuminate\Database\Seeder;

/**
 * Stock of an ordinary working day: every supply sits between its minimum and
 * its maximum, with room to spare, instead of the oversized stock the history
 * needs to reserve for two dozen past orders.
 *
 * Run it after the production data is loaded, so what the open orders have
 * reserved is known and never ends up above the physical stock.
 */
class DiaNormalDemoSeeder extends Seeder
{
    /** Share of the maximum stock a supply holds on an ordinary day, by SKU. */
    private const NIVEL_POR_SKU = [
        'MP-001' => 0.65,
        'MP-002' => 0.60,
        'MP-003' => 0.55,
        'MP-004' => 0.50,
        'IN-001' => 0.55,
        'IN-002' => 0.60,
        'IN-003' => 0.50,
        'IN-004' => 0.55,
    ];

    public function run(): void
    {
        foreach (self::NIVEL_POR_SKU as $sku => $nivel) {
            $articulo = Articulo::query()->where('codigo_sku', $sku)->first();

            if ($articulo === null) {
                continue;
            }

            $reservado = (float) Reserva::query()
                ->where('articulo_id', $articulo->id)
                ->where('estado', EstadoReserva::Vigente->value)
                ->sum('cantidad');

            $articulo->forceFill([
                'stock_fisico' => max(round((float) $articulo->stock_maximo * $nivel), $reservado + (float) $articulo->stock_minimo),
            ])->save();
        }
    }
}
