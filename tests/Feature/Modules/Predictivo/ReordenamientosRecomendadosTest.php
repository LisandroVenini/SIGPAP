<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\RegistroPrioridad;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\ParametroGlobal;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;
use Database\Seeders\ParametroGlobalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Today is Monday 2026-11-02; every unit takes one working day.
 */
class ReordenamientosRecomendadosTest extends TestCase
{
    use RefreshDatabase;

    private Articulo $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ParametroGlobalSeeder::class);
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));

        $this->producto = Articulo::factory()->create([
            'descripcion' => 'Mesa de pino',
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $this->producto->id,
            'etapa_id' => Etapa::factory()->create(['nombre' => 'Corte'])->id,
            'tiempo_por_unidad' => 480,
            'orden' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function orden(int $prioridad, int $cantidad, string $entrega): OrdenDeProduccion
    {
        return OrdenDeProduccion::factory()->create([
            'articulo_id' => $this->producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => $cantidad,
            'fecha_entrega' => $entrega,
            'prioridad_actual' => $prioridad,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function cola(): array
    {
        return array_column(app(GestionCronogramaService::class)->proyectar()['filas'], 'orden_id');
    }

    private function generar(): void
    {
        app(GenerarRecomendacionesService::class)->generar();
    }

    public function test_the_late_order_that_can_be_moved_ahead_becomes_a_recommendation(): void
    {
        $this->orden(1, 2, '2026-12-30');
        $ajustada = $this->orden(2, 1, '2026-11-03');

        $this->generar();

        $recomendacion = Recomendacion::query()->sole();
        $this->assertSame(TipoRecomendacion::ReordenarCola, $recomendacion->tipo);
        $this->assertSame("r1:orden:{$ajustada->id}", $recomendacion->clave);
        $this->assertSame('baja', $recomendacion->urgencia->value);
        $this->assertSame(1.0, (float) $recomendacion->impacto_dias);
        $this->assertSame(['orden_id' => $ajustada->id, 'posicion_actual' => 2, 'posicion_sugerida' => 1], $recomendacion->accion);
        $this->assertSame($ajustada->id, $recomendacion->orden_de_produccion_id);
        $this->assertSame(1, $recomendacion->evidencia['dias_netos_recuperados']);
        $this->assertStringContainsString('Adelantar la orden', $recomendacion->titulo);
    }

    public function test_nothing_is_generated_when_nothing_is_late(): void
    {
        $this->orden(1, 1, '2026-12-30');
        $this->orden(2, 1, '2026-12-31');

        $this->generar();

        $this->assertSame(0, Recomendacion::query()->count());
    }

    public function test_a_move_that_delays_another_order_beyond_the_tolerance_is_not_offered(): void
    {
        $this->orden(1, 3, '2026-11-04');
        $this->orden(2, 1, '2026-11-02');

        $this->generar();
        $this->assertSame(1, Recomendacion::query()->count());

        Recomendacion::query()->delete();
        ParametroGlobal::query()->where('nombre', 'predictivo_tolerancia_reordenamiento_dias')->update(['valor' => '0']);

        $this->generar();

        $this->assertSame(0, Recomendacion::query()->count());
    }

    public function test_applying_it_leaves_the_queue_exactly_as_the_recommendation_projected(): void
    {
        $holgada = $this->orden(1, 2, '2026-12-30');
        $ajustada = $this->orden(2, 1, '2026-11-03');
        $this->generar();
        $recomendacion = Recomendacion::query()->sole();
        $actor = Usuario::factory()->create();

        app(GestionRecomendacionesService::class)->aplicar($actor, $recomendacion, [
            'motivo' => 'Decisión gerencial',
            'detalle' => 'Cliente clave',
        ], '127.0.0.1');

        $this->assertSame([$ajustada->id, $holgada->id], $this->cola());
        $this->assertSame(EstadoRecomendacion::Aceptada, $recomendacion->fresh()->estado);
        $this->assertDatabaseHas('registros_de_prioridad', [
            'orden_de_produccion_id' => $ajustada->id,
            'usuario_id' => $actor->id,
            'motivo' => 'Decisión gerencial',
        ]);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'aplicar_recomendacion', 'usuario_id' => $actor->id]);
    }

    public function test_the_detail_defaults_to_the_recommendation_text(): void
    {
        $this->orden(1, 2, '2026-12-30');
        $this->orden(2, 1, '2026-11-03');
        $this->generar();

        app(GestionRecomendacionesService::class)->aplicar(
            Usuario::factory()->create(),
            Recomendacion::query()->sole(),
            ['motivo' => 'Urgencia comercial'],
        );

        $this->assertStringContainsString('Adelantar la orden', (string) RegistroPrioridad::query()->latest('id')->value('detalle'));
    }

    public function test_it_needs_a_valid_reason_and_changes_nothing_without_it(): void
    {
        $holgada = $this->orden(1, 2, '2026-12-30');
        $this->orden(2, 1, '2026-11-03');
        $this->generar();
        $recomendacion = Recomendacion::query()->sole();

        foreach ([[], ['motivo' => 'inventado']] as $datos) {
            try {
                app(GestionRecomendacionesService::class)->aplicar(Usuario::factory()->create(), $recomendacion, $datos);
                $this->fail('Expected a ValidationException.');
            } catch (ValidationException $excepcion) {
                $this->assertArrayHasKey('motivo', $excepcion->errors());
            }
        }

        $this->assertSame(EstadoRecomendacion::Nueva, $recomendacion->fresh()->estado);
        $this->assertSame(1, $holgada->fresh()->prioridad_actual);
        $this->assertSame(0, RegistroPrioridad::query()->count());
    }

    public function test_it_is_refused_when_the_queue_changed_after_it_was_calculated(): void
    {
        $holgada = $this->orden(1, 2, '2026-12-30');
        $this->orden(2, 1, '2026-11-03');
        $this->generar();
        $holgada->update(['prioridad_actual' => 3]);

        try {
            app(GestionRecomendacionesService::class)->aplicar(
                Usuario::factory()->create(),
                Recomendacion::query()->sole(),
                ['motivo' => 'Urgencia comercial'],
            );
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('recomendacion', $excepcion->errors());
        }

        $this->assertSame(EstadoRecomendacion::Vencida, Recomendacion::query()->sole()->estado);
    }

    public function test_regenerating_after_applying_clears_what_no_longer_applies(): void
    {
        $this->orden(1, 2, '2026-12-30');
        $ajustada = $this->orden(2, 1, '2026-11-03');
        $this->generar();

        app(GestionRecomendacionesService::class)->aplicar(
            Usuario::factory()->create(),
            Recomendacion::query()->sole(),
            ['motivo' => 'Urgencia comercial'],
        );
        $this->generar();

        $this->assertSame(0, Recomendacion::query()->nuevas()->count());
        $this->assertSame($ajustada->id, $this->cola()[0]);
    }
}
