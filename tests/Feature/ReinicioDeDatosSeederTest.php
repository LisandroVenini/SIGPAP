<?php

namespace Tests\Feature;

use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Models\ParametroGlobal;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\ReinicioDeDatosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReinicioDeDatosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_table_of_the_schema_is_classified_as_reset_or_kept(): void
    {
        $this->assertSame([], app(ReinicioDeDatosSeeder::class)->tablasSinClasificar());
    }

    public function test_it_restores_the_base_catalog_and_the_production_history(): void
    {
        OrdenDeProduccion::factory()->create();

        $this->seed(ReinicioDeDatosSeeder::class);

        $this->assertDatabaseHas('articulos', ['codigo_sku' => 'PT-001']);
        $this->assertDatabaseHas('etapas', ['nombre' => 'Corte']);
        $this->assertGreaterThan(0, OrdenDeProduccion::query()->count());
        $this->assertSame(0, OrdenDeProduccion::query()->whereNotNull('fecha_entrega')->where('estado', '!=', 'Cerrada')->count());
    }

    public function test_it_restores_the_parameters_a_scenario_changes_and_keeps_the_others(): void
    {
        $this->seed(ParametroGlobalSeeder::class);
        ParametroGlobal::query()->where('nombre', 'predictivo_licitacion_automatica')->update(['valor' => '1']);
        ParametroGlobal::query()->where('nombre', 'compras_proveedores_por_licitacion')->update(['valor' => '5']);

        $this->seed(ReinicioDeDatosSeeder::class);

        $this->assertDatabaseHas('parametros_globales', ['nombre' => 'predictivo_licitacion_automatica', 'valor' => '0']);
        $this->assertDatabaseHas('parametros_globales', ['nombre' => 'compras_proveedores_por_licitacion', 'valor' => '5']);
    }
}
