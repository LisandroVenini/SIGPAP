<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Models\EscenarioDeSimulacion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SimuladorControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    private function productoConRuta(): Articulo
    {
        $producto = Articulo::factory()->create([
            'descripcion' => 'Mesa de pino',
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);

        $etapa = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $etapa->id,
            'tiempo_por_unidad' => 480,
            'orden' => 1,
        ]);

        return $producto;
    }

    public function test_a_gerente_sees_the_simulator(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/simulador')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Predictivo/Simulador/Index')
                ->has('productos')
                ->where('resultado', null)
            );
    }

    private function colaConUnaOrdenAjustada(): void
    {
        $producto = $this->productoConRuta();

        foreach ([[1, 2, '2026-12-30'], [2, 1, '2026-11-03']] as [$prioridad, $cantidad, $entrega]) {
            OrdenDeProduccion::factory()->create([
                'articulo_id' => $producto->id,
                'estado' => 'Pendiente de asignación',
                'cantidad_requerida' => $cantidad,
                'fecha_entrega' => $entrega,
                'prioridad_actual' => $prioridad,
            ]);
        }
    }

    public function test_it_offers_the_queue_reorderings_and_who_can_apply_them(): void
    {
        $this->seed(ParametroGlobalSeeder::class);
        $this->colaConUnaOrdenAjustada();

        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/predictivo/simulador')
            ->assertInertia(fn (Assert $page) => $page
                ->has('reordenamientos', 1)
                ->where('reordenamientos.0.puede_decidir', true)
                ->where('reordenamientos.0.evidencia.posicion_sugerida', 1)
            );

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/simulador')
            ->assertInertia(fn (Assert $page) => $page
                ->has('reordenamientos', 1)
                ->where('reordenamientos.0.puede_decidir', false)
            );
    }

    public function test_it_offers_no_reordering_when_the_queue_is_fine(): void
    {
        $this->seed(ParametroGlobalSeeder::class);
        $producto = $this->productoConRuta();
        OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => 1,
            'fecha_entrega' => '2026-12-30',
            'prioridad_actual' => 1,
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/predictivo/simulador')
            ->assertInertia(fn (Assert $page) => $page->has('reordenamientos', 0));
    }

    public function test_a_user_without_the_permission_gets_forbidden(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->get('/predictivo/simulador')
            ->assertForbidden();
    }

    public function test_it_simulates_and_persists_the_scenario(): void
    {
        $producto = $this->productoConRuta();
        OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/predictivo/simulador', [
                'articulo_id' => $producto->id,
                'cantidad' => 1,
                'fecha_limite' => '2026-11-05',
            ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Predictivo/Simulador/Index')
                ->where('resultado.viable', true)
                ->where('resultado.impacto_proyectado', 1)
                ->has('resultado.retrasos', 1)
            );

        $this->assertSame(1, EscenarioDeSimulacion::query()->count());
    }

    public function test_the_result_includes_the_verdict_and_keeps_the_recommendation(): void
    {
        $this->seed(ParametroGlobalSeeder::class);
        $producto = $this->productoConRuta();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/predictivo/simulador', [
                'articulo_id' => $producto->id,
                'cantidad' => 1,
                'fecha_limite' => '2026-11-05',
            ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('veredicto.veredicto', 'aceptar')
                ->where('veredicto.posicion_evaluada', 1)
                ->where('veredicto.recomendacion_id', fn ($id) => is_int($id))
            );

        $this->assertDatabaseHas('recomendaciones', ['tipo' => 'veredicto_pedido', 'estado' => 'nueva']);
    }

    public function test_before_simulating_there_is_no_verdict(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/simulador')
            ->assertInertia(fn (Assert $page) => $page->where('veredicto', null));
    }

    public function test_it_simulates_at_the_chosen_queue_position(): void
    {
        $producto = $this->productoConRuta();
        $existente = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/predictivo/simulador', [
                'articulo_id' => $producto->id,
                'cantidad' => 1,
                'fecha_limite' => '2026-11-05',
                'posicion' => 2,
            ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('resultado.pedido.posicion', 2)
                ->has('resultado.retrasos', 0)
                ->where('cola.0.orden_id', $existente->id)
            );
    }

    public function test_it_rejects_an_article_that_is_not_a_manufactured_finished_product(): void
    {
        $insumo = Articulo::factory()->create(['tipo' => TipoArticulo::MateriaPrima->value]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->from('/predictivo/simulador')
            ->post('/predictivo/simulador', [
                'articulo_id' => $insumo->id,
                'cantidad' => 1,
                'fecha_limite' => '2026-11-05',
            ])
            ->assertRedirect('/predictivo/simulador')
            ->assertSessionHasErrors('articulo_id');
    }

    public function test_a_decimal_quantity_is_rejected_by_the_simulator(): void
    {
        // Arrange
        $producto = $this->productoConRuta();

        // Act
        $response = $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/predictivo/simulador', [
                'articulo_id' => $producto->id,
                'cantidad' => 2.5,
                'fecha_limite' => now()->addDays(10)->toDateString(),
            ]);

        // Assert
        $response->assertSessionHasErrors('cantidad');
        $this->assertSame(0, EscenarioDeSimulacion::query()->count());
    }
}
