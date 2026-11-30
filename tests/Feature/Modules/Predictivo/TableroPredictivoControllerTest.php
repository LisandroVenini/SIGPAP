<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use App\Shared\Alertas\Models\Alerta;
use Database\Factories\RecomendacionFactory;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TableroPredictivoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    private function orden(array $atributos = []): OrdenDeProduccion
    {
        $producto = Articulo::factory()->create();

        return OrdenDeProduccion::factory()->create($atributos + [
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => 10,
            'fecha_entrega' => now()->addDays(20)->toDateString(),
        ]);
    }

    public function test_a_gerente_sees_the_board(): void
    {
        $this->orden();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Predictivo/Tablero/Index')
                ->has('cronograma.filas', 1)
                ->has('kpis.ordenes_activas')
                ->has('alertas')
                ->where('sinDatos', false)
                ->where('calendarioConfigurado', false)
            );
    }

    public function test_the_reordering_summary_loads_as_a_deferred_prop(): void
    {
        $this->orden();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('reordenamientos')
                ->loadDeferredProps(fn (Assert $diferidas) => $diferidas
                    ->has('reordenamientos.cantidad')
                    ->has('reordenamientos.dias_recuperables')
                )
            );
    }

    public function test_the_reordering_summary_counts_the_pending_recommendations(): void
    {
        $this->seed(ParametroGlobalSeeder::class);
        RecomendacionFactory::new()->create(['impacto_dias' => 2]);
        RecomendacionFactory::new()->create(['impacto_dias' => 1]);
        RecomendacionFactory::new()->tipo(TipoRecomendacion::VeredictoPedido)->create();
        Cache::put('recomendaciones.ultima_generacion', now()->getTimestamp());

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $diferidas) => $diferidas
                    ->where('reordenamientos.cantidad', 2)
                    ->where('reordenamientos.dias_recuperables', 3)
                )
            );
    }

    public function test_a_user_without_the_permission_gets_forbidden(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->get('/predictivo/tablero')
            ->assertForbidden();
    }

    public function test_the_empty_state_is_flagged_when_there_are_no_orders(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sinDatos', true)
                ->has('cronograma.filas', 0)
            );
    }

    public function test_it_lists_the_open_bottleneck_alerts(): void
    {
        $orden = $this->orden();

        $alerta = Alerta::query()->create([
            'tipo' => 'cuello_de_botella_predictivo',
            'severidad' => 'Atencion',
            'origen_tipo' => 'condicion',
            'fecha' => now(),
            'descripcion' => 'La orden se proyecta con atraso.',
            'orden_de_produccion_id' => $orden->id,
        ]);
        $alerta->roles()->sync([Role::findByName(Rol::Gerente->value, 'web')->id]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('alertas', 1)
                ->where('alertas.0.descripcion', 'La orden se proyecta con atraso.')
            );
    }

    public function test_the_risk_filter_keeps_only_conflicting_orders(): void
    {
        $producto = Articulo::factory()->create();
        $etapa = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $etapa->id,
            'tiempo_por_unidad' => 60,
            'orden' => 1,
        ]);

        $this->orden([
            'articulo_id' => $producto->id,
            'fecha_entrega' => now()->subDays(5)->toDateString(),
        ]);
        $this->orden([
            'articulo_id' => $producto->id,
            'fecha_entrega' => now()->addDays(20)->toDateString(),
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero?solo_riesgo=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('cronograma.filas', 1)
                ->where('kpis.ordenes_activas', 1)
                ->where('kpis.en_riesgo', 1)
            );
    }

    private function alertaDeQuiebre(Articulo $articulo): void
    {
        $alerta = Alerta::query()->create([
            'tipo' => 'quiebre_de_stock',
            'severidad' => 'Critica',
            'origen_tipo' => 'condicion',
            'fecha' => now(),
            'descripcion' => 'Tabla de pino se agota.',
            'contexto' => [
                'articulo' => 'Tabla de pino',
                'disponible' => 80,
                'minimo' => 20,
                'dias_hasta_quiebre' => 16,
                'fecha_limite_pedido' => '2026-11-30',
                'fecha_quiebre' => '2026-12-10',
                'riesgo' => 'alto',
                'cantidad_sugerida' => 120,
                'articulo_id' => $articulo->id,
            ],
            'articulo_id' => $articulo->id,
        ]);
        $alerta->roles()->sync([
            Role::findByName(Rol::Gerente->value, 'web')->id,
            Role::findByName(Rol::Administrador->value, 'web')->id,
        ]);
    }

    public function test_it_lists_the_supply_risk_from_the_open_alerts(): void
    {
        $articulo = Articulo::factory()->create(['descripcion' => 'Tabla de pino']);
        $this->alertaDeQuiebre($articulo);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('abastecimiento', 1)
                ->where('abastecimiento.0.fecha_limite_pedido', '2026-11-30')
                ->where('abastecimiento.0.fecha_quiebre', '2026-12-10')
                ->where('abastecimiento.0.riesgo', 'alto')
                ->where('abastecimiento.0.cantidad_sugerida', 120)
                ->where('abastecimiento.0.recomendacion', null)
            );
    }

    public function test_the_supply_row_carries_the_order_by_recommendation_and_who_can_decide(): void
    {
        $articulo = Articulo::factory()->create(['descripcion' => 'Tabla de pino']);
        $this->alertaDeQuiebre($articulo);
        $recomendacion = RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create([
            'articulo_id' => $articulo->id,
            'evidencia' => ['fecha_pedido_prudente' => '2026-11-26'],
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertInertia(fn (Assert $page) => $page
                ->where('abastecimiento.0.recomendacion.id', $recomendacion->id)
                ->where('abastecimiento.0.recomendacion.fecha_pedido_prudente', '2026-11-26')
                ->where('abastecimiento.0.recomendacion.puede_decidir', false)
            );

        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/predictivo/tablero')
            ->assertInertia(fn (Assert $page) => $page
                ->where('abastecimiento.0.recomendacion.puede_decidir', true)
            );
    }

    public function test_the_board_reports_the_configured_calendar(): void
    {
        $this->seed(ParametroGlobalSeeder::class);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/tablero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('calendarioConfigurado', true));
    }
}
