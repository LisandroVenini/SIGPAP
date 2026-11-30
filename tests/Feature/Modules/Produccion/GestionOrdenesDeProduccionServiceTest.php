<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\EstadoReserva;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\Reserva;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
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
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionOrdenesDeProduccionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function service(): GestionOrdenesDeProduccionService
    {
        return app(GestionOrdenesDeProduccionService::class);
    }

    private function planificacion(): PlanificacionDeProduccion
    {
        return PlanificacionDeProduccion::factory()->create();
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

    public function test_creates_covered_order_as_pendiente_with_reservations(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $resultado = $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(['creadas' => 1, 'pendientes' => 0, 'omitidas' => 0, 'detalle_omitidas' => []], $resultado);
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'cantidad_requerida' => 5,
        ]);
        $orden = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->first();
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 50,
            'estado' => EstadoReserva::Vigente->value,
        ]);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'crear_orden_produccion',
            'usuario_id' => $actor->id,
        ]);
    }

    public function test_creates_uncovered_order_as_pendiente_por_insumos_without_reservations(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 0]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $resultado = $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(['creadas' => 0, 'pendientes' => 1, 'omitidas' => 0, 'detalle_omitidas' => []], $resultado);
        $this->assertDatabaseHas('ordenes_de_produccion', [
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::PendientePorInsumos->value,
        ]);
        $orden = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->first();
        $this->assertDatabaseMissing('reservas', [
            'orden_de_produccion_id' => $orden->id,
        ]);
    }

    public function test_solo_disponibles_does_not_create_uncovered_order(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 0]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $resultado = $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::SoloDisponibles,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(1, $resultado['omitidas']);
        $this->assertSame(0, $resultado['creadas']);
        $this->assertSame(0, $resultado['pendientes']);
        $this->assertDatabaseCount('ordenes_de_produccion', 0);
        $this->assertDatabaseMissing('eventos_de_auditoria', ['accion' => 'crear_orden_produccion']);
    }

    public function test_omitted_order_explains_which_supplies_are_missing(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 20]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        // Act
        $resultado = $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::SoloDisponibles,
            '127.0.0.1'
        );

        // Assert
        $this->assertCount(1, $resultado['detalle_omitidas']);
        $omitida = $resultado['detalle_omitidas'][0];
        $this->assertSame($producto->descripcion, $omitida['producto']);
        $this->assertSame(5.0, $omitida['cantidad']);
        $this->assertSame($insumo->descripcion, $omitida['faltantes'][0]['articulo']);
        $this->assertSame(30.0, $omitida['faltantes'][0]['falta']);
    }

    public function test_listing_shows_the_missing_supplies_of_orders_pending_for_them(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 20]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);

        $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );

        // Act
        $orden = $this->service()->listar()->items()[0];

        // Assert
        $this->assertSame(EstadoOrdenProduccion::PendientePorInsumos->value, $orden['estado']);
        $this->assertSame(
            [['articulo' => $insumo->descripcion, 'unidad' => $insumo->unidadDeMedida?->nombre, 'falta' => 30.0]],
            $orden['insumos_faltantes'],
        );
    }

    public function test_rejects_product_without_recipe(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->productoFabricado();

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );
    }

    public function test_blocks_anulacion_when_order_is_in_progress(): void
    {
        // Arrange
        $actor = $this->actor();
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::EnCurso->value,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->anular($actor, $orden, 'Sin uso', '127.0.0.1');
    }

    public function test_blocks_anulacion_when_order_has_started(): void
    {
        // Arrange
        $actor = $this->actor();
        $orden = OrdenDeProduccion::factory()->create([
            'estado' => EstadoOrdenProduccion::Asignada->value,
            'fecha_inicio' => '2026-11-01',
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->anular($actor, $orden, 'Sin uso', '127.0.0.1');
    }

    public function test_blocks_anulacion_when_order_has_partes(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->productoFabricado();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Asignada->value,
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        $this->service()->anular($actor, $orden, 'Sin uso', '127.0.0.1');
    }

    public function test_anulacion_releases_reservations(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);
        $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );
        $orden = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->first();

        // Act
        $this->service()->anular($actor, $orden, 'Sin uso', '127.0.0.1');

        // Assert
        $this->assertSame(EstadoOrdenProduccion::Anulada->value, $orden->refresh()->estado);
        $this->assertSame(0, Reserva::query()
            ->where('orden_de_produccion_id', $orden->id)
            ->where('estado', EstadoReserva::Vigente->value)
            ->count());
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'anular_orden_produccion',
            'usuario_id' => $actor->id,
        ]);
    }

    public function test_modificacion_recalculates_needs_and_changes_state(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 10);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'orden' => 1,
        ]);
        $this->service()->crear(
            $actor,
            $planificacion->id,
            '2026-11-15',
            [['articulo_id' => $producto->id, 'cantidad' => 5]],
            ModoDeAltaOrden::Todas,
            '127.0.0.1'
        );
        $orden = OrdenDeProduccion::query()->where('articulo_id', $producto->id)->first();

        // Act
        $this->service()->modificar($actor, $orden, 20, '2026-11-20', '127.0.0.1');

        // Assert
        $orden->refresh();
        $this->assertSame(20.0, (float) $orden->cantidad_requerida);
        $this->assertSame('2026-11-20', $orden->fecha_entrega->toDateString());
        $this->assertSame(EstadoOrdenProduccion::PendientePorInsumos->value, $orden->estado);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'modificar_orden_produccion',
            'usuario_id' => $actor->id,
        ]);
    }

    public function test_lists_assigned_resources_with_their_ids(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->productoFabricado();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
        ]);
        $operario = Operario::factory()->create(['nombre' => 'Ana', 'apellido' => 'García']);
        $maquinaria = Maquinaria::factory()->create(['nombre' => 'Lijadora orbital']);
        $orden->operarios()->attach($operario->id);
        $orden->maquinarias()->attach($maquinaria->id);

        // Act
        $fila = $this->service()->listar([])->items()[0];

        // Assert
        $this->assertSame([$operario->id], $fila['operario_ids']);
        $this->assertSame([$maquinaria->id], $fila['maquinaria_ids']);
        $this->assertSame(['García, Ana'], $fila['operarios']);
        $this->assertSame(['Lijadora orbital'], $fila['maquinarias']);
    }

    public function test_list_includes_partes_advance_and_first_stage_progress(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);

        $corte = Etapa::factory()->create(['nombre' => 'Corte']);
        $lijado = Etapa::factory()->create(['nombre' => 'Lijado']);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $corte->id,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $lijado->id,
            'orden' => 2,
        ]);

        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => 10,
        ]);

        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'fecha' => '2026-10-30',
            'cantidad_conformada' => 4,
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $lijado->id,
            'fecha' => '2026-10-31',
            'cantidad_conformada' => 3,
        ]);

        // Act
        $fila = $this->service()->listar([])->items()[0];

        // Assert
        $this->assertCount(2, $fila['partes']);
        $this->assertSame(4.0, $fila['conformado_primera_etapa']);
        $this->assertSame(30.0, $fila['avance']);
        $this->assertSame('Lijado', $fila['partes'][0]['etapa']);
        $this->assertSame('Corte', $fila['partes'][1]['etapa']);
        $this->assertSame([
            [
                'etapa_id' => $corte->id,
                'nombre' => 'Corte',
                'producida' => 4.0,
                'rechazadas' => 0.0,
                'faltante' => 6.0,
                'controlada' => false,
            ],
            [
                'etapa_id' => $lijado->id,
                'nombre' => 'Lijado',
                'producida' => 3.0,
                'rechazadas' => 0.0,
                'faltante' => 7.0,
                'controlada' => false,
            ],
        ], $fila['etapas_detalle']);
    }

    public function test_lists_quality_controls_with_their_stage_and_reason(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->productoFabricado();
        $etapa = Etapa::factory()->create(['nombre' => 'Corte']);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $etapa->id,
            'orden' => 1,
        ]);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => 10,
        ]);
        $parte = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $etapa->id,
            'cantidad_conformada' => 16,
        ]);
        $control = ControlDeCalidad::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $parte->id,
            'fecha' => '2026-11-18',
            'cantidad_aprobada' => 15,
            'cantidad_rechazada' => 1,
            'motivo_rechazo' => 'Detalle de laca en el borde.',
        ]);

        // Act
        $fila = $this->service()->listar([])->items()[0];

        // Assert
        $this->assertSame([
            [
                'id' => $control->id,
                'fecha' => '2026-11-18',
                'etapa' => 'Corte',
                'aprobada' => 15.0,
                'rechazada' => 1.0,
                'motivo' => 'Detalle de laca en el borde.',
            ],
        ], $fila['controles']);
    }

    public function test_lists_orders_with_filters_and_ordering(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $productoA = $this->productoFabricado(['descripcion' => 'Silla de pino']);
        $productoB = $this->productoFabricado(['descripcion' => 'Mesa de algarrobo']);
        OrdenDeProduccion::factory()->create([
            'articulo_id' => $productoA->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'fecha_entrega' => '2026-11-20',
        ]);
        OrdenDeProduccion::factory()->create([
            'articulo_id' => $productoB->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::PendientePorInsumos->value,
            'fecha_entrega' => '2026-11-10',
        ]);

        // Act
        $todas = $this->service()->listar([]);
        $filtradasPorEstado = $this->service()->listar([
            'estado' => EstadoOrdenProduccion::PendientePorInsumos->value,
        ]);
        $filtradasPorBusqueda = $this->service()->listar(['buscar' => 'Silla']);

        // Assert
        $this->assertSame(2, $todas->total());
        $this->assertSame($productoB->id, $todas->items()[0]['producto']['id']);
        $this->assertSame($productoA->id, $todas->items()[1]['producto']['id']);
        $this->assertSame(1, $filtradasPorEstado->total());
        $this->assertSame($productoB->id, $filtradasPorEstado->items()[0]['producto']['id']);
        $this->assertSame(1, $filtradasPorBusqueda->total());
        $this->assertSame($productoA->id, $filtradasPorBusqueda->items()[0]['producto']['id']);
    }

    public function test_closed_orders_are_listed_after_the_others_by_default(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->productoFabricado(['descripcion' => 'Silla de pino']);
        $cerrada = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Cerrada->value,
            'fecha_entrega' => '2026-11-01',
        ]);
        $pendiente = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'fecha_entrega' => '2026-11-30',
        ]);

        // Act
        $todas = $this->service()->listar([]);
        $soloCerradas = $this->service()->listar([
            'estado' => EstadoOrdenProduccion::Cerrada->value,
        ]);

        // Assert
        $this->assertSame(
            [$pendiente->id, $cerrada->id],
            array_column($todas->items(), 'id'),
        );
        $this->assertSame([$cerrada->id], array_column($soloCerradas->items(), 'id'));
    }

    public function test_list_approved_quantity_matches_closure_calculation_with_multiple_parts(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);

        $corte = Etapa::factory()->create(['nombre' => 'Corte']);
        $ensamble = Etapa::factory()->create(['nombre' => 'Ensamble']);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $corte->id,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $ensamble->id,
            'orden' => 2,
        ]);

        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => 10,
        ]);

        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'cantidad_conformada' => 10,
        ]);

        $partePrimera = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
            'fecha' => '2026-10-29',
            'cantidad_conformada' => 5,
        ]);
        $parteSegunda = ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
            'fecha' => '2026-10-30',
            'cantidad_conformada' => 5,
        ]);

        ControlDeCalidad::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $partePrimera->id,
            'fecha' => '2026-10-29',
            'cantidad_aprobada' => 4,
            'cantidad_rechazada' => 1,
        ]);
        ControlDeCalidad::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $parteSegunda->id,
            'fecha' => '2026-10-30',
            'cantidad_aprobada' => 5,
            'cantidad_rechazada' => 0,
        ]);

        // Act
        $fila = $this->service()->listar([])->items()[0];

        // Assert
        // Conformado última etapa: 10, rechazadas: 1, approved = 9.
        $this->assertSame(9.0, $fila['aprobadas_ultima_etapa']);
        $this->assertTrue($fila['tiene_control_calidad']);
    }
}
