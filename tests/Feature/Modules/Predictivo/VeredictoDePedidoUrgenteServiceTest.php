<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\EscenarioDeSimulacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Predictivo\Services\SimularEscenarioService;
use App\Modules\Predictivo\Services\VeredictoDePedidoUrgenteService;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Usuarios\Models\ParametroGlobal;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;
use Database\Seeders\ParametroGlobalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Today is Monday 2026-11-02 and every unit of the product takes one working
 * day, so each queued order of one unit occupies exactly one day.
 */
class VeredictoDePedidoUrgenteServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ParametroGlobalSeeder::class);
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function productoConRuta(): Articulo
    {
        $producto = Articulo::factory()->create([
            'descripcion' => 'Mesa de pino',
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);

        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $producto->id,
            'etapa_id' => Etapa::factory()->create(['nombre' => 'Corte'])->id,
            'tiempo_por_unidad' => 480,
            'orden' => 1,
        ]);

        return $producto;
    }

    private function ordenEnCola(Articulo $producto, int $prioridad, string $entrega = '2026-12-31'): OrdenDeProduccion
    {
        return OrdenDeProduccion::factory()->create([
            'articulo_id' => $producto->id,
            'estado' => 'Pendiente de asignación',
            'cantidad_requerida' => 1,
            'fecha_entrega' => $entrega,
            'prioridad_actual' => $prioridad,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function veredicto(Articulo $producto, string $limite, int $posicion = 1, float $cantidad = 1): array
    {
        $resultado = app(SimularEscenarioService::class)->simular($producto->id, $cantidad, $limite, $posicion);

        return app(VeredictoDePedidoUrgenteService::class)->evaluar($resultado);
    }

    public function test_it_accepts_when_the_order_reaches_its_deadline_and_breaks_no_delivery(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);

        $veredicto = $this->veredicto($producto, '2026-11-05');

        $this->assertSame('aceptar', $veredicto['veredicto']);
        $this->assertNull($veredicto['mejor_posicion']);
        $this->assertSame(1.0, $veredicto['impacto_dias']);
        $this->assertStringContainsString('2026-11-02', $veredicto['mensaje']);
    }

    public function test_it_accepts_with_conditions_when_a_met_delivery_would_be_missed_and_proposes_a_better_position(): void
    {
        $producto = $this->productoConRuta();
        $existente = $this->ordenEnCola($producto, 1, '2026-11-02');

        $veredicto = $this->veredicto($producto, '2026-11-05');

        $this->assertSame('aceptar_con_condiciones', $veredicto['veredicto']);
        $this->assertSame(2, $veredicto['mejor_posicion']);
        $this->assertSame([$existente->id], array_column($veredicto['ordenes_a_renegociar'], 'orden_id'));
        $this->assertStringContainsString("#{$existente->id}", $veredicto['mensaje']);
        $this->assertStringContainsString('posición 2', $veredicto['mensaje']);
    }

    public function test_it_accepts_with_conditions_when_the_domino_effect_exceeds_the_tolerance(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);
        ParametroGlobal::query()->where('nombre', 'predictivo_tolerancia_domino_dias')->update(['valor' => '0']);

        $veredicto = $this->veredicto($producto, '2026-11-05', 2);

        // Behind the only order nobody is delayed, so it still passes with zero tolerance.
        $this->assertSame('aceptar', $veredicto['veredicto']);

        $adelante = $this->veredicto($producto, '2026-11-05', 1);

        $this->assertSame('aceptar_con_condiciones', $adelante['veredicto']);
        $this->assertSame([], $adelante['ordenes_a_renegociar']);
        $this->assertStringContainsString('supera la tolerancia de 0', $adelante['mensaje']);
    }

    public function test_it_proposes_another_position_when_the_chosen_one_misses_the_deadline(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);
        $this->ordenEnCola($producto, 2);

        $veredicto = $this->veredicto($producto, '2026-11-03', 3);

        $this->assertSame('aceptar_con_condiciones', $veredicto['veredicto']);
        $this->assertSame(2, $veredicto['mejor_posicion']);
        $this->assertStringContainsString('En la posición 3 no llega', $veredicto['mensaje']);
    }

    public function test_it_rejects_and_reports_the_minimum_viable_date_when_no_position_reaches_the_deadline(): void
    {
        $producto = $this->productoConRuta();

        $veredicto = $this->veredicto($producto, '2026-11-02', 1, 2);

        $this->assertSame('rechazar', $veredicto['veredicto']);
        $this->assertSame('2026-11-03', $veredicto['fecha_minima_viable']);
        $this->assertStringContainsString('2026-11-03', $veredicto['mensaje']);
    }

    public function test_it_cannot_be_evaluated_when_the_article_has_no_route(): void
    {
        $sinRuta = Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);

        $veredicto = $this->veredicto($sinRuta, '2026-11-05');

        $this->assertSame('no_evaluable', $veredicto['veredicto']);
        $this->assertNull($veredicto['recomendacion_id']);
    }

    public function test_it_evaluates_every_position_without_saving_extra_scenarios(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);
        $this->ordenEnCola($producto, 2);

        $veredicto = $this->veredicto($producto, '2026-11-05');

        $this->assertSame([1, 2, 3], array_column($veredicto['alternativas'], 'posicion'));
        $this->assertSame(1, EscenarioDeSimulacion::query()->count());
    }

    public function test_the_number_of_positions_evaluated_is_capped_by_the_parameter(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);
        $this->ordenEnCola($producto, 2);
        $this->ordenEnCola($producto, 3);
        ParametroGlobal::query()->where('nombre', 'predictivo_max_posiciones_veredicto')->update(['valor' => '2']);

        $veredicto = $this->veredicto($producto, '2026-11-30', 1);

        $this->assertSame([1, 2], array_column($veredicto['alternativas'], 'posicion'));
    }

    public function test_the_accept_verdicts_are_kept_as_a_single_recommendation_of_the_scenario(): void
    {
        $producto = $this->productoConRuta();
        $this->ordenEnCola($producto, 1);

        $veredicto = $this->veredicto($producto, '2026-11-05');

        $recomendacion = Recomendacion::query()->findOrFail($veredicto['recomendacion_id']);
        $this->assertSame(TipoRecomendacion::VeredictoPedido, $recomendacion->tipo);
        $this->assertSame(EstadoRecomendacion::Nueva, $recomendacion->estado);
        $this->assertSame('r3:escenario:'.EscenarioDeSimulacion::query()->value('id'), $recomendacion->clave);
        $this->assertNull($recomendacion->impacto_dias);
        $this->assertSame($producto->id, $recomendacion->accion['articulo_id']);
        $this->assertSame('2026-11-05', $recomendacion->accion['fecha_entrega']);
        $this->assertSame('aceptar', $recomendacion->evidencia['veredicto']);
        $this->assertSame($producto->id, $recomendacion->articulo_id);
    }

    public function test_a_rejection_is_not_kept_as_a_recommendation(): void
    {
        $producto = $this->productoConRuta();

        $veredicto = $this->veredicto($producto, '2026-11-02', 1, 2);

        $this->assertNull($veredicto['recomendacion_id']);
        $this->assertSame(0, Recomendacion::query()->count());
    }

    public function test_accepting_the_recommendation_keeps_the_decision_without_touching_the_queue(): void
    {
        $producto = $this->productoConRuta();
        $orden = $this->ordenEnCola($producto, 1);
        $veredicto = $this->veredicto($producto, '2026-11-05');
        $actor = Usuario::factory()->create();

        app(GestionRecomendacionesService::class)->aplicar(
            $actor,
            Recomendacion::query()->findOrFail($veredicto['recomendacion_id']),
            [],
        );

        $recomendacion = Recomendacion::query()->findOrFail($veredicto['recomendacion_id']);
        $this->assertSame(EstadoRecomendacion::Aceptada, $recomendacion->estado);
        $this->assertSame(1, $orden->fresh()->prioridad_actual);
        $this->assertSame(1, OrdenDeProduccion::query()->count());
    }

    public function test_accepting_is_refused_when_the_queue_changed_since_the_verdict(): void
    {
        $producto = $this->productoConRuta();
        $orden = $this->ordenEnCola($producto, 1);
        $veredicto = $this->veredicto($producto, '2026-11-05');
        $orden->update(['prioridad_actual' => 5]);

        try {
            app(GestionRecomendacionesService::class)->aplicar(
                Usuario::factory()->create(),
                Recomendacion::query()->findOrFail($veredicto['recomendacion_id']),
                [],
            );
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('recomendacion', $excepcion->errors());
        }

        $this->assertSame(EstadoRecomendacion::Vencida, Recomendacion::query()->findOrFail($veredicto['recomendacion_id'])->estado);
    }
}
