<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Auditoria\Models\EventoDeAuditoria;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\RegistroPrioridad;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Usuarios\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Today is Monday 2026-11-02 and every order is one unit that takes one
 * working day.
 */
class GestionCronogramaMoverEnLaColaTest extends TestCase
{
    use RefreshDatabase;

    private Articulo $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::parse('2026-11-02 08:00:00'));

        $this->producto = Articulo::factory()->create([
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'estado' => EstadoArticulo::Activo->value,
        ]);
        AsignacionDeEtapa::factory()->create([
            'articulo_id' => $this->producto->id,
            'etapa_id' => Etapa::factory()->create()->id,
            'tiempo_por_unidad' => 480,
            'orden' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function orden(int $prioridad, string $entrega, string $estado = 'Pendiente de asignación'): OrdenDeProduccion
    {
        return OrdenDeProduccion::factory()->create([
            'articulo_id' => $this->producto->id,
            'estado' => $estado,
            'cantidad_requerida' => 1,
            'fecha_entrega' => $entrega,
            'prioridad_actual' => $prioridad,
        ]);
    }

    private function mover(OrdenDeProduccion $orden, int $posicion, bool $confirmar = false): void
    {
        app(GestionCronogramaService::class)->moverEnLaCola(
            Usuario::factory()->create(),
            $orden->id,
            $posicion,
            MotivoCambioPrioridad::DecisionGerencial->value,
            'Detalle',
            $confirmar,
            '127.0.0.1',
        );
    }

    /**
     * @return array<int, int>
     */
    private function colaActual(): array
    {
        return array_column(app(GestionCronogramaService::class)->proyectar()['filas'], 'orden_id');
    }

    public function test_it_moves_an_order_ahead_even_when_every_priority_is_tied(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $b = $this->orden(1, '2026-12-02');
        $c = $this->orden(1, '2026-12-03');

        $this->mover($c, 1);

        $this->assertSame([$c->id, $a->id, $b->id], $this->colaActual());
        $this->assertSame(1, $c->fresh()->prioridad_actual);
        $this->assertSame(2, $a->fresh()->prioridad_actual);
        $this->assertSame(2, $b->fresh()->prioridad_actual);
    }

    public function test_the_moved_order_is_the_one_that_changes_when_the_priorities_are_distinct(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $b = $this->orden(2, '2026-12-02');
        $c = $this->orden(3, '2026-12-03');

        $this->mover($c, 2);

        $this->assertSame([$a->id, $c->id, $b->id], $this->colaActual());
        $this->assertSame(1, $c->fresh()->prioridad_actual);
        $this->assertSame(1, $a->fresh()->prioridad_actual);
        $this->assertSame(2, $b->fresh()->prioridad_actual);
    }

    public function test_it_moves_an_order_backwards(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $b = $this->orden(2, '2026-12-02');
        $c = $this->orden(3, '2026-12-03');

        $this->mover($a, 3);

        $this->assertSame([$b->id, $c->id, $a->id], $this->colaActual());
        $this->assertSame(4, $a->fresh()->prioridad_actual);
        $this->assertSame(2, $b->fresh()->prioridad_actual);
    }

    public function test_a_position_beyond_the_end_places_the_order_last(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $b = $this->orden(2, '2026-12-02');

        $this->mover($a, 99);

        $this->assertSame([$b->id, $a->id], $this->colaActual());
    }

    public function test_every_changed_order_gets_a_record_and_an_audit_entry_but_untouched_ones_do_not(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $b = $this->orden(1, '2026-12-02');
        $c = $this->orden(1, '2026-12-03');

        $this->mover($c, 1);

        $this->assertSame(2, RegistroPrioridad::query()->count());
        $this->assertDatabaseHas('registros_de_prioridad', [
            'orden_de_produccion_id' => $a->id,
            'prioridad_anterior' => 1,
            'prioridad_nueva' => 2,
            'motivo' => MotivoCambioPrioridad::DecisionGerencial->value,
        ]);
        $this->assertDatabaseMissing('registros_de_prioridad', ['orden_de_produccion_id' => $c->id]);
        $this->assertSame(2, EventoDeAuditoria::query()->where('accion', 'reordenar_orden_produccion')->count());
        $this->assertStringContainsString("orden #{$c->id}", (string) RegistroPrioridad::query()->where('orden_de_produccion_id', $b->id)->value('detalle'));
    }

    public function test_it_refuses_to_move_an_order_in_production(): void
    {
        $enCurso = $this->orden(1, '2026-12-01', EstadoOrdenProduccion::EnCurso->value);
        $this->orden(2, '2026-12-02');

        try {
            $this->mover($enCurso, 2);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('estado', $excepcion->errors());
        }
    }

    public function test_it_refuses_a_move_that_would_push_an_order_in_production_back(): void
    {
        $enCurso = $this->orden(1, '2026-12-01', EstadoOrdenProduccion::EnCurso->value);
        $otra = $this->orden(1, '2026-12-02');
        $ultima = $this->orden(1, '2026-12-03');

        try {
            $this->mover($ultima, 1);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('estado', $excepcion->errors());
        }

        $this->assertSame(1, $enCurso->fresh()->prioridad_actual);
        $this->assertSame(1, $otra->fresh()->prioridad_actual);
        $this->assertSame(1, $ultima->fresh()->prioridad_actual);
        $this->assertSame(0, RegistroPrioridad::query()->count());
    }

    public function test_a_new_delivery_conflict_needs_confirmation_and_is_rolled_back_without_it(): void
    {
        $a = $this->orden(1, '2026-11-02');
        $b = $this->orden(2, '2026-11-03');

        try {
            $this->mover($b, 1);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('conflicto', $excepcion->errors());
        }

        $this->assertSame(2, $b->fresh()->prioridad_actual);
        $this->assertSame(0, RegistroPrioridad::query()->count());

        $this->mover($b, 1, true);

        $this->assertSame([$b->id, $a->id], $this->colaActual());
    }

    public function test_it_rejects_an_order_already_in_that_position_an_unknown_order_and_an_invalid_reason(): void
    {
        $a = $this->orden(1, '2026-12-01');
        $this->orden(2, '2026-12-02');
        $servicio = app(GestionCronogramaService::class);
        $actor = Usuario::factory()->create();

        $casos = [
            'posicion' => fn () => $this->mover($a, 1),
            'orden' => fn () => $servicio->moverEnLaCola($actor, 9999, 1, MotivoCambioPrioridad::Otro->value, null, false),
            'motivo' => fn () => $servicio->moverEnLaCola($actor, $a->id, 2, 'inventado', null, false),
        ];

        foreach ($casos as $clave => $accion) {
            try {
                $accion();
                $this->fail("Expected a ValidationException for {$clave}.");
            } catch (ValidationException $excepcion) {
                $this->assertArrayHasKey($clave, $excepcion->errors());
            }
        }
    }
}
