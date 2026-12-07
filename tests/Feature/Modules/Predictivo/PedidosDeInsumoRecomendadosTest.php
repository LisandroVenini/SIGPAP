<?php

namespace Tests\Feature\Modules\Predictivo;

use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\DesempenoProveedor;
use App\Modules\Compras\Models\LineaCotizacion;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Models\SolicitudDeCotizacion;
use App\Modules\Compras\Services\GestionSolicitudesDeCotizacionService;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Services\GenerarRecomendacionesService;
use App\Modules\Predictivo\Services\GestionRecomendacionesService;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\MLEngineException;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\ParametroGlobalSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\Fakes\FakeMLEngine;
use Tests\TestCase;

/**
 * Today is 2026-11-24; the order-by margin is 2 days and the warning window 7.
 */
class PedidosDeInsumoRecomendadosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ParametroGlobalSeeder::class);
        Carbon::setTestNow('2026-11-24 08:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Input quoted by a supplier whose ten deliveries make the p80 lead time 8.2 days.
     */
    private function insumo(bool $conEmail = true): Articulo
    {
        $insumo = Articulo::factory()->create([
            'descripcion' => 'Tabla de pino',
            'tipo' => TipoArticulo::MateriaPrima->value,
            'origen' => OrigenArticulo::Tercero->value,
            'estado' => EstadoArticulo::Activo->value,
            'stock_fisico' => 100,
            'stock_minimo' => 20,
            'stock_maximo' => 300,
        ]);

        $proveedor = Proveedor::factory()->create(['email' => $conEmail ? 'ventas@pino.test' : null]);

        foreach (range(1, 10) as $dias) {
            DesempenoProveedor::factory()->create([
                'proveedor_id' => $proveedor->id,
                'tiempo_entrega_real' => $dias,
                'fecha_registro' => now()->subDays(5)->toDateString(),
            ]);
        }

        $cotizacion = Cotizacion::factory()->create(['proveedor_id' => $proveedor->id, 'fecha' => now()->toDateString()]);
        LineaCotizacion::factory()->create(['cotizacion_id' => $cotizacion->id, 'articulo_id' => $insumo->id]);

        return $insumo;
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function fila(Articulo $insumo, array $cambios = []): array
    {
        return $cambios + [
            'articulo_id' => $insumo->id,
            'disponible' => 100.0,
            'consumo_diario' => 10.0,
            'dias_hasta_quiebre' => 10.0,
            'fecha_quiebre' => '2026-12-04',
            'lead_time_dias' => 8.2,
            'fecha_limite_pedido' => '2026-11-26',
            'riesgo' => 'medio',
            'motivo' => 'quiebre_antes_de_reposicion',
            'cantidad_sugerida' => 200.0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $criticidad
     */
    private function motor(array $criticidad): FakeMLEngine
    {
        $fake = new FakeMLEngine(['criticidad' => $criticidad]);
        $this->app->instance(MLEngine::class, $fake);

        return $fake;
    }

    private function generar(): void
    {
        app(GenerarRecomendacionesService::class)->generar();
    }

    /**
     * Requests that ask for the input (the quotation factory creates its own, without lines).
     *
     * @return Builder<SolicitudDeCotizacion>
     */
    private function solicitudesDe(Articulo $insumo)
    {
        return SolicitudDeCotizacion::query()->whereHas('lineas', fn ($lineas) => $lineas->where('articulo_id', $insumo->id));
    }

    private function recomendacion(): Recomendacion
    {
        return Recomendacion::query()->delTipo(TipoRecomendacion::PedirInsumo)->sole();
    }

    public function test_it_plans_with_the_prudent_lead_time_and_explains_the_date(): void
    {
        $insumo = $this->insumo();
        $fake = $this->motor([$this->fila($insumo, ['fecha_limite_pedido' => '2026-11-30'])]);

        $this->generar();

        $this->assertSame(8.2, $fake->llamadas[0]['datos']['insumos'][0]['lead_time_dias']);

        $recomendacion = $this->recomendacion();
        $this->assertSame("r2:articulo:{$insumo->id}", $recomendacion->clave);
        $this->assertSame($insumo->id, $recomendacion->articulo_id);
        $this->assertSame('media', $recomendacion->urgencia->value);
        $this->assertEquals(['articulo_id' => $insumo->id, 'cantidad_sugerida' => 200.0], $recomendacion->accion);
        $this->assertSame('2026-11-30', $recomendacion->evidencia['fecha_pedido_prudente']);
        $this->assertSame(8.2, $recomendacion->evidencia['plazo_de_entrega_p80_dias']);
        $this->assertSame(10, $recomendacion->evidencia['entregas_consideradas']);
        $this->assertFalse($recomendacion->evidencia['plazo_aproximado']);
        $this->assertStringContainsString('30/11/2026', $recomendacion->titulo);
        $this->assertStringContainsString('04/12/2026', $recomendacion->mensaje);
    }

    public function test_when_the_order_is_due_today_it_asks_to_order_today(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo, ['fecha_limite_pedido' => '2026-11-24'])]);

        $this->generar();

        $recomendacion = $this->recomendacion();
        $this->assertSame('alta', $recomendacion->urgencia->value);
        $this->assertStringEndsWith('hoy', $recomendacion->titulo);
        $this->assertStringContainsString('hay que pedir 200 hoy', $recomendacion->mensaje);
        $this->assertStringNotContainsString('antes del', $recomendacion->mensaje);
    }

    public function test_the_urgency_follows_the_margin_and_the_warning_window(): void
    {
        $insumo = $this->insumo();

        $casos = [
            '2026-11-25' => 'alta',
            '2026-11-26' => 'alta',
            '2026-11-27' => 'media',
            '2026-12-01' => 'media',
            '2026-12-02' => 'baja',
        ];

        foreach ($casos as $fecha => $esperada) {
            $this->motor([$this->fila($insumo, ['fecha_limite_pedido' => $fecha])]);
            $this->generar();

            $this->assertSame($esperada, $this->recomendacion()->urgencia->value, "order-by date {$fecha}");
        }
    }

    public function test_without_history_it_asks_to_order_now_and_says_there_is_no_date(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo, [
            'fecha_limite_pedido' => null,
            'fecha_quiebre' => null,
            'dias_hasta_quiebre' => null,
            'motivo' => 'umbral_estatico',
        ])]);

        $this->generar();

        $this->assertSame('alta', $this->recomendacion()->urgencia->value);
        $this->assertStringContainsString('por debajo del mínimo', $this->recomendacion()->titulo);
        $this->assertNull($this->recomendacion()->evidencia['fecha_pedido_prudente']);
    }

    public function test_it_expires_the_recommendation_when_the_input_is_no_longer_at_risk(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        $this->motor([]);
        $this->generar();

        $this->assertSame(EstadoRecomendacion::Vencida, $this->recomendacion()->estado);
    }

    public function test_an_engine_failure_keeps_what_was_published_and_does_not_break_the_run(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        $this->app->instance(MLEngine::class, new FakeMLEngine([], MLEngineException::timeout('evaluar_riesgo', 30)));
        $this->generar();

        $this->assertSame(EstadoRecomendacion::Nueva, $this->recomendacion()->estado);
    }

    public function test_applying_it_creates_the_draft_and_sends_the_tender(): void
    {
        Mail::fake();
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo)]);
        $this->generar();
        $actor = Usuario::factory()->create();

        app(GestionRecomendacionesService::class)->aplicar($actor, $this->recomendacion(), [], '127.0.0.1');

        $solicitud = $this->solicitudesDe($insumo)->sole();
        $this->assertSame('Enviada', $solicitud->estado);
        $this->assertSame(200.0, (float) $solicitud->lineas()->sole()->cantidad_solicitada);
        $this->assertSame(EstadoRecomendacion::Aceptada, $this->recomendacion()->estado);
        $this->assertDatabaseHas('eventos_de_auditoria', ['accion' => 'aplicar_recomendacion', 'usuario_id' => $actor->id]);
    }

    public function test_applying_it_reuses_the_open_draft(): void
    {
        Mail::fake();
        $insumo = $this->insumo();
        $borradorId = app(GestionSolicitudesDeCotizacionService::class)->crearBorradorPorRiesgo($insumo->id, 50);
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        app(GestionRecomendacionesService::class)->aplicar(Usuario::factory()->create(), $this->recomendacion(), []);

        $this->assertSame(1, $this->solicitudesDe($insumo)->count());
        $this->assertSame('Enviada', SolicitudDeCotizacion::query()->findOrFail($borradorId)->estado);
    }

    public function test_it_stays_new_and_explains_why_when_no_supplier_has_an_email(): void
    {
        $insumo = $this->insumo(conEmail: false);
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        try {
            app(GestionRecomendacionesService::class)->aplicar(Usuario::factory()->create(), $this->recomendacion(), []);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertStringContainsString('proveedores con email', $excepcion->errors()['recomendacion'][0]);
        }

        $this->assertSame(EstadoRecomendacion::Nueva, $this->recomendacion()->estado);
        $this->assertSame(0, $this->solicitudesDe($insumo)->count());
    }

    public function test_it_is_refused_when_the_stock_changed_after_it_was_calculated(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        $this->motor([$this->fila($insumo, ['disponible' => 250.0])]);

        try {
            app(GestionRecomendacionesService::class)->aplicar(Usuario::factory()->create(), $this->recomendacion(), []);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $excepcion) {
            $this->assertArrayHasKey('recomendacion', $excepcion->errors());
        }

        $this->assertSame(EstadoRecomendacion::Vencida, $this->recomendacion()->estado);
        $this->assertSame(0, $this->solicitudesDe($insumo)->count());
    }

    public function test_it_is_refused_when_the_input_is_no_longer_at_risk(): void
    {
        $insumo = $this->insumo();
        $this->motor([$this->fila($insumo)]);
        $this->generar();

        $this->motor([]);

        $this->expectException(ValidationException::class);

        app(GestionRecomendacionesService::class)->aplicar(Usuario::factory()->create(), $this->recomendacion(), []);
    }
}
