<?php

namespace Tests\Feature\Integracion;

use App\Modules\Compras\Models\OrdenDeCompra;
use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Services\GestionIngresosService;
use App\Modules\Usuarios\Models\Usuario;
use Database\Factories\LineaOrdenCompraFactory;
use Database\Factories\OrdenDeCompraFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Cross-module contract: Inventario `registrar` ingreso drives the Compras reception.
 */
class RecepcionDeCompraActualizaInventarioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{orden: OrdenDeCompra, articulos: array<int, Articulo>}
     */
    private function ordenCon(array $cantidades, float $stockInicial = 1): array
    {
        $orden = OrdenDeCompraFactory::new()->create(['estado' => 'Confirmada']);
        $articulos = [];

        foreach ($cantidades as $cantidad) {
            $articulo = Articulo::factory()->create(['stock_fisico' => $stockInicial]);
            LineaOrdenCompraFactory::new()->create([
                'orden_de_compra_id' => $orden->id,
                'articulo_id' => $articulo->id,
                'cantidad' => $cantidad,
            ]);
            $articulos[] = $articulo;
        }

        return ['orden' => $orden, 'articulos' => $articulos];
    }

    /**
     * @param  array<int, array{articulo_id: int, cantidad: float|int}>  $lineas
     */
    private function registrar(Usuario $actor, OrdenDeCompra $orden, string $remito, array $lineas, bool $parcial): void
    {
        app(GestionIngresosService::class)->registrar($actor, $orden->numero_oc, $remito, $lineas, $parcial, false, '10.0.0.1');
    }

    public function test_a_full_reception_updates_stock_movements_order_and_audit_on_both_sides(): void
    {
        // Arrange
        $actor = Usuario::factory()->create();
        ['orden' => $orden, 'articulos' => [$a, $b]] = $this->ordenCon([5, 3]);

        // Act
        $this->registrar($actor, $orden, 'REM-10', [
            ['articulo_id' => $a->id, 'cantidad' => 5],
            ['articulo_id' => $b->id, 'cantidad' => 3],
        ], false);

        // Assert: Inventario side
        $this->assertSame(6.0, (float) $a->refresh()->stock_fisico);
        $this->assertSame(4.0, (float) $b->refresh()->stock_fisico);
        $this->assertDatabaseCount('movimientos_de_stock', 2);
        $this->assertDatabaseHas('movimientos_de_stock', [
            'articulo_id' => $a->id,
            'orden_de_compra_id' => $orden->id,
            'tipo' => TipoMovimientoStock::Ingreso->value,
            'cantidad' => 5,
        ]);
        $this->assertDatabaseHas('movimientos_de_stock', [
            'articulo_id' => $b->id,
            'orden_de_compra_id' => $orden->id,
            'tipo' => TipoMovimientoStock::Ingreso->value,
            'cantidad' => 3,
        ]);
        // Assert: Compras side
        $orden->refresh();
        $this->assertSame('Recibida', $orden->estado);
        $this->assertFalse((bool) $orden->entrega_parcial);
        $this->assertDatabaseHas('desempenos_de_proveedor', ['orden_de_compra_id' => $orden->id]);
        $this->assertDatabaseCount('incidencias', 0);
        // Assert: Auditoria rows from both modules
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'registrar_recepcion_orden',
            'usuario_id' => $actor->id,
            'auditable_type' => OrdenDeCompra::class,
            'auditable_id' => $orden->id,
        ]);
        $this->assertSame(2, DB::table('eventos_de_auditoria')->where('accion', 'registrar_ingreso_mercancia')->count());
    }

    public function test_a_partial_reception_keeps_the_order_open_until_it_is_completed(): void
    {
        // Arrange
        $actor = Usuario::factory()->create();
        ['orden' => $orden, 'articulos' => [$articulo]] = $this->ordenCon([10], 0);

        // Act: first delivery is partial
        $this->registrar($actor, $orden, 'REM-1', [['articulo_id' => $articulo->id, 'cantidad' => 4]], true);

        // Assert
        $orden->refresh();
        $this->assertSame('Confirmada', $orden->estado);
        $this->assertTrue((bool) $orden->entrega_parcial);
        $this->assertSame(4.0, (float) $articulo->refresh()->stock_fisico);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'registrar_recepcion_parcial',
            'auditable_type' => OrdenDeCompra::class,
            'auditable_id' => $orden->id,
        ]);
        $this->assertDatabaseMissing('desempenos_de_proveedor', ['orden_de_compra_id' => $orden->id]);

        // Act: the rest completes the order
        $this->registrar($actor, $orden, 'REM-2', [['articulo_id' => $articulo->id, 'cantidad' => 6]], false);

        // Assert
        $orden->refresh();
        $this->assertSame('Recibida', $orden->estado);
        $this->assertFalse((bool) $orden->entrega_parcial);
        $this->assertSame(10.0, (float) $articulo->refresh()->stock_fisico);
        $this->assertDatabaseCount('movimientos_de_stock', 2);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'registrar_recepcion_orden',
            'auditable_id' => $orden->id,
        ]);
        $this->assertDatabaseHas('desempenos_de_proveedor', ['orden_de_compra_id' => $orden->id]);
    }

    public function test_a_reception_rejected_by_compras_leaves_both_modules_untouched(): void
    {
        // Arrange: the full quantity is delivered but flagged as partial, which Compras rejects
        // after Inventario already wrote stock, movements and audit rows inside the transaction.
        $actor = Usuario::factory()->create();
        ['orden' => $orden, 'articulos' => [$articulo]] = $this->ordenCon([5], 2);

        // Act
        try {
            $this->registrar($actor, $orden, 'REM-X', [['articulo_id' => $articulo->id, 'cantidad' => 5]], true);
            $this->fail('Compras must reject a partial flag when nothing is pending.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('entrega_parcial', $exception->errors());
        }

        // Assert
        $this->assertSame(2.0, (float) $articulo->refresh()->stock_fisico);
        $this->assertDatabaseCount('movimientos_de_stock', 0);
        $orden->refresh();
        $this->assertSame('Confirmada', $orden->estado);
        $this->assertFalse((bool) $orden->entrega_parcial);
        $this->assertDatabaseCount('eventos_de_auditoria', 0);
        $this->assertDatabaseCount('desempenos_de_proveedor', 0);
        $this->assertDatabaseCount('incidencias', 0);
    }
}
