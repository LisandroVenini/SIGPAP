<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ComponenteDeReceta;
use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\Operario;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\Receta;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OrdenDeProduccionControllerTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConRol(Rol $rol): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function productoFabricado(array $atributos = []): Articulo
    {
        return Articulo::factory()->create($atributos + [
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function insumo(array $atributos = []): Articulo
    {
        return Articulo::factory()->create($atributos + [
            'tipo' => TipoArticulo::MateriaPrima->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
    }

    private function recetaConComponente(Articulo $producto, Articulo $insumo, float $cantidadPorUnidad): void
    {
        $receta = Receta::factory()->create(['articulo_id' => $producto->id]);
        ComponenteDeReceta::factory()->create([
            'receta_id' => $receta->id,
            'articulo_id' => $insumo->id,
            'cantidad' => $cantidadPorUnidad,
        ]);
    }

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        // Act
        $response = $this->get('/produccion/ordenes-de-produccion');

        // Assert
        $response->assertRedirect('/login');
    }

    public function test_usuarios_without_role_are_forbidden(): void
    {
        // Arrange
        $usuario = Usuario::factory()->create();

        // Act
        $response = $this->actingAs($usuario)->get('/produccion/ordenes-de-produccion');

        // Assert
        $response->assertForbidden();
    }

    public function test_searching_an_unknown_product_returns_no_orders(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        OrdenDeProduccion::factory()->create();

        // Act
        $response = $this->actingAs($usuario)->get('/produccion/ordenes-de-produccion?buscar=SKU-INEXISTENTE');

        // Assert
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Produccion/OrdenesDeProduccion/Index')
            ->has('ordenes.data', 0)
            ->where('ordenes.total', 0));
    }

    public function test_the_index_provides_resource_selectors_as_lists(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $operario = Operario::factory()->create();
        $maquinaria = Maquinaria::factory()->create();

        // Act
        $response = $this->actingAs($usuario)->get('/produccion/ordenes-de-produccion');

        // Assert
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Produccion/OrdenesDeProduccion/Index')
            ->has('operariosDisponibles', 1)
            ->has('maquinariasDisponibles', 1)
            ->where('operariosDisponibles.0.id', $operario->id)
            ->where('maquinariasDisponibles.0.id', $maquinaria->id));
    }

    public function test_a_supervisor_can_list_ordenes(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        OrdenDeProduccion::factory()->create();

        // Act
        $response = $this->actingAs($usuario)->get('/produccion/ordenes-de-produccion');

        // Assert
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Produccion/OrdenesDeProduccion/Index')
            ->has('ordenes.data')
            ->has('filtros'));
    }

    public function test_a_supervisor_can_create_orders_in_batch(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'todas',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
            ],
        ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('ordenes_de_produccion', 1);
    }

    public function test_solo_disponibles_does_not_create_uncovered_orders(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $insumo = $this->insumo(['stock_fisico' => 0]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'solo_disponibles',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
            ],
        ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success', function (string $mensaje) use ($insumo, $producto): bool {
            return str_contains($mensaje, 'omitidas: 1')
                && str_contains($mensaje, "Omitida {$producto->descripcion}")
                && str_contains($mensaje, $insumo->descripcion);
        });
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
    }

    public function test_an_invalid_state_is_rejected_with_session_error(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->get('/produccion/ordenes-de-produccion?estado=Invalido');

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHasErrors('estado');
    }

    public function test_a_supervisor_can_update_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 1);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
        ]);

        // Act
        $response = $this->actingAs($usuario)->put("/produccion/ordenes-de-produccion/{$orden->id}", [
            'cantidad' => 25,
            'fecha_entrega' => now()->addDays(9)->toDateString(),
        ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'cantidad_requerida' => 25,
            'fecha_entrega' => now()->addDays(9)->toDateString(),
        ]);
    }

    public function test_a_supervisor_can_anular_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::Pendiente->value,
        ]);

        // Act
        $response = $this->actingAs($usuario)->post("/produccion/ordenes-de-produccion/{$orden->id}/anular", [
            'motivo' => 'Sin uso',
        ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::Anulada->value,
        ]);
    }

    public function test_a_supervisor_can_assign_resources_to_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::Pendiente->value,
        ]);
        $operario = Operario::factory()->create();
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->put("/produccion/ordenes-de-produccion/{$orden->id}/recursos", [
                'operarios' => [$operario->id],
                'maquinarias' => [$maquinaria->id],
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('orden_de_produccion_operario', [
            'orden_de_produccion_id' => $orden->id,
            'operario_id' => $operario->id,
        ]);
        $this->assertDatabaseHas('orden_de_produccion_maquinaria', [
            'orden_de_produccion_id' => $orden->id,
            'maquinaria_id' => $maquinaria->id,
        ]);
    }

    public function test_a_supervisor_can_start_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::Asignada->value,
        ]);
        $operario = Operario::factory()->create();
        $maquinaria = Maquinaria::factory()->create();
        $orden->operarios()->attach($operario);
        $orden->maquinarias()->attach($maquinaria);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/iniciar");

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
    }

    public function test_assigning_resources_in_invalid_state_returns_session_error(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->put("/produccion/ordenes-de-produccion/{$orden->id}/recursos", [
                'operarios' => [],
                'maquinarias' => [],
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHasErrors('estado');
    }

    public function test_a_supervisor_can_register_quality_control_by_part(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $corte = Etapa::factory()->create();
        $ensamble = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $corte->id, 'orden' => 1]);
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $ensamble->id, 'orden' => 2]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 8,
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/calidad", [
                'parte_diario_id' => $parte->id,
                'cantidad_rechazada' => 2,
                'motivo' => 'Defecto menor',
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('controles_de_calidad', [
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $parte->id,
            'cantidad_aprobada' => 6,
            'cantidad_rechazada' => 2,
        ]);
    }

    public function test_a_supervisor_can_register_quality_for_a_whole_stage(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $producto = $this->productoFabricado();
        $corte = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $corte->id, 'orden' => 1]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 8,
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/calidad", [
                'etapa_id' => $corte->id,
                'cantidad_rechazada' => 0,
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $this->assertDatabaseHas('controles_de_calidad', [
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'parte_diario_id' => null,
            'cantidad_aprobada' => 8,
            'cantidad_rechazada' => 0,
        ]);
    }

    public function test_a_supervisor_can_close_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $producto = $this->productoFabricado();
        $ensamble = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $ensamble->id, 'orden' => 1]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
        ]);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
            'cantidad_conformada' => 10,
        ]);
        ControlDeCalidad::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $parte->id,
            'cantidad_aprobada' => 10,
            'cantidad_rechazada' => 0,
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/cerrar", [
                'unidades_finales' => 10,
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::Cerrada->value,
            'cantidad_producida' => 10,
        ]);
    }

    public function test_a_supervisor_can_postpone_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
        $nuevaFecha = today()->addDays(7)->toDateString();

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/posponer", [
                'fecha_prevista_inicio' => $nuevaFecha,
                'liberar_reservas' => true,
                'motivo' => 'Falta personal',
            ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::Pospuesta->value,
            'fecha_prevista_inicio' => $nuevaFecha,
        ]);
    }

    public function test_a_supervisor_can_resume_an_order(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $corte = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $corte->id, 'orden' => 1]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pospuesta->value,
            'cantidad_requerida' => 10,
            'fecha_inicio' => '2026-11-01',
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/reanudar");

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);
    }

    public function test_resume_without_stock_returns_insumos_error(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $insumo = $this->insumo(['stock_fisico' => 0]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $corte = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create(['articulo_id' => $producto->id, 'etapa_id' => $corte->id, 'orden' => 1]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pospuesta->value,
            'cantidad_requerida' => 10,
            'fecha_inicio' => '2026-11-01',
        ]);

        // Act
        $response = $this->actingAs($usuario)
            ->from('/produccion/ordenes-de-produccion')
            ->post("/produccion/ordenes-de-produccion/{$orden->id}/reanudar");

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $response->assertSessionHasErrors('insumos');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'estado' => EstadoOrdenProduccion::PendientePorInsumos->value,
        ]);
    }

    public function test_a_delivery_date_before_today_is_rejected_on_creation(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 1);

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->subDay()->toDateString(),
            'modo' => 'todas',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
            ],
        ]);

        // Assert
        $response->assertSessionHasErrors('fecha_entrega');
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
    }

    public function test_an_overdue_order_can_be_edited_without_moving_its_delivery_date(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 1);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'fecha_entrega' => now()->subDays(3)->toDateString(),
        ]);

        // Act
        $response = $this->actingAs($usuario)->put("/produccion/ordenes-de-produccion/{$orden->id}", [
            'cantidad' => 12,
            'fecha_entrega' => now()->subDays(3)->toDateString(),
        ]);

        // Assert
        $response->assertRedirect('/produccion/ordenes-de-produccion');
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'id' => $orden->id,
            'cantidad_requerida' => 12,
        ]);
    }

    public function test_a_delivery_date_before_the_planning_start_is_rejected(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create([
            'fecha_inicio' => now()->addDays(10)->toDateString(),
            'fecha_fin' => now()->addDays(20)->toDateString(),
        ]);
        $producto = $this->productoFabricado();

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'todas',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
            ],
        ]);

        // Assert
        $response->assertSessionHasErrors('fecha_entrega');
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
    }

    public function test_a_delivery_date_before_the_planned_start_is_rejected_on_update(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::Pospuesta->value,
            'fecha_prevista_inicio' => now()->addDays(10)->toDateString(),
            'fecha_entrega' => now()->addDays(20)->toDateString(),
        ]);

        // Act
        $response = $this->actingAs($usuario)->put("/produccion/ordenes-de-produccion/{$orden->id}", [
            'cantidad' => 10,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
        ]);

        // Assert
        $response->assertSessionHasErrors('fecha_entrega');
    }

    public function test_a_deleted_operator_cannot_be_assigned(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $orden = OrdenDeProduccion::factory()->create(['estado' => EstadoOrdenProduccion::Asignada->value]);
        $operario = Operario::factory()->create();
        $operario->delete();

        // Act
        $response = $this->actingAs($usuario)
            ->put("/produccion/ordenes-de-produccion/{$orden->id}/recursos", [
                'operarios' => [$operario->id],
                'maquinarias' => [],
            ]);

        // Assert
        $response->assertSessionHasErrors('operarios.0');
        $this->assertDatabaseMissing('orden_de_produccion_operario', [
            'orden_de_produccion_id' => $orden->id,
            'operario_id' => $operario->id,
        ]);
    }

    public function test_a_product_without_route_sheet_is_rejected(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 1);

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'todas',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
            ],
        ]);

        // Assert
        $response->assertSessionHasErrors('lineas');
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
    }

    public function test_the_same_product_cannot_appear_twice_in_a_batch(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $producto = $this->productoFabricado();

        // Act
        $response = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'todas',
            'lineas' => [
                ['articulo_id' => $producto->id, 'cantidad' => 5],
                ['articulo_id' => $producto->id, 'cantidad' => 8],
            ],
        ]);

        // Assert
        $response->assertSessionHasErrors('lineas.1.articulo_id');
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
    }

    public function test_decimal_quantities_are_rejected_for_orders(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $producto = $this->productoFabricado();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);

        // Act
        $creacion = $this->actingAs($usuario)->post('/produccion/ordenes-de-produccion', [
            'planificacion_de_produccion_id' => $planificacion->id,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
            'modo' => 'todas',
            'lineas' => [['articulo_id' => $producto->id, 'cantidad' => 5.5]],
        ]);
        $creacion->assertSessionHasErrors('lineas.0.cantidad');
        $modificacion = $this->actingAs($usuario)->put("/produccion/ordenes-de-produccion/{$orden->id}", [
            'cantidad' => 7.5,
            'fecha_entrega' => now()->addDays(5)->toDateString(),
        ]);
        $modificacion->assertSessionHasErrors('cantidad');
        $cierre = $this->actingAs($usuario)->post("/produccion/ordenes-de-produccion/{$orden->id}/cerrar", [
            'unidades_finales' => 9.5,
        ]);
        $cierre->assertSessionHasErrors('unidades_finales');
        $calidad = $this->actingAs($usuario)->post("/produccion/ordenes-de-produccion/{$orden->id}/calidad", [
            'cantidad_rechazada' => 1.5,
        ]);
        $calidad->assertSessionHasErrors('cantidad_rechazada');

        // Assert
        $this->assertDatabaseCount('ordenes_de_produccion', 1);
    }
}
