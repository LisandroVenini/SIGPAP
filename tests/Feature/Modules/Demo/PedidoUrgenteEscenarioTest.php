<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Demo\Escenarios\PedidoUrgenteEscenario;
use App\Modules\Inventario\Database\Seeders\InventarioHistorialSeeder;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Predictivo\Services\SimularEscenarioService;
use App\Modules\Predictivo\Services\VeredictoDePedidoUrgenteService;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoUrgenteEscenarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            ParametroGlobalSeeder::class,
            ProduccionBaseSeeder::class,
            InventarioHistorialSeeder::class,
        ]);
    }

    private function admin(): Usuario
    {
        return Usuario::factory()->create();
    }

    /**
     * @return array{id: int, codigo_sku: string, descripcion: string}
     */
    private function banqueta(): array
    {
        return app(GestionArticulosService::class)->porSku(['PT-004'])['PT-004'];
    }

    public function test_preparing_loads_three_orders_that_all_meet_their_delivery_date(): void
    {
        app(PedidoUrgenteEscenario::class)->preparar($this->admin());

        $filas = app(GestionCronogramaService::class)->proyectar()['filas'];

        $this->assertCount(3, $filas);
        $this->assertCount(3, OrdenDeProduccion::query()->whereNotNull('fecha_entrega')->get());
        $this->assertSame([false, false, false], array_column($filas, 'conflicto_entrega'));
    }

    public function test_the_example_order_jumping_the_queue_gets_accepted_with_conditions(): void
    {
        $escenario = app(PedidoUrgenteEscenario::class);
        $escenario->preparar($this->admin());

        $mensaje = $escenario->ejecutar($this->admin(), 'pedido-de-ejemplo');

        $this->assertMatchesRegularExpression('#(\d{2}/\d{2}/\d{4})#', $mensaje);
        preg_match('#(\d{2})/(\d{2})/(\d{4})#', $mensaje, $fecha);

        $resultado = app(SimularEscenarioService::class)->simular(
            $this->banqueta()['id'],
            200.0,
            "{$fecha[3]}-{$fecha[2]}-{$fecha[1]}",
            1,
        );
        $veredicto = app(VeredictoDePedidoUrgenteService::class)->evaluar($resultado);

        $this->assertTrue($resultado['viable']);
        $this->assertNotSame([], $resultado['retrasos']);
        $this->assertSame(VeredictoDePedidoUrgenteService::ACEPTAR_CON_CONDICIONES, $veredicto['veredicto']);
        $this->assertSame(2, $veredicto['mejor_posicion']);
    }
}
