<?php

namespace App\Modules\Produccion\Database\Seeders\Demo;

use App\Modules\Produccion\Database\Seeders\ProduccionSeeder;
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Models\Maquinaria;
use Illuminate\Database\Seeder;

/**
 * Production data of an ordinary working day: the plant's full demonstration
 * dataset, loaded on a floor where the machines are in working order.
 *
 * The history that backs the predictive model wears the machines down to the
 * point of being locked for maintenance, which would leave the day's open
 * orders unable to report any part. A normal day starts with them serviced.
 */
class DiaNormalDemoSeeder extends Seeder
{
    /**
     * Wear of a machine that was serviced a while ago, by name.
     *
     * @var array<string, float>
     */
    private const DESGASTE_DE_UN_DIA_NORMAL = [
        'Sierra circular' => 120.0,
        'Lijadora orbital' => 380.0,
        'Prensa neumática' => 90.0,
        'Atornilladora neumática' => 60.0,
        'Engrapadora neumática' => 40.0,
        'Pistola de lacado' => 70.0,
    ];

    public function run(): void
    {
        foreach (self::DESGASTE_DE_UN_DIA_NORMAL as $nombre => $desgaste) {
            Maquinaria::query()->where('nombre', $nombre)->update([
                'estado_operativo' => EstadoMaquinaria::Disponible->value,
                'desgaste_acumulado' => $desgaste,
            ]);
        }

        $this->call(ProduccionSeeder::class);
    }
}
