<?php

namespace Database\Seeders;

use App\Modules\Inventario\Models\UnidadDeMedida;
use Illuminate\Database\Seeder;

class UnidadDeMedidaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $unidades = [
            'Unidad' => false,
            'Kilogramo' => true,
            'Gramo' => true,
            'Metro' => true,
            'Metro cuadrado' => true,
            'Litro' => true,
            'Mililitro' => true,
        ];

        foreach ($unidades as $nombre => $permiteDecimales) {
            UnidadDeMedida::updateOrCreate(['nombre' => $nombre], ['permite_decimales' => $permiteDecimales]);
        }
    }
}
