<?php

namespace App\Modules\Inventario\Database\Seeders;

use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use Illuminate\Database\Seeder;

/**
 * Raises the supply stock so two months of production history can consume it.
 *
 * Stock is only ever raised up to the target, never lowered, so running it
 * again after the history was seeded just refills what that history consumed.
 */
class InventarioHistorialSeeder extends Seeder
{
    private const MULTIPLICADOR = 40;

    public function run(): void
    {
        $this->call(InventarioBaseSeeder::class);

        $insumos = Articulo::query()
            ->whereIn('tipo', [TipoArticulo::MateriaPrima->value, TipoArticulo::InsumoConsumible->value])
            ->get();

        foreach ($insumos as $insumo) {
            $objetivo = (float) $insumo->stock_maximo * self::MULTIPLICADOR;

            if ((float) $insumo->stock_fisico < $objetivo) {
                $insumo->forceFill(['stock_fisico' => $objetivo])->save();
            }
        }
    }
}
