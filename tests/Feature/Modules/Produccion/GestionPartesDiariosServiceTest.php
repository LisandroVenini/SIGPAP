<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\EstadoReserva;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\Reserva;
use App\Modules\Inventario\Services\GestionReservasService;
use App\Modules\Produccion\Enums\EstadoMaquinaria;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Jobs\RecalcularTiempoProduccionJob;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\ComponenteDeReceta;
use App\Modules\Produccion\Models\ControlDeCalidad;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Maquinaria;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\Receta;
use App\Modules\Produccion\Services\GestionPartesDiariosService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Factories\PlanDeMantenimientoFactory;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionPartesDiariosServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Machine that can carry out every stage created by the route sheet helper.
     */
    private ?Maquinaria $maquinaria = null;

    protected function setUp(): void
    {
        parent::setUp();

        // The predictive recalculation is a side effect of registering a part.
        Queue::fake();
    }

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function service(): GestionPartesDiariosService
    {
        return app(GestionPartesDiariosService::class);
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

    /**
     * @return array{Etapa, Etapa}
     */
    private function hojaDeRutaDeDosEtapas(Articulo $producto): array
    {
        $corte = Etapa::factory()->create();
        $ensamble = Etapa::factory()->create();

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $corte->id,
            'tiempo_por_unidad' => 10,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $ensamble->id,
            'tiempo_por_unidad' => 20,
            'orden' => 2,
        ]);

        $this->maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
        ]);
        $this->maquinaria->etapas()->attach([$corte->id, $ensamble->id]);

        return [$corte, $ensamble];
    }

    private function ordenEnCurso(Articulo $producto): OrdenDeProduccion
    {
        $planificacion = PlanificacionDeProduccion::factory()->create();

        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
            'cantidad_producida' => 0,
        ]);

        if ($this->maquinaria !== null) {
            $orden->maquinarias()->attach($this->maquinaria->id);
        }

        return $orden;
    }

    public function test_registers_parte_in_first_stage_and_consumes_insulation(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act
        $parte = $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $this->maquinaria->id,
            '2026-11-01',
            6,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame($orden->id, $parte->orden_de_produccion_id);
        $this->assertSame($corte->id, $parte->etapa_id);
        $this->assertSame(6.0, (float) $parte->cantidad_conformada);
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 12,
            'estado' => EstadoReserva::Consumida->value,
        ]);
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 8,
            'estado' => EstadoReserva::Vigente->value,
        ]);
        $this->assertSame(88.0, (float) $insumo->refresh()->stock_fisico);
        $this->assertDatabaseHas('movimientos_de_stock', [
            'articulo_id' => $insumo->id,
            'orden_de_produccion_id' => $orden->id,
            'tipo' => 'Consumo',
            'cantidad' => -12.0,
        ]);
    }

    public function test_registers_parte_in_later_stage_without_consuming(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte, $ensamble] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Stage one is loaded directly so the flow is satisfied without consuming.
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'maquinaria_id' => null,
            'fecha' => '2026-10-31',
            'cantidad_conformada' => 5,
        ]);

        // Act
        $parte = $this->service()->registrar(
            $actor,
            $orden,
            $ensamble->id,
            $this->maquinaria->id,
            '2026-11-01',
            5,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(5.0, (float) $parte->cantidad_conformada);
        $this->assertDatabaseCount('reservas', 1);
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 20,
            'estado' => EstadoReserva::Vigente->value,
        ]);
        $this->assertSame(100.0, (float) $insumo->refresh()->stock_fisico);
        $this->assertDatabaseCount('movimientos_de_stock', 0);
    }

    public function test_accumulates_quantity_on_same_day_and_consumes_only_the_delta(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $this->maquinaria->id,
            '2026-11-01',
            4,
            null,
            '127.0.0.1'
        );

        // Act
        $parte = $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $this->maquinaria->id,
            '2026-11-01',
            3,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(7.0, (float) $parte->cantidad_conformada);
        $this->assertDatabaseCount('partes_diarios', 1);
        $this->assertSame(14.0, (float) Reserva::query()
            ->where('orden_de_produccion_id', $orden->id)
            ->where('articulo_id', $insumo->id)
            ->where('estado', EstadoReserva::Consumida->value)
            ->sum('cantidad'));
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 6,
            'estado' => EstadoReserva::Vigente->value,
        ]);
    }

    public function test_increments_machine_wear_by_declared_quantity(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
            'desgaste_acumulado' => 12.5,
        ]);
        $maquinaria->etapas()->attach($corte->id);
        $orden->maquinarias()->attach($maquinaria->id);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $maquinaria->id,
            '2026-11-01',
            6,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(18.5, (float) $maquinaria->refresh()->desgaste_acumulado);
    }

    public function test_rejects_quantity_exceeding_remaining_for_stage(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act / Assert
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $corte->id,
                $this->maquinaria->id,
                '2026-11-01',
                11,
                null,
                '127.0.0.1'
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cantidad', $e->errors());
            $this->assertStringContainsString('10', $e->errors()['cantidad'][0]);
        }
    }

    public function test_rejects_stage_outside_route_sheet(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $etapaExterna = Etapa::factory()->create();
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act / Assert
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $etapaExterna->id,
                $this->maquinaria->id,
                '2026-11-01',
                1,
                null,
                '127.0.0.1'
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('etapa', $e->errors());
        }
    }

    public function test_rejects_machine_not_assigned_to_order(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
        ]);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act / Assert
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $corte->id,
                $maquinaria->id,
                '2026-11-01',
                1,
                null,
                '127.0.0.1'
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('maquinaria', $e->errors());
        }
    }

    public function test_ceiling_includes_rejected_units_to_replace_them(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 24]);

        $parte = $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $this->maquinaria->id,
            '2026-11-01',
            8,
            null,
            '127.0.0.1'
        );

        ControlDeCalidad::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'parte_diario_id' => $parte->id,
            'cantidad_aprobada' => 6,
            'cantidad_rechazada' => 2,
            'motivo_rechazo' => 'Defecto leve',
        ]);

        // Act
        $parte = $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $this->maquinaria->id,
            '2026-11-02',
            4,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(4.0, (float) $parte->cantidad_conformada);
    }

    public function test_rejects_order_not_in_progress(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => EstadoOrdenProduccion::Pendiente->value,
            'cantidad_requerida' => 10,
        ]);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act / Assert
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $corte->id,
                $this->maquinaria->id,
                '2026-11-01',
                1,
                null,
                '127.0.0.1'
            );
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('estado', $e->errors());
        }
    }

    public function test_dispatches_the_predictive_recalculation_after_registering_a_part(): void
    {
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);

        $this->service()->registrar($actor, $orden, $corte->id, $this->maquinaria->id, '2026-11-10', 5.0, null);

        Queue::assertPushed(RecalcularTiempoProduccionJob::class, function (RecalcularTiempoProduccionJob $job) use ($orden, $corte): bool {
            return $job->ordenDeProduccionId === $orden->id
                && $job->etapaId === $corte->id
                && $job->fechaAvance === '2026-11-10';
        });
    }

    public function test_management_permission_check_returns_true_for_supervisor(): void
    {
        // Arrange
        $actor = $this->actor();

        // Act / Assert
        $this->assertTrue($this->service()->puedeGestionar($actor));
    }

    public function test_automatically_blocks_machine_when_wear_reaches_threshold(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 1000,
            'cantidad_producida' => 0,
        ]);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
            'desgaste_acumulado' => 400,
        ]);
        $maquinaria->etapas()->attach($corte->id);
        $orden->maquinarias()->attach($maquinaria->id);
        PlanDeMantenimientoFactory::new()->create([
            'maquinaria_id' => $maquinaria->id,
            'umbral_uso' => 1000,
        ]);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $maquinaria->id,
            '2026-11-01',
            600,
            null,
            '127.0.0.1'
        );

        // Assert
        $maquinaria->refresh();
        $this->assertSame(EstadoMaquinaria::Bloqueada->value, $maquinaria->estado_operativo);
        $this->assertDatabaseHas('eventos_de_auditoria', [
            'accion' => 'bloquear_maquinaria_por_uso',
            'usuario_id' => $actor->id,
        ]);
    }

    public function test_does_not_block_machine_when_wear_stays_below_threshold(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 1000,
            'cantidad_producida' => 0,
        ]);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
            'desgaste_acumulado' => 100,
        ]);
        $maquinaria->etapas()->attach($corte->id);
        $orden->maquinarias()->attach($maquinaria->id);
        PlanDeMantenimientoFactory::new()->create([
            'maquinaria_id' => $maquinaria->id,
            'umbral_uso' => 1000,
        ]);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $maquinaria->id,
            '2026-11-01',
            100,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(EstadoMaquinaria::Disponible->value, $maquinaria->refresh()->estado_operativo);
    }

    public function test_does_not_block_machine_without_plan(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $planificacion = PlanificacionDeProduccion::factory()->create();
        $orden = OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 5000,
            'cantidad_producida' => 0,
        ]);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
            'desgaste_acumulado' => 0,
        ]);
        $maquinaria->etapas()->attach($corte->id);
        $orden->maquinarias()->attach($maquinaria->id);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $corte->id,
            $maquinaria->id,
            '2026-11-01',
            5000,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertSame(EstadoMaquinaria::Disponible->value, $maquinaria->refresh()->estado_operativo);
    }

    public function test_consumption_happens_on_the_stage_with_order_one(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);

        $primera = Etapa::factory()->create();
        $segunda = Etapa::factory()->create();
        // The first stage is intentionally created with a higher id but order 1.
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $primera->id,
            'tiempo_por_unidad' => 10,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $segunda->id,
            'tiempo_por_unidad' => 20,
            'orden' => 2,
        ]);

        $this->maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::Disponible->value,
        ]);
        $this->maquinaria->etapas()->attach([$primera->id, $segunda->id]);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);

        // Act
        $this->service()->registrar(
            $actor,
            $orden,
            $primera->id,
            $this->maquinaria->id,
            '2026-11-01',
            6,
            null,
            '127.0.0.1'
        );

        // Assert
        $this->assertDatabaseHas('reservas', [
            'orden_de_produccion_id' => $orden->id,
            'articulo_id' => $insumo->id,
            'cantidad' => 12,
            'estado' => EstadoReserva::Consumida->value,
        ]);
    }

    public function test_rejects_a_later_stage_beyond_the_previous_conformed_quantity(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        [$corte, $ensamble] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'maquinaria_id' => null,
            'fecha' => '2026-10-31',
            'cantidad_conformada' => 3,
        ]);

        // Act
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $ensamble->id,
                $this->maquinaria->id,
                '2026-11-01',
                5,
                null,
                '127.0.0.1'
            );
            $this->fail('Se esperaba una excepción de validación por falta de unidades de la etapa anterior.');
        } catch (ValidationException $excepcion) {
            // Assert
            $this->assertArrayHasKey('etapa', $excepcion->errors());
        }

        $this->assertDatabaseMissing('partes_diarios', [
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $ensamble->id,
        ]);
    }

    public function test_rejects_a_part_with_a_machine_that_is_not_available(): void
    {
        // Arrange
        $actor = $this->actor();
        $insumo = $this->insumo(['stock_fisico' => 100]);
        $producto = $this->productoFabricado();
        $this->recetaConComponente($producto, $insumo, 2);
        $etapa = Etapa::factory()->create();
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $etapa->id,
            'orden' => 1,
        ]);
        $orden = $this->ordenEnCurso($producto);
        app(GestionReservasService::class)->reservar($orden->id, [$insumo->id => 20]);
        $maquinaria = Maquinaria::factory()->create([
            'estado_operativo' => EstadoMaquinaria::EnMantenimiento->value,
        ]);
        $orden->maquinarias()->attach($maquinaria->id);

        // Act
        try {
            $this->service()->registrar(
                $actor,
                $orden,
                $etapa->id,
                $maquinaria->id,
                now()->toDateString(),
                2,
                null,
                '127.0.0.1'
            );
            $this->fail('Se esperaba una excepción por máquina no disponible.');
        } catch (ValidationException $excepcion) {
            // Assert
            $this->assertArrayHasKey('maquinaria', $excepcion->errors());
        }

        $this->assertDatabaseMissing('partes_diarios', [
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $etapa->id,
        ]);
    }

    public function test_rejects_a_stage_without_machinery_assigned_to_the_order(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $orden->maquinarias()->detach();

        // Act / Assert
        try {
            $this->service()->registrar($actor, $orden, $corte->id, $this->maquinaria->id, '2026-11-01', 1, null, '127.0.0.1');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('no tiene maquinaria', $e->errors()['maquinaria'][0]);
        }

        $this->assertDatabaseCount('partes_diarios', 0);
    }

    public function test_rejects_a_part_without_choosing_the_machine(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);

        // Act / Assert
        try {
            $this->service()->registrar($actor, $orden, $corte->id, null, '2026-11-01', 1, null, '127.0.0.1');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('maquinaria', $e->errors());
        }
    }

    public function test_rejects_a_machine_that_does_not_belong_to_the_stage(): void
    {
        // Arrange
        $actor = $this->actor();
        $producto = $this->productoFabricado();
        [$corte] = $this->hojaDeRutaDeDosEtapas($producto);
        $orden = $this->ordenEnCurso($producto);
        $otra = Maquinaria::factory()->create(['estado_operativo' => EstadoMaquinaria::Disponible->value]);
        $orden->maquinarias()->attach($otra->id);

        // Act / Assert
        try {
            $this->service()->registrar($actor, $orden, $corte->id, $otra->id, '2026-11-01', 1, null, '127.0.0.1');
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('para esta etapa', $e->errors()['maquinaria'][0]);
        }
    }
}
