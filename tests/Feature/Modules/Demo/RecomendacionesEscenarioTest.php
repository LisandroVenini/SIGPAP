<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Demo\Escenarios\RecomendacionesEscenario;
use App\Modules\Inventario\Database\Seeders\InventarioHistorialSeeder;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\ProcesoMLEngine;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecomendacionesEscenarioTest extends TestCase
{
    use RefreshDatabase;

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
            InventarioHistorialSeeder::class,
        ]);

        $binario = base_path('ml-engine/.venv/bin/python');

        if (! is_file($binario)) {
            $this->markTestSkipped('The ml-engine virtualenv is not installed.');
        }

        $this->app->instance(MLEngine::class, new ProcesoMLEngine([
            ...(array) config('predictivo.ml_engine'),
            'binary' => $binario,
            'script' => base_path('ml-engine/main.py'),
        ]));
    }

    private function admin(): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::Administrador->value);

        return $usuario;
    }

    private function porTipo(TipoRecomendacion $tipo): ?Recomendacion
    {
        return Recomendacion::query()->where('tipo', $tipo->value)->first();
    }

    public function test_generating_offers_the_queue_move_the_supply_order_and_the_urgent_order(): void
    {
        $escenario = app(RecomendacionesEscenario::class);
        $escenario->preparar($this->admin());

        $escenario->ejecutar($this->admin(), 'generar');

        $this->assertSame(EstadoRecomendacion::Nueva, $this->porTipo(TipoRecomendacion::ReordenarCola)?->estado);
        $this->assertSame(EstadoRecomendacion::Nueva, $this->porTipo(TipoRecomendacion::PedirInsumo)?->estado);
        $this->assertNotNull($this->porTipo(TipoRecomendacion::VeredictoPedido));
        $this->assertSame(1, Recomendacion::query()->where('tipo', TipoRecomendacion::ReordenarCola->value)->count());
    }

    public function test_a_fresh_queue_recommendation_can_be_applied(): void
    {
        $admin = $this->admin();
        $escenario = app(RecomendacionesEscenario::class);
        $escenario->preparar($admin);
        $escenario->ejecutar($admin, 'generar');

        app(GestionRecomendacionesService::class)->aplicar(
            $admin,
            $this->porTipo(TipoRecomendacion::ReordenarCola),
            ['motivo' => 'Decisión gerencial'],
        );

        $this->assertSame(EstadoRecomendacion::Aceptada, $this->porTipo(TipoRecomendacion::ReordenarCola)->estado);
        $this->assertDatabaseCount('registros_de_prioridad', 1);
    }

    public function test_changing_the_queue_outside_makes_the_recommendation_expire_when_applied(): void
    {
        $admin = $this->admin();
        $historica = OrdenDeProduccion::factory()->create(['estado' => EstadoOrdenProduccion::Cerrada->value]);
        $escenario = app(RecomendacionesEscenario::class);
        $escenario->preparar($admin);
        $escenario->ejecutar($admin, 'generar');
        $escenario->ejecutar($admin, 'cambiar-cola');

        $this->assertDatabaseMissing('registros_de_prioridad', ['orden_de_produccion_id' => $historica->id]);

        try {
            app(GestionRecomendacionesService::class)->aplicar(
                $admin,
                $this->porTipo(TipoRecomendacion::ReordenarCola),
                ['motivo' => 'Decisión gerencial'],
            );
            $this->fail('A stale recommendation must not be applied.');
        } catch (ValidationException) {
            $this->assertSame(EstadoRecomendacion::Vencida, $this->porTipo(TipoRecomendacion::ReordenarCola)->estado);
        }
    }
}
