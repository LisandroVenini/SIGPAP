<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Factories\RecomendacionFactory;
use Database\Seeders\ParametroGlobalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecomendacionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class, ParametroGlobalSeeder::class]);
        // The page regenerates stale data; mark it fresh so the factory rows stay as they are.
        Cache::put('recomendaciones.ultima_generacion', now()->getTimestamp());
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $this->get('/predictivo/recomendaciones')->assertRedirect('/login');
    }

    public function test_a_user_without_related_permissions_gets_a_403(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::EncargadoStock))
            ->get('/predictivo/recomendaciones')
            ->assertForbidden();
    }

    public function test_a_gerente_sees_every_type_but_cannot_decide_the_supply_one(): void
    {
        RecomendacionFactory::new()->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::VeredictoPedido)->create();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Predictivo/Recomendaciones/Index')
                ->has('recomendaciones', 3)
                ->has('tipos', 3)
                ->where('contadores.nuevas', 3)
                ->where('recomendaciones', fn ($filas) => collect($filas)
                    ->mapWithKeys(fn ($fila) => [$fila['tipo'] => $fila['puede_decidir']])
                    ->all() == ['reordenar_cola' => true, 'pedir_insumo' => false, 'veredicto_pedido' => true]));
    }

    public function test_the_menu_counter_only_counts_the_new_ones_the_user_can_see(): void
    {
        RecomendacionFactory::new()->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::VeredictoPedido)->vencida()->create();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page->where('recomendaciones_nuevas', 2));

        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('recomendaciones_nuevas', 1));

        $this->actingAs($this->usuarioConRol(Rol::EncargadoStock))
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('recomendaciones_nuevas', 0));
    }

    public function test_a_supervisor_only_sees_the_queue_recommendations(): void
    {
        RecomendacionFactory::new()->create();
        RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create();

        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page
                ->has('recomendaciones', 1)
                ->where('recomendaciones.0.tipo', 'reordenar_cola')
                ->where('recomendaciones.0.puede_decidir', true)
                ->where('recomendaciones.0.motivos_al_aplicar', fn ($motivos) => count($motivos) > 0)
                ->has('tipos', 1));
    }

    public function test_it_shows_new_ones_by_default_and_filters_by_state_type_and_urgency(): void
    {
        RecomendacionFactory::new()->create(['urgencia' => 'alta']);
        RecomendacionFactory::new()->create(['urgencia' => 'baja']);
        RecomendacionFactory::new()->vencida()->create();
        $gerente = $this->usuarioConRol(Rol::Gerente);

        $this->actingAs($gerente)->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page->has('recomendaciones', 2));
        $this->actingAs($gerente)->get('/predictivo/recomendaciones?estado=')
            ->assertInertia(fn (Assert $page) => $page->has('recomendaciones', 3));
        $this->actingAs($gerente)->get('/predictivo/recomendaciones?urgencia=alta')
            ->assertInertia(fn (Assert $page) => $page->has('recomendaciones', 1));
        $this->actingAs($gerente)->get('/predictivo/recomendaciones?tipo=pedir_insumo')
            ->assertInertia(fn (Assert $page) => $page->has('recomendaciones', 0));
    }

    public function test_it_sorts_by_urgency_and_then_by_impact(): void
    {
        RecomendacionFactory::new()->create(['clave' => 'baja', 'urgencia' => 'baja', 'impacto_dias' => 9]);
        RecomendacionFactory::new()->create(['clave' => 'alta-chica', 'urgencia' => 'alta', 'impacto_dias' => 1]);
        RecomendacionFactory::new()->create(['clave' => 'alta-grande', 'urgencia' => 'alta', 'impacto_dias' => 5]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page
                ->where('recomendaciones.0.impacto_dias', 5)
                ->where('recomendaciones.1.impacto_dias', 1)
                ->where('recomendaciones.2.urgencia', 'baja'));
    }

    public function test_the_counters_add_up_the_accepted_impact_and_the_week_decisions(): void
    {
        RecomendacionFactory::new()->create();
        RecomendacionFactory::new()->create(['estado' => 'aceptada', 'impacto_dias' => 4, 'decidida_en' => now()]);
        RecomendacionFactory::new()->create(['estado' => 'aceptada', 'impacto_dias' => 2, 'decidida_en' => now()->subMonth()]);
        RecomendacionFactory::new()->create(['estado' => 'descartada', 'decidida_en' => now()]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones')
            ->assertInertia(fn (Assert $page) => $page
                ->where('contadores.nuevas', 1)
                ->where('contadores.aceptadas_semana', 1)
                ->where('contadores.descartadas_semana', 1)
                ->where('contadores.dias_evitados', 6));
    }

    public function test_an_accepted_urgent_order_links_to_the_prefilled_order_form(): void
    {
        RecomendacionFactory::new()->tipo(TipoRecomendacion::VeredictoPedido)->create([
            'estado' => 'aceptada',
            'decidida_en' => now(),
            'accion' => ['articulo_id' => 7, 'cantidad' => 3, 'fecha_entrega' => '2026-12-10'],
        ]);
        RecomendacionFactory::new()->tipo(TipoRecomendacion::VeredictoPedido)->create([
            'accion' => ['articulo_id' => 7, 'cantidad' => 3, 'fecha_entrega' => '2026-12-10'],
        ]);

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones?estado=')
            ->assertInertia(fn (Assert $page) => $page
                ->where('recomendaciones', fn ($filas) => collect($filas)->pluck('enlace.url')->filter()->values()->all() === [
                    '/produccion/ordenes-de-produccion?nueva=1&articulo_id=7&cantidad=3&fecha_entrega=2026-12-10',
                ]));
    }

    public function test_an_invalid_filter_is_rejected(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/predictivo/recomendaciones?urgencia=inventada')
            ->assertSessionHasErrors('urgencia');
    }

    public function test_a_user_who_cannot_decide_the_type_gets_a_403_on_apply_and_discard(): void
    {
        $recomendacion = RecomendacionFactory::new()->tipo(TipoRecomendacion::PedirInsumo)->create();
        $gerente = $this->usuarioConRol(Rol::Gerente);

        $this->actingAs($gerente)->post("/predictivo/recomendaciones/{$recomendacion->id}/aplicar")->assertForbidden();
        $this->actingAs($gerente)->post("/predictivo/recomendaciones/{$recomendacion->id}/descartar")->assertForbidden();
        $this->assertSame(EstadoRecomendacion::Nueva, $recomendacion->fresh()->estado);
    }

    public function test_a_supervisor_discards_with_a_reason(): void
    {
        $recomendacion = RecomendacionFactory::new()->create();

        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->post("/predictivo/recomendaciones/{$recomendacion->id}/descartar", [
                'motivo' => 'Ya resuelto',
                'detalle' => 'Se adelantó a mano',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $recomendacion->refresh();
        $this->assertSame(EstadoRecomendacion::Descartada, $recomendacion->estado);
        $this->assertSame('Ya resuelto', $recomendacion->motivo_descarte);
    }

    public function test_discarding_with_an_unknown_reason_is_rejected(): void
    {
        $recomendacion = RecomendacionFactory::new()->create();

        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->post("/predictivo/recomendaciones/{$recomendacion->id}/descartar", ['motivo' => 'inventado'])
            ->assertSessionHasErrors('motivo');
    }

    public function test_applying_a_type_without_applier_returns_a_validation_error(): void
    {
        $recomendacion = RecomendacionFactory::new()->create();

        $this->actingAs($this->usuarioConRol(Rol::SupervisorProduccion))
            ->post("/predictivo/recomendaciones/{$recomendacion->id}/aplicar")
            ->assertSessionHasErrors('recomendacion');
    }

    public function test_it_recalculates_on_demand(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/predictivo/recomendaciones/recalcular')
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_a_user_without_access_cannot_recalculate(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::EncargadoStock))
            ->post('/predictivo/recomendaciones/recalcular')
            ->assertForbidden();

        $this->assertSame(0, Recomendacion::query()->count());
    }
}
