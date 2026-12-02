<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Models\TasaDeRendimiento;
use App\Modules\Produccion\DTOs\OrdenDeSimulacion;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\Feriado;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\ParteDiario;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Models\RegistroPrioridad;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GestionCronogramaServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The projection now walks a working calendar, so the clock must be
        // deterministic: Monday 2026-11-02 at the start of the first window.
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::SupervisorProduccion->value);

        return $usuario;
    }

    private function planificacion(): PlanificacionDeProduccion
    {
        return PlanificacionDeProduccion::factory()->create();
    }

    private function producto(): Articulo
    {
        return Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
    }

    private function ruta(Articulo $producto, array $etapas): void
    {
        foreach ($etapas as $orden => $tiempo) {
            $etapa = Etapa::factory()->create();

            AsignacionDeEtapa::factory()->create([
                'articulo_id' => $producto->id,
                'etapa_id' => $etapa->id,
                'tiempo_por_unidad' => $tiempo,
                'orden' => $orden + 1,
            ]);
        }
    }

    private function orden(array $atributos): OrdenDeProduccion
    {
        return OrdenDeProduccion::factory()->create($atributos);
    }

    public function test_projects_orders_by_priority_and_computes_stage_durations(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [60, 30]);

        $primera = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 8,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);
        $segunda = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 2,
            'cantidad_requerida' => 4,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        $cronograma = app(GestionCronogramaService::class)->proyectar();

        // Assert
        $this->assertSame($primera->id, $cronograma['filas'][0]['orden_id']);
        $this->assertSame($segunda->id, $cronograma['filas'][1]['orden_id']);
        $this->assertSame(1, $cronograma['filas'][0]['etapas'][0]['dias']);
        $this->assertSame(1, $cronograma['filas'][0]['etapas'][1]['dias']);
        $this->assertSame(now()->toDateString(), $cronograma['filas'][0]['etapas'][0]['inicio']);
        $this->assertSame(now()->addDay()->toDateString(), $cronograma['filas'][1]['etapas'][0]['inicio']);
        $this->assertSame(now()->toDateString(), $cronograma['hoy']);
        $this->assertSame(8.0, $cronograma['filas'][0]['cantidad_requerida']);
        $this->assertSame(0.0, $cronograma['filas'][0]['avance']);
        $this->assertSame(2, $cronograma['filas'][0]['dias_totales']);
        $this->assertSame(0.0, $cronograma['filas'][0]['etapas'][0]['producida']);
        $this->assertSame(
            $cronograma['filas'][0]['etapas'][0]['etapa'],
            $cronograma['filas'][0]['etapa_actual'],
        );
    }

    public function test_a_postponed_order_starts_at_its_planned_date(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [60]);
        $fechaPrevista = now()->addDays(10)->startOfDay();

        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 4,
            'estado' => EstadoOrdenProduccion::Pospuesta->value,
            'fecha_prevista_inicio' => $fechaPrevista->toDateString(),
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        $cronograma = app(GestionCronogramaService::class)->proyectar();

        // Assert
        $this->assertSame($fechaPrevista->toDateString(), $cronograma['filas'][0]['etapas'][0]['inicio']);
        $this->assertNotSame(now()->toDateString(), $cronograma['filas'][0]['etapas'][0]['inicio']);
    }

    public function test_reports_stage_progress_and_the_current_stage(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $corte = Etapa::factory()->create(['nombre' => 'Corte']);
        $lijado = Etapa::factory()->create(['nombre' => 'Lijado']);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $corte->id,
            'tiempo_por_unidad' => 60,
            'orden' => 1,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => $lijado->id,
            'tiempo_por_unidad' => 60,
            'orden' => 2,
        ]);
        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);
        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $corte->id,
            'maquinaria_id' => null,
            'cantidad_conformada' => 4,
        ]);

        // Act
        $fila = app(GestionCronogramaService::class)->proyectar()['filas'][0];

        // Assert
        $this->assertSame(4.0, $fila['etapas'][0]['producida']);
        $this->assertSame(0.0, $fila['etapas'][1]['producida']);
        $this->assertSame('Corte', $fila['etapa_actual']);
        $this->assertSame(0.0, $fila['avance']);
    }

    public function test_excludes_closed_and_cancelled_orders(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Cerrada->value,
        ]);
        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Anulada->value,
        ]);

        // Act
        $cronograma = app(GestionCronogramaService::class)->proyectar();

        // Assert
        $this->assertSame([], $cronograma['filas']);
        $this->assertSame(14, $cronograma['dias']);
    }

    public function test_reports_the_projected_delay_of_an_order_as_the_gantt_draws_it(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [960, 960]);

        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->toDateString(),
        ]);
        $cerrada = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::Cerrada->value,
        ]);
        $servicio = app(GestionCronogramaService::class);

        // Act
        $retraso = $servicio->retrasoProyectado($orden->id);

        // Assert
        $finDelGantt = collect($servicio->proyectar()['filas'][0]['etapas'])->pluck('fin_en')->max();
        $fechaDelGantt = Carbon::parse($finDelGantt)->toDateString();

        $this->assertSame(now()->toDateString(), $retraso['fecha_entrega']);
        $this->assertSame($fechaDelGantt, $retraso['fecha_proyectada']);
        $this->assertSame((int) now()->startOfDay()->diffInDays(Carbon::parse($fechaDelGantt)), $retraso['dias_retraso']);
        $this->assertGreaterThan(0, $retraso['dias_retraso']);
        $this->assertNull($servicio->retrasoProyectado($cerrada->id));
    }

    public function test_marks_a_delivery_conflict(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [960, 960]);

        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->toDateString(),
        ]);

        // Act
        $fila = app(GestionCronogramaService::class)->proyectar()['filas'][0];

        // Assert
        $this->assertTrue($fila['conflicto_entrega']);
        $this->assertTrue($fila['reubicable']);
    }

    public function test_in_progress_orders_are_not_relocatable_and_use_the_remaining_quantity(): void
    {
        // Arrange
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [480]);

        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'estado' => EstadoOrdenProduccion::EnCurso->value,
            'cantidad_requerida' => 10,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        $etapaId = AsignacionDeEtapa::query()->where('articulo_id', $producto->id)->value('etapa_id');

        ParteDiario::factory()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $etapaId,
            'fecha' => now()->toDateString(),
            'cantidad_conformada' => 6,
        ]);

        // Act
        $fila = app(GestionCronogramaService::class)->proyectar()['filas'][0];

        // Assert
        $this->assertFalse($fila['reubicable']);
        $this->assertSame(4, $fila['etapas'][0]['dias']);
    }

    public function test_reordering_persists_priority_and_creates_a_registro(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 5,
        ]);

        // Act
        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $orden,
            1,
            MotivoCambioPrioridad::UrgenciaComercial->value,
            'Cliente nuevo',
            false,
            '127.0.0.1',
        );

        // Assert
        $this->assertSame(1, (int) $orden->refresh()->prioridad_actual);
        $this->assertDatabaseHas('registros_de_prioridad', [
            'orden_de_produccion_id' => $orden->id,
            'usuario_id' => $actor->id,
            'prioridad_anterior' => 5,
            'prioridad_nueva' => 1,
        ]);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'reordenar_orden_produccion']);
    }

    public function test_cannot_reorder_an_in_progress_order(): void
    {
        // Arrange
        $actor = $this->actor();
        $orden = $this->orden(['estado' => EstadoOrdenProduccion::EnCurso->value]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $orden,
            1,
            MotivoCambioPrioridad::Otro->value,
            null,
            false,
        );
    }

    public function test_rejects_a_priority_below_one(): void
    {
        // Arrange
        $actor = $this->actor();
        $orden = $this->orden([]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $orden,
            0,
            MotivoCambioPrioridad::Otro->value,
            null,
            false,
        );
    }

    public function test_rejects_an_unknown_motive(): void
    {
        // Arrange
        $actor = $this->actor();
        $orden = $this->orden([]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $orden,
            1,
            'Motivo inventado',
            null,
            false,
        );
    }

    public function test_new_delivery_conflict_blocks_reordering_without_confirmation(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [480]);

        $urgente = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDay()->toDateString(),
        ]);
        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 10,
            'cantidad_requerida' => 3,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act / Assert
        $this->expectException(ValidationException::class);

        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $urgente,
            20,
            MotivoCambioPrioridad::DecisionGerencial->value,
            null,
            false,
        );
    }

    public function test_confirmed_conflict_persists_the_reordering(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $this->ruta($producto, [480]);

        $urgente = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDay()->toDateString(),
        ]);
        $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 10,
            'cantidad_requerida' => 3,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $urgente,
            20,
            MotivoCambioPrioridad::DecisionGerencial->value,
            null,
            true,
        );

        // Assert
        $this->assertSame(20, (int) $urgente->refresh()->prioridad_actual);
        $this->assertDatabaseHas('registros_de_prioridad', [
            'orden_de_produccion_id' => $urgente->id,
            'prioridad_nueva' => 20,
        ]);
    }

    public function test_projection_includes_the_priority_history(): void
    {
        // Arrange
        $actor = $this->actor();
        $planificacion = $this->planificacion();
        $producto = $this->producto();
        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'planificacion_de_produccion_id' => $planificacion->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 5,
            'fecha_entrega' => now()->addDays(10)->toDateString(),
        ]);
        RegistroPrioridad::create([
            'orden_de_produccion_id' => $orden->id,
            'usuario_id' => $actor->id,
            'prioridad_anterior' => 2,
            'prioridad_nueva' => 1,
            'fecha_cambio' => now(),
            'motivo' => 'Urgencia comercial',
            'detalle' => 'Adelanto por cliente.',
        ]);

        // Act
        $fila = app(GestionCronogramaService::class)->proyectar()['filas'][0];

        // Assert
        $this->assertCount(1, $fila['historial']);
        $this->assertSame('Urgencia comercial', $fila['historial'][0]['motivo']);
        $this->assertSame(2, $fila['historial'][0]['prioridad_anterior']);
        $this->assertSame(1, $fila['historial'][0]['prioridad_nueva']);
        $this->assertSame($actor->nombre, $fila['historial'][0]['usuario']);
    }

    public function test_it_exposes_the_working_minutes_of_each_stage(): void
    {
        // Arrange
        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $this->orden([
            'articulo_id' => $producto->id,
            'cantidad_requerida' => 8,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        $etapa = app(GestionCronogramaService::class)->proyectar()['filas'][0]['etapas'][0];

        // Assert: 8 units × 60 min/unit = 480 working minutes.
        $this->assertSame(480, $etapa['minutos']);
        $this->assertNotEmpty($etapa['segmentos']);
    }

    public function test_the_schedule_never_places_work_outside_the_working_calendar(): void
    {
        // Arrange: Friday 19:00, 360 working minutes.
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-06 19:00:00'));

        $producto = $this->producto();
        $this->ruta($producto, [360]);

        $this->orden([
            'articulo_id' => $producto->id,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        $etapa = app(GestionCronogramaService::class)->proyectar()['filas'][0]['etapas'][0];

        // Assert: Friday 19-20, Saturday 08-12, Sunday closed, Monday 08-09.
        $this->assertSame([
            ['inicio' => '2026-11-06 19:00:00', 'fin' => '2026-11-06 20:00:00'],
            ['inicio' => '2026-11-07 08:00:00', 'fin' => '2026-11-07 12:00:00'],
            ['inicio' => '2026-11-09 08:00:00', 'fin' => '2026-11-09 09:00:00'],
        ], $etapa['segmentos']);
        $this->assertSame('2026-11-06', $etapa['inicio']);
        $this->assertSame('2026-11-09', $etapa['fin']);
    }

    public function test_a_holiday_moves_the_schedule_to_the_next_working_day(): void
    {
        // Arrange: the frozen Monday 2026-11-02 is a holiday.
        Feriado::query()->create([
            'fecha' => '2026-11-02',
            'nombre' => 'Feriado',
            'tipo' => 'inamovible',
            'fuente' => 'datos.gob.ar',
        ]);

        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $this->orden([
            'articulo_id' => $producto->id,
            'cantidad_requerida' => 1,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        // Act
        $etapa = app(GestionCronogramaService::class)->proyectar()['filas'][0]['etapas'][0];

        // Assert
        $this->assertSame('2026-11-03 08:00:00', $etapa['inicio_en']);
        $this->assertSame('2026-11-03', $etapa['inicio']);
    }

    public function test_a_slow_stage_extends_the_projection(): void
    {
        // Arrange: 8 units × 60 min = 480 minutes without a rate.
        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $orden = $this->orden([
            'articulo_id' => $producto->id,
            'cantidad_requerida' => 8,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        $etapaId = AsignacionDeEtapa::query()->where('articulo_id', $producto->id)->value('etapa_id');

        // A rate of 0.5 doubles the required time.
        TasaDeRendimiento::query()->create([
            'orden_de_produccion_id' => $orden->id,
            'etapa_id' => $etapaId,
            'valor' => 0.5,
            'desviacion' => -0.5,
            'fecha_calculo' => now()->toDateString(),
        ]);

        // Act
        $etapa = app(GestionCronogramaService::class)->proyectar()['filas'][0]['etapas'][0];

        // Assert
        $this->assertSame(960, $etapa['minutos']);
    }

    public function test_a_simulated_order_jumps_the_queue(): void
    {
        // Arrange
        $producto = $this->producto();
        $this->ruta($producto, [60]);

        $real = $this->orden([
            'articulo_id' => $producto->id,
            'prioridad_actual' => 1,
            'cantidad_requerida' => 8,
            'fecha_entrega' => now()->addDays(30)->toDateString(),
        ]);

        $ficticia = new OrdenDeSimulacion(
            id: -1,
            articulo_id: $producto->id,
            cantidad_requerida: 8.0,
            estado: 'Pendiente de asignación',
            fecha_entrega: CarbonImmutable::parse(now()->addDays(30)->toDateString()),
            prioridad_actual: 1,
        );

        // Act
        $simulada = app(GestionCronogramaService::class)->proyectar(collect([$ficticia]));

        // Assert
        $this->assertSame(-1, $simulada['filas'][0]['orden_id']);
        $this->assertSame($real->id, $simulada['filas'][1]['orden_id']);
    }
}
