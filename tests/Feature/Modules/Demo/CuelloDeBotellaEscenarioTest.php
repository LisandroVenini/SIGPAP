<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Demo\Escenarios\CuelloDeBotellaEscenario;
use App\Modules\Inventario\Database\Seeders\InventarioHistorialSeeder;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\ProcesoMLEngine;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\Usuario;
use App\Shared\Alertas\Models\Alerta;
use Carbon\CarbonImmutable;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CuelloDeBotellaEscenarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday: the previous four working days are Thursday to Tuesday.
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-18 09:00:00'));

        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            ParametroGlobalSeeder::class,
            ReglaDeAlertaSeeder::class,
            ProduccionBaseSeeder::class,
            InventarioHistorialSeeder::class,
        ]);
    }

    private function admin(): Usuario
    {
        return Usuario::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * The numbers the scenario promises are the ones the model produces, so
     * those tests run against the real Python engine and are skipped where
     * its virtualenv is not installed.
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

    /**
     * @return array<string, mixed>
     */
    private function filaDeLaOrden(): array
    {
        return collect(app(GestionCronogramaService::class)->proyectar()['filas'])->sole();
    }

    public function test_preparing_leaves_one_order_in_progress_with_its_previous_parts(): void
    {
        app(CuelloDeBotellaEscenario::class)->preparar($this->admin());

        $orden = OrdenDeProduccion::query()->sole();

        $this->assertSame(EstadoOrdenProduccion::EnCurso->value, $orden->estado);
        $this->assertSame(4, ParteDiario::query()->where('orden_de_produccion_id', $orden->id)->count());
        $this->assertNotNull($orden->fecha_entrega);
        $this->assertDatabaseCount('lineas_base_de_cronograma', 2);
    }

    public function test_the_trigger_needs_a_prepared_order(): void
    {
        $this->expectException(ModelNotFoundException::class);

        app(CuelloDeBotellaEscenario::class)->ejecutar($this->admin(), 'parte-flojo');
    }

    public function test_before_the_trigger_the_order_meets_its_delivery_date(): void
    {
        $this->usarMotorReal();

        app(CuelloDeBotellaEscenario::class)->preparar($this->admin());

        $this->assertFalse($this->filaDeLaOrden()['conflicto_entrega']);
        $this->assertSame(0, Alerta::query()->where('tipo', 'cuello_de_botella_predictivo')->count());
    }

    public function test_the_weak_part_pushes_the_projection_past_the_delivery_date_and_warns(): void
    {
        $this->usarMotorReal();
        $escenario = app(CuelloDeBotellaEscenario::class);
        $escenario->preparar($this->admin());

        $mensaje = $escenario->ejecutar($this->admin(), 'parte-flojo');

        $this->assertTrue($this->filaDeLaOrden()['conflicto_entrega']);
        $this->assertSame(1, Alerta::query()->where('tipo', 'cuello_de_botella_predictivo')->count());
        $this->assertStringContainsString('18/11', $mensaje);
    }
}
