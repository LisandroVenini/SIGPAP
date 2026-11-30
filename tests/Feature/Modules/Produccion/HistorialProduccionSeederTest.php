<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Produccion\Database\Seeders\HistorialProduccionSeeder;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistorialProduccionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_two_months_of_closed_orders_with_dated_parts(): void
    {
        // Act
        $this->seed(HistorialProduccionSeeder::class);

        // Assert
        $cerradas = OrdenDeProduccion::query()->where('estado', EstadoOrdenProduccion::Cerrada->value)->get();

        $this->assertCount(24, $cerradas);
        $this->assertGreaterThanOrEqual(50, $cerradas->min('fecha_inicio')->diffInDays(now()));
        $this->assertTrue($cerradas->every(fn (OrdenDeProduccion $orden): bool => $orden->fecha_fin !== null && $orden->fecha_fin->lte(now())));
        $this->assertGreaterThan(24, ParteDiario::count());
        $this->assertGreaterThan(0, ControlDeCalidad::query()->where('cantidad_rechazada', '>', 0)->count());
    }

    public function test_running_it_twice_does_not_duplicate_the_history(): void
    {
        // Arrange
        $this->seed(HistorialProduccionSeeder::class);
        $ordenes = OrdenDeProduccion::count();
        $partes = ParteDiario::count();

        // Act
        $this->seed(HistorialProduccionSeeder::class);

        // Assert
        $this->assertSame($ordenes, OrdenDeProduccion::count());
        $this->assertSame($partes, ParteDiario::count());
    }
}
