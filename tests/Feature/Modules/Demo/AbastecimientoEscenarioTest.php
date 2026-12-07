<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Compras\Enums\EstadoSolicitudDeCotizacion;
use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\SolicitudDeCotizacion;
use App\Modules\Demo\Escenarios\AbastecimientoEscenario;
use App\Modules\Inventario\Database\Seeders\Demo\AbastecimientoDemoSeeder;
use App\Modules\Inventario\Models\Reserva;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\ProcesoMLEngine;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use App\Shared\Alertas\Models\Alerta;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AbastecimientoEscenarioTest extends TestCase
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
        ]);
    }

    private function admin(): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::Administrador->value);

        return $usuario;
    }

    /**
     * The numbers the scenario promises are the ones the model produces, so
     * the tests that depend on them run against the real Python engine and
     * are skipped where its virtualenv is not installed.
     */
    private function usarMotorReal(): void
    {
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

    private function alertasDeQuiebre(): int
    {
        return Alerta::query()->where('tipo', 'quiebre_de_stock')->count();
    }

    public function test_preparing_leaves_the_raw_material_stocked_with_a_history_and_three_suppliers(): void
    {
        app(AbastecimientoEscenario::class)->preparar($this->admin());

        $this->assertDatabaseHas('articulos', [
            'codigo_sku' => AbastecimientoDemoSeeder::SKU_DEL_INSUMO,
            'stock_fisico' => AbastecimientoDemoSeeder::STOCK_INICIAL,
        ]);
        $this->assertDatabaseCount('proveedores', 3);
        $this->assertDatabaseCount('desempenos_de_proveedor', 18);
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
        $this->assertDatabaseHas('parametros_globales', ['nombre' => 'predictivo_licitacion_automatica', 'valor' => '1']);
    }

    public function test_only_an_administrator_can_prepare_it(): void
    {
        $this->expectException(AuthorizationException::class);

        app(AbastecimientoEscenario::class)->preparar(Usuario::factory()->create());
    }

    public function test_the_simulated_answers_need_the_tender_to_be_out(): void
    {
        $escenario = app(AbastecimientoEscenario::class);
        $escenario->preparar($this->admin());

        $this->expectException(ValidationException::class);

        $escenario->ejecutar($this->admin(), 'simular-respuestas');
    }

    public function test_before_the_large_order_there_is_no_risk(): void
    {
        $this->usarMotorReal();
        app(AbastecimientoEscenario::class)->preparar($this->admin());

        $this->artisan('riesgo:evaluar')->assertSuccessful();

        $this->assertSame(0, $this->alertasDeQuiebre());
        $this->assertSame(0, SolicitudDeCotizacion::query()->where('estado', '!=', EstadoSolicitudDeCotizacion::Adjudicada->value)->count());
    }

    /**
     * The presenter launches the tender from the recommendation center, as a
     * buyer would: applying the supply recommendation sends it.
     */
    private function aplicarLaRecomendacionDePedido(): void
    {
        $recomendacion = Recomendacion::query()->delTipo(TipoRecomendacion::PedirInsumo)->sole();

        app(GestionRecomendacionesService::class)->aplicar($this->admin(), $recomendacion, [], '127.0.0.1');
    }

    public function test_the_large_order_warns_with_a_prudent_order_by_date_still_ahead(): void
    {
        $this->usarMotorReal();
        $escenario = app(AbastecimientoEscenario::class);
        $escenario->preparar($this->admin());

        $escenario->ejecutar($this->admin(), 'pedido-grande');

        $orden = OrdenDeProduccion::query()->sole();
        $reservado = (float) Reserva::query()->where('orden_de_produccion_id', $orden->id)->sum('cantidad');
        $alerta = Alerta::query()->where('tipo', 'quiebre_de_stock')->sole();
        $recomendacion = Recomendacion::query()->delTipo(TipoRecomendacion::PedirInsumo)->sole();
        $fechaPrudente = $recomendacion->evidencia['fecha_pedido_prudente'];

        $this->assertSame(900.0, $reservado);
        $this->assertSame(EstadoRecomendacion::Nueva, $recomendacion->estado);
        $this->assertSame(6.0, (float) $recomendacion->evidencia['plazo_de_entrega_p80_dias']);
        $this->assertGreaterThan(today()->toDateString(), $fechaPrudente);
        $this->assertLessThan($recomendacion->evidencia['fecha_quiebre'], $fechaPrudente);
        $this->assertStringContainsString('Pedir antes del '.today()->addDays(6)->toDateString(), $alerta->descripcion);
        $this->assertSame(0, SolicitudDeCotizacion::query()->where('estado', EstadoSolicitudDeCotizacion::Enviada->value)->count());
    }

    public function test_applying_the_supply_recommendation_sends_the_tender_to_the_three_suppliers(): void
    {
        $this->usarMotorReal();
        $escenario = app(AbastecimientoEscenario::class);
        $escenario->preparar($this->admin());
        $escenario->ejecutar($this->admin(), 'pedido-grande');

        $this->aplicarLaRecomendacionDePedido();

        $enviada = SolicitudDeCotizacion::query()
            ->where('estado', EstadoSolicitudDeCotizacion::Enviada->value)
            ->sole();

        $this->assertCount(3, $enviada->proveedores);
    }

    public function test_the_suppliers_answer_with_different_offers(): void
    {
        $this->usarMotorReal();
        $escenario = app(AbastecimientoEscenario::class);
        $escenario->preparar($this->admin());
        $escenario->ejecutar($this->admin(), 'pedido-grande');
        $this->aplicarLaRecomendacionDePedido();

        $escenario->ejecutar($this->admin(), 'simular-respuestas');

        $solicitud = SolicitudDeCotizacion::query()
            ->where('estado', EstadoSolicitudDeCotizacion::Enviada->value)
            ->sole();
        $cotizaciones = Cotizacion::query()->where('solicitud_de_cotizacion_id', $solicitud->id)->with('lineas')->get();

        $this->assertCount(3, $cotizaciones);
        $this->assertCount(3, $cotizaciones->flatMap->lineas->pluck('precio_unitario')->unique());
    }
}
