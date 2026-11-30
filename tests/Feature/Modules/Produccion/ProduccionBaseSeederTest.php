<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\Operario;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduccionBaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_the_production_catalog_without_transactional_data(): void
    {
        // Act
        $this->seed(ProduccionBaseSeeder::class);

        // Assert
        $this->assertGreaterThan(0, Etapa::count());
        $this->assertGreaterThan(0, Operario::count());
        $this->assertGreaterThan(0, Maquinaria::count());
        $this->assertGreaterThan(0, AsignacionDeEtapa::count());
        $this->assertSame(0, OrdenDeProduccion::count());
        $this->assertSame(0, ParteDiario::count());
    }

    public function test_running_it_twice_does_not_duplicate_the_catalog(): void
    {
        // Arrange
        $this->seed(ProduccionBaseSeeder::class);
        $etapas = Etapa::withTrashed()->count();
        $asignaciones = AsignacionDeEtapa::count();

        // Act
        $this->seed(ProduccionBaseSeeder::class);

        // Assert
        $this->assertSame($etapas, Etapa::withTrashed()->count());
        $this->assertSame($asignaciones, AsignacionDeEtapa::count());
    }
}
