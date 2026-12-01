<?php

namespace Tests\Feature\Modules\Demo;

use App\Modules\Demo\Escenarios\EscenarioDeDemo;
use App\Modules\Demo\Services\EscenariosDeDemoService;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Produccion\Database\Seeders\ProduccionBaseSeeder;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReinicioDeDatosSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
        config(['sigpap.demo.habilitada' => true]);

        // The panel tests do not need two months of history: the base catalog is enough.
        $this->app->bind(ReinicioDeDatosSeeder::class, fn (): ReinicioDeDatosSeeder => new class extends ReinicioDeDatosSeeder
        {
            protected function sembrarBase(): void
            {
                $this->ejecutar(app(ProduccionBaseSeeder::class));
            }
        });
        $this->app->singleton(EscenarioFalso::class);
        $this->app->tag([EscenarioFalso::class], 'demo.escenarios');
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    public function test_the_panel_does_not_exist_unless_the_demo_mode_is_enabled(): void
    {
        config(['sigpap.demo.habilitada' => false]);

        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/demo')
            ->assertNotFound();
    }

    public function test_only_the_administrator_can_use_the_panel(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/demo')
            ->assertForbidden();

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->post('/demo/reiniciar')
            ->assertForbidden();
    }

    public function test_the_administrator_sees_every_scenario_unprepared(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/demo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Demo/Index')
                ->has('escenarios', 2)
                ->where('escenarios.0.clave', 'cuello-de-botella')
                ->where('escenarios.1.clave', 'falso')
                ->where('escenarios.1.estado', 'sin_preparar')
                ->where('escenarios.1.etiqueta_de_disparo', 'Disparar el falso')
            );
    }

    public function test_the_shared_flag_tells_the_layout_to_show_the_menu_entry(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->get('/demo')
            ->assertInertia(fn (Assert $page) => $page->where('demo_disponible', true));

        $this->actingAs($this->usuarioConRol(Rol::Gerente))
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('demo_disponible', false));
    }

    public function test_preparing_resets_the_data_seeds_the_scenario_and_audits_it(): void
    {
        $admin = $this->usuarioConRol(Rol::Administrador);
        Articulo::factory()->create(['codigo_sku' => 'SOBRA-1']);

        $this->actingAs($admin)
            ->from('/demo')
            ->post('/demo/falso/preparar')
            ->assertRedirect('/demo')
            ->assertSessionHas('success', 'Escenario «Escenario falso» preparado.');

        $this->assertDatabaseMissing('articulos', ['codigo_sku' => 'SOBRA-1']);
        $this->assertDatabaseHas('articulos', ['codigo_sku' => 'PT-001']);
        $this->assertDatabaseHas('articulos', ['codigo_sku' => 'FALSO-1']);
        $this->assertDatabaseHas('usuarios', ['id' => $admin->id]);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'demo_preparar', 'usuario_id' => $admin->id]);

        $this->actingAs($admin)
            ->get('/demo')
            ->assertInertia(fn (Assert $page) => $page->where('escenarios.1.estado', 'preparado'));
    }

    public function test_the_trigger_needs_the_scenario_to_be_prepared_first(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->post('/demo/falso/disparar')
            ->assertSessionHasErrors('escenario');

        $this->assertFalse(app(EscenarioFalso::class)->disparado);
    }

    public function test_triggering_runs_the_scenario_and_marks_it_as_fired(): void
    {
        $admin = $this->usuarioConRol(Rol::Administrador);

        $this->actingAs($admin)->post('/demo/falso/preparar');
        $this->actingAs($admin)
            ->post('/demo/falso/disparar')
            ->assertSessionHas('success', 'Falso disparado.');

        $this->assertTrue(app(EscenarioFalso::class)->disparado);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'demo_disparar', 'usuario_id' => $admin->id]);

        $this->actingAs($admin)
            ->get('/demo')
            ->assertInertia(fn (Assert $page) => $page->where('escenarios.1.estado', 'disparado'));
    }

    public function test_an_unknown_scenario_is_rejected(): void
    {
        $this->actingAs($this->usuarioConRol(Rol::Administrador))
            ->post('/demo/inexistente/preparar')
            ->assertSessionHasErrors('escenario');
    }

    public function test_resetting_clears_the_prepared_state(): void
    {
        $admin = $this->usuarioConRol(Rol::Administrador);

        $this->actingAs($admin)->post('/demo/falso/preparar');
        $this->actingAs($admin)->post('/demo/reiniciar')->assertSessionHas('success');

        $this->assertDatabaseMissing('articulos', ['codigo_sku' => 'FALSO-1']);
        $this->assertSame(
            'sin_preparar',
            app(EscenariosDeDemoService::class)->panel($admin)['escenarios'][1]['estado'],
        );
    }
}

class EscenarioFalso implements EscenarioDeDemo
{
    public bool $disparado = false;

    public function clave(): string
    {
        return 'falso';
    }

    public function titulo(): string
    {
        return 'Escenario falso';
    }

    public function descripcion(): string
    {
        return 'Solo para probar el orquestador.';
    }

    public function guion(): array
    {
        return ['Paso uno'];
    }

    public function enlaces(): array
    {
        return [];
    }

    public function etiquetaDeDisparo(): ?string
    {
        return 'Disparar el falso';
    }

    public function preparar(): void
    {
        Articulo::factory()->create(['codigo_sku' => 'FALSO-1']);
    }

    public function disparar(): string
    {
        $this->disparado = true;

        return 'Falso disparado.';
    }
}
