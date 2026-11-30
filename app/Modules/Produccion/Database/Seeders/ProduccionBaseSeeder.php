<?php

namespace App\Modules\Produccion\Database\Seeders;

use App\Modules\Inventario\Database\Seeders\InventarioBaseSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Usuarios\Database\Seeders\SupervisorDemoSeeder;

/**
 * Production master data only: stages, operators, machines and the route sheet
 * (stage assignments and recipes) for the catalog products.
 *
 * It intentionally skips the transactional demo data seeded by
 * ProduccionSeeder (orders, daily parts, priorities, maintenance).
 */
class ProduccionBaseSeeder extends ProduccionSeeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('ProduccionBaseSeeder omitido: solo corre en local/testing.');

            return;
        }

        $this->call([InventarioBaseSeeder::class, SupervisorDemoSeeder::class]);

        $etapas = $this->sembrarEtapas();
        $this->sembrarOperarios();
        $this->sembrarMaquinarias();

        $productos = app(GestionArticulosService::class)->porSku(['PT-001', 'PT-002', 'PT-003', 'PT-004']);

        if (count($productos) < 4) {
            $this->command?->error('Faltan los productos del catálogo base. Revisá InventarioBaseSeeder.');

            return;
        }

        $this->sembrarHojaDeRuta($productos, $etapas);

        $this->command?->info('Catálogo de producción sembrado: '.count($etapas).' etapas, operarios, maquinarias y hoja de ruta.');
    }
}
