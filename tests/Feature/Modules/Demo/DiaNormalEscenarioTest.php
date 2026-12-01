<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Compras\Enums\EstadoOrdenDeCompra;
use App\Modules\Compras\Enums\EstadoSolicitudDeCotizacion;
use App\Modules\Compras\Models\OrdenDeCompra;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Models\SolicitudDeCotizacion;
use App\Modules\Demo\Escenarios\DiaNormalEscenario;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\ReinicioDeDatosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DiaNormalEscenarioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            ParametroGlobalSeeder::class,
            ReglaDeAlertaSeeder::class,
            ProduccionBaseSeeder::class,
        ]);

        $this->admin = Usuario::factory()->create();
        $this->admin->assignRole(Rol::Administrador->value);
    }

    public function test_it_loads_production_and_purchasing_data(): void
    {
        $escenario = app(DiaNormalEscenario::class);

        $escenario->preparar($this->admin);

        $this->assertGreaterThan(0, OrdenDeProduccion::query()->count());
        $this->assertSame(4, Proveedor::query()->count());
        $this->assertSame(
            2,
            SolicitudDeCotizacion::query()->where('estado', EstadoSolicitudDeCotizacion::Enviada->value)->count(),
        );
        $this->assertSame(
            [EstadoOrdenDeCompra::Confirmada->value, EstadoOrdenDeCompra::Emitida->value, EstadoOrdenDeCompra::Recibida->value],
            OrdenDeCompra::query()->orderBy('estado')->pluck('estado')->all(),
        );
    }

    public function test_it_works_on_top_of_the_worn_machines_the_history_leaves(): void
    {
        $this->seed(ReinicioDeDatosSeeder::class);

        app(DiaNormalEscenario::class)->preparar($this->admin);

        $this->assertSame(
            EstadoMaquinaria::Disponible->value,
            Maquinaria::query()->where('nombre', 'Sierra circular')->value('estado_operativo'),
        );
        $this->assertGreaterThan(0, ParteDiario::query()->whereDate('fecha', '>=', today()->subDays(7))->count());
    }

    public function test_it_keeps_every_supply_between_its_minimum_and_maximum_stock(): void
    {
        $this->seed(ReinicioDeDatosSeeder::class);

        app(DiaNormalEscenario::class)->preparar($this->admin);

        $insumos = Articulo::query()->where('tipo', '!=', TipoArticulo::ProductoTerminado->value)->get();

        $this->assertNotEmpty($insumos);

        foreach ($insumos as $insumo) {
            $this->assertGreaterThanOrEqual((float) $insumo->stock_minimo, (float) $insumo->stock_fisico, $insumo->codigo_sku);
            $this->assertLessThanOrEqual((float) $insumo->stock_maximo, (float) $insumo->stock_fisico, $insumo->codigo_sku);
        }
    }

    public function test_it_leaves_the_predictive_processes_asleep(): void
    {
        config(['queue.default' => 'database']);

        app(DiaNormalEscenario::class)->preparar($this->admin);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, Recomendacion::query()->count());
        $this->assertSame('database', config('queue.default'));
    }

    public function test_it_sends_no_e_mail_while_loading_purchasing_data(): void
    {
        app(DiaNormalEscenario::class)->preparar($this->admin);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_every_link_of_the_tour_opens_with_the_loaded_data(): void
    {
        $escenario = app(DiaNormalEscenario::class);
        $escenario->preparar($this->admin);

        foreach ($escenario->enlaces() as $enlace) {
            $this->actingAs($this->admin)->get($enlace['url'])->assertOk();
        }
    }

    public function test_it_has_nothing_to_trigger_after_preparing(): void
    {
        $this->assertSame([], app(DiaNormalEscenario::class)->acciones());
    }
}
