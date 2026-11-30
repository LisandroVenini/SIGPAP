<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Services\GestionProduccionTerminadaService;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionProduccionTerminadaServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): GestionProduccionTerminadaService
    {
        return app(GestionProduccionTerminadaService::class);
    }

    public function test_ingresar_suma_stock_y_registra_el_movimiento(): void
    {
        // Arrange
        $articulo = Articulo::factory()->create();
        $articulo->stock_fisico = 4;
        $articulo->save();
        $orden = OrdenDeProduccion::factory()->create(['articulo_id' => $articulo->id]);

        // Act
        $this->service()->ingresar($orden->id, $articulo->id, 6);

        // Assert
        $this->assertSame(10.0, (float) $articulo->refresh()->stock_fisico);
        $this->assertDatabaseHas('movimientos_de_stock', [
            'articulo_id' => $articulo->id,
            'orden_de_produccion_id' => $orden->id,
            'tipo' => TipoMovimientoStock::ProduccionTerminada->value,
            'cantidad' => 6,
            'motivo' => 'Ingreso por producción terminada',
        ]);
    }

    public function test_ingresar_rechaza_cantidades_no_positivas(): void
    {
        // Arrange
        $articulo = Articulo::factory()->create();
        $articulo->stock_fisico = 4;
        $articulo->save();
        $orden = OrdenDeProduccion::factory()->create(['articulo_id' => $articulo->id]);

        // Act
        $this->expectException(ValidationException::class);

        try {
            $this->service()->ingresar($orden->id, $articulo->id, 0);
        } finally {
            // Assert
            $this->assertSame(4.0, (float) $articulo->refresh()->stock_fisico);
            $this->assertDatabaseCount('movimientos_de_stock', 0);
        }
    }
}
