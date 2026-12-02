<?php

namespace Tests\Feature\Modules\Compras;

use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\DesempenoProveedor;
use App\Modules\Compras\Models\LineaCotizacion;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Services\ConsultaProveedoresService;
use App\Modules\Inventario\Models\Articulo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Provider-side test of the `datosDeProveedores` contract consumed by Predictivo.
 */
class ConsultaProveedoresServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ConsultaProveedoresService
    {
        return app(ConsultaProveedoresService::class);
    }

    /**
     * @param  array<int, int>  $tiempos
     */
    private function entregas(Proveedor $proveedor, array $tiempos): void
    {
        foreach ($tiempos as $dias) {
            DesempenoProveedor::factory()->create([
                'proveedor_id' => $proveedor->id,
                'tiempo_entrega_real' => $dias,
                'fecha_registro' => now()->subDays(5)->toDateString(),
            ]);
        }
    }

    private function cotiza(Proveedor $proveedor, Articulo $articulo): void
    {
        $cotizacion = Cotizacion::factory()->create([
            'proveedor_id' => $proveedor->id,
            'fecha' => now()->toDateString(),
        ]);

        LineaCotizacion::factory()->create([
            'cotizacion_id' => $cotizacion->id,
            'articulo_id' => $articulo->id,
        ]);
    }

    public function test_it_exposes_lead_times_per_article_with_exact_values(): void
    {
        // Arrange: A delivered 5 times (median 6, p80 8.4); B twice (median 25, p80 falls back to the median).
        $proveedorA = Proveedor::factory()->create();
        $proveedorB = Proveedor::factory()->create();
        $articuloA = Articulo::factory()->create();
        $articuloB = Articulo::factory()->create();
        $this->entregas($proveedorA, [2, 4, 6, 8, 10]);
        $this->entregas($proveedorB, [20, 30]);
        $this->cotiza($proveedorA, $articuloA);
        $this->cotiza($proveedorB, $articuloB);

        // Act
        $datos = $this->service()->datosDeProveedores();

        // Assert
        $this->assertEqualsCanonicalizing(
            ['por_articulo', 'global', 'global_p80', 'por_proveedor', 'generado_en'],
            array_keys($datos),
        );
        $this->assertSame([
            'lead_time_dias' => 6.0,
            'lead_time_p80_dias' => 8.4,
            'entregas' => 5,
            'p80_aproximado' => false,
            'proveedor_ids' => [$proveedorA->id],
        ], $datos['por_articulo'][$articuloA->id]);
        $this->assertSame([
            'lead_time_dias' => 25.0,
            'lead_time_p80_dias' => 25.0,
            'entregas' => 2,
            'p80_aproximado' => true,
            'proveedor_ids' => [$proveedorB->id],
        ], $datos['por_articulo'][$articuloB->id]);
        $this->assertSame(['lead_time_dias' => 6.0, 'entregas' => 5], $datos['por_proveedor'][$proveedorA->id]);
        $this->assertSame(['lead_time_dias' => 25.0, 'entregas' => 2], $datos['por_proveedor'][$proveedorB->id]);
        $this->assertIsString($datos['generado_en']);
    }

    public function test_it_exposes_the_global_values_over_all_deliveries(): void
    {
        // Arrange: seven deliveries [2,4,6,8,10,20,30] -> median 8, p80 = 10 + (20 - 10) * 0.8 = 18.
        $this->entregas(Proveedor::factory()->create(), [2, 4, 6, 8, 10]);
        $this->entregas(Proveedor::factory()->create(), [20, 30]);

        // Act
        $datos = $this->service()->datosDeProveedores();

        // Assert
        $this->assertSame(8.0, $datos['global']);
        $this->assertSame(18.0, $datos['global_p80']);
    }

    public function test_an_article_quoted_by_a_supplier_without_history_falls_back_to_the_global_values(): void
    {
        // Arrange
        $articulo = Articulo::factory()->create();
        $sinHistorial = Proveedor::factory()->create();
        $this->entregas(Proveedor::factory()->create(), [2, 4, 6, 8, 10]);
        $this->cotiza($sinHistorial, $articulo);

        // Act
        $fila = $this->service()->datosDeProveedores()['por_articulo'][$articulo->id];

        // Assert
        $this->assertSame(6.0, $fila['lead_time_dias']);
        $this->assertSame(8.4, $fila['lead_time_p80_dias']);
        $this->assertSame(5, $fila['entregas']);
        $this->assertFalse($fila['p80_aproximado']);
        $this->assertSame([$sinHistorial->id], $fila['proveedor_ids']);
    }

    public function test_an_article_without_any_delivery_history_has_unknown_lead_times(): void
    {
        // Arrange
        $articulo = Articulo::factory()->create();
        $this->cotiza(Proveedor::factory()->create(), $articulo);

        // Act
        $datos = $this->service()->datosDeProveedores();

        // Assert
        $this->assertNull($datos['por_articulo'][$articulo->id]['lead_time_dias']);
        $this->assertNull($datos['por_articulo'][$articulo->id]['lead_time_p80_dias']);
        $this->assertSame(0, $datos['por_articulo'][$articulo->id]['entregas']);
        $this->assertTrue($datos['por_articulo'][$articulo->id]['p80_aproximado']);
        $this->assertNull($datos['global']);
    }

    public function test_it_returns_empty_data_when_there_is_no_history(): void
    {
        // Arrange: no deliveries and no quotations.

        // Act
        $datos = $this->service()->datosDeProveedores();

        // Assert
        $this->assertSame([], $datos['por_articulo']);
        $this->assertSame([], $datos['por_proveedor']);
        $this->assertNull($datos['global']);
        $this->assertNull($datos['global_p80']);
    }
}
