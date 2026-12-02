<?php

namespace Tests\Feature\Modules\Compras;

use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Models\SolicitudDeDisponibilidad;
use App\Modules\Compras\Services\GestionDisponibilidadService;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Predictivo\Services\MLEngine;
use App\Modules\Predictivo\Services\MLEngineException;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use App\Shared\Alertas\Models\Alerta;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReglaDeAlertaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\FakeMLEngine;
use Tests\TestCase;

/**
 * Compras behavior when the Predictivo engine fails during availability resolution.
 */
class GestionDisponibilidadMotorFallaTest extends TestCase
{
    use RefreshDatabase;

    private const ALERTA_TECNICA = 'evaluacion_disponibilidad_fallida';

    private function servicio(): GestionDisponibilidadService
    {
        return app(GestionDisponibilidadService::class);
    }

    private function motorQueFalla(?MLEngineException $error = null): FakeMLEngine
    {
        $motor = new FakeMLEngine(error: $error ?? MLEngineException::procesoFallido('resolver_disponibilidad', 1, 'boom'));
        $this->app->instance(MLEngine::class, $motor);

        return $motor;
    }

    /**
     * @param  array<string, mixed>  $resultado
     */
    private function motorQueResponde(array $resultado = []): FakeMLEngine
    {
        $motor = new FakeMLEngine($resultado);
        $this->app->instance(MLEngine::class, $motor);

        return $motor;
    }

    private function actor(): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, ReglaDeAlertaSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole(Rol::EncargadoCompras->value);

        return $usuario;
    }

    /**
     * @return array{0: SolicitudDeDisponibilidad, 1: Usuario}
     */
    private function solicitudEnviada(?Usuario $actor = null): array
    {
        Mail::fake();
        $actor ??= $this->actor();
        $articulo = Articulo::factory()->create(['tipo' => 'Materia Prima', 'estado' => 'Activo']);
        $proveedor = Proveedor::factory()->create(['email' => 'ventas@aceros.test', 'estado' => 'Activo']);

        $solicitud = $this->servicio()->crear($actor, $articulo->id, 50, $proveedor->id, '2026-12-10');

        return [$solicitud, $actor];
    }

    private function alertasTecnicasAbiertas(): int
    {
        return Alerta::query()->where('tipo', self::ALERTA_TECNICA)->whereNull('resuelta_en')->count();
    }

    public function test_resolving_an_answered_request_propagates_the_engine_error_without_side_effects(): void
    {
        // Arrange
        [$solicitud, $actor] = $this->solicitudEnviada();
        $this->servicio()->registrarRespuesta((string) $solicitud->token, 40, 200, '2026-12-05');
        $motor = $this->motorQueFalla();
        $eventosAntes = DB::table('eventos_de_auditoria')->count();

        // Act
        try {
            $this->servicio()->resolver($solicitud->refresh(), $actor->id);
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException $error) {
            // Assert
            $this->assertSame('proceso_fallido', $error->codigo);
        }

        $this->assertCount(1, $motor->llamadas);
        $this->assertSame('Enviada', $solicitud->refresh()->estado);
        $this->assertSame(0, Alerta::query()->count());
        $this->assertSame($eventosAntes, DB::table('eventos_de_auditoria')->count());
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
    }

    public function test_a_supplier_answer_is_kept_pending_with_a_technical_alert_when_the_engine_fails(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $token = (string) $solicitud->token;
        $this->motorQueFalla();

        // Act
        $resultado = $this->servicio()->responder($token, 40, 200, '2026-12-05');

        // Assert
        $this->assertNull($resultado);
        $solicitud->refresh();
        $this->assertSame('Enviada', $solicitud->estado);
        $this->assertNull($solicitud->token);
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
        $this->assertSame(1, DB::table('eventos_de_auditoria')->where('accion', 'registrar_disponibilidad')->count());
        $this->assertSame(0, DB::table('eventos_de_auditoria')->where('accion', 'resolver_disponibilidad')->count());
        $this->assertSame(1, $this->alertasTecnicasAbiertas());
        $this->assertSame(0, Alerta::query()->where('tipo', 'variacion_fuerte_disponibilidad')->count());
    }

    public function test_the_portal_confirms_the_answer_when_the_engine_fails(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $token = (string) $solicitud->token;
        $this->motorQueFalla();

        // Act
        $respuesta = $this->post("/portal/disponibilidad/{$token}", [
            'cantidad_disponible' => 40,
            'precio_unitario' => 200,
            'fecha_prometida' => now()->addDays(10)->toDateString(),
        ]);

        // Assert
        $respuesta->assertRedirect("/portal/disponibilidad/{$token}");
        $respuesta->assertSessionHas('disponibilidad_registrada', true);
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
        $this->assertSame(1, $this->alertasTecnicasAbiertas());
    }

    public function test_pending_answers_are_resolved_once_the_engine_recovers(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $this->motorQueFalla();
        $this->servicio()->responder((string) $solicitud->token, 40, 200, '2026-12-05');
        $this->motorQueResponde([
            'escenario' => 'Variación Fuerte',
            'motivos' => ['precio_sobre_umbral'],
            'desviacion_precio' => 0.5,
        ]);

        // Act
        $resueltas = $this->servicio()->reevaluarPendientes();

        // Assert
        $this->assertSame(1, $resueltas);
        $this->assertSame('Respondida', $solicitud->refresh()->estado);
        $this->assertSame(0, $this->alertasTecnicasAbiertas());
        $this->assertSame(1, Alerta::query()->where('tipo', self::ALERTA_TECNICA)->whereNotNull('resuelta_en')->count());
        $this->assertSame(1, Alerta::query()->where('tipo', 'variacion_fuerte_disponibilidad')->count());
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
        $this->assertSame(1, DB::table('eventos_de_auditoria')->where('accion', 'resolver_disponibilidad')->count());
    }

    public function test_a_resolved_answer_is_not_resolved_again_by_a_later_run(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $this->motorQueFalla();
        $this->servicio()->responder((string) $solicitud->token, 40, 200, '2026-12-05');
        $this->motorQueResponde();
        $this->servicio()->reevaluarPendientes();

        // Act
        $resueltas = $this->servicio()->reevaluarPendientes();

        // Assert
        $this->assertSame(0, $resueltas);
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
        $this->assertSame(1, DB::table('eventos_de_auditoria')->where('accion', 'resolver_disponibilidad')->count());
        $this->assertSame(1, Alerta::query()->where('tipo', self::ALERTA_TECNICA)->count());
    }

    public function test_reevaluation_keeps_the_answer_pending_while_the_engine_keeps_failing(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $this->motorQueFalla();
        $this->servicio()->responder((string) $solicitud->token, 40, 200, '2026-12-05');

        // Act
        $resueltas = $this->servicio()->reevaluarPendientes();

        // Assert
        $this->assertSame(0, $resueltas);
        $this->assertSame('Enviada', $solicitud->refresh()->estado);
        $this->assertSame(1, $this->alertasTecnicasAbiertas());
    }

    public function test_reevaluation_ignores_requests_without_an_answer_or_already_resolved(): void
    {
        // Arrange
        [$sinRespuesta, $actor] = $this->solicitudEnviada();
        [$resuelta] = $this->solicitudEnviada($actor);
        $this->servicio()->responder((string) $resuelta->token, 40, 200, '2026-12-05');
        $motor = $this->motorQueResponde();

        // Act
        $resueltas = $this->servicio()->reevaluarPendientes();

        // Assert
        $this->assertSame(0, $resueltas);
        $this->assertCount(0, $motor->llamadas);
        $this->assertSame('Enviada', $sinRespuesta->refresh()->estado);
        $this->assertSame('Respondida', $resuelta->refresh()->estado);
    }

    public function test_reevaluation_stops_the_batch_when_the_engine_times_out(): void
    {
        // Arrange
        [$primera, $actor] = $this->solicitudEnviada();
        [$segunda] = $this->solicitudEnviada($actor);
        $this->motorQueFalla();
        $this->servicio()->responder((string) $primera->token, 40, 200, '2026-12-05');
        $this->servicio()->responder((string) $segunda->token, 40, 200, '2026-12-05');
        $motor = $this->motorQueFalla(MLEngineException::timeout('resolver_disponibilidad', 30));

        // Act
        $resueltas = $this->servicio()->reevaluarPendientes();

        // Assert
        $this->assertSame(0, $resueltas);
        $this->assertCount(1, $motor->llamadas);
        $this->assertSame(2, $this->alertasTecnicasAbiertas());
    }

    public function test_the_listing_marks_a_row_pending_when_the_engine_cannot_evaluate_it(): void
    {
        // Arrange
        [$respondida, $actor] = $this->solicitudEnviada();
        [$sinRespuesta] = $this->solicitudEnviada($actor);
        $this->servicio()->registrarRespuesta((string) $respondida->token, 40, 200, '2026-12-05');
        $this->motorQueFalla();

        // Act
        $filas = collect($this->servicio()->listarConRecomendacion())->keyBy('id');

        // Assert
        $this->assertNull($filas[$respondida->id]['recomendacion']);
        $this->assertTrue($filas[$respondida->id]['evaluacion_pendiente']);
        $this->assertNull($filas[$sinRespuesta->id]['recomendacion']);
        $this->assertFalse($filas[$sinRespuesta->id]['evaluacion_pendiente']);
        $this->assertSame(0, Alerta::query()->count());
    }

    public function test_the_listing_stops_calling_the_engine_after_a_timeout(): void
    {
        // Arrange
        [$primera, $actor] = $this->solicitudEnviada();
        [$segunda] = $this->solicitudEnviada($actor);
        $this->servicio()->registrarRespuesta((string) $primera->token, 40, 200, '2026-12-05');
        $this->servicio()->registrarRespuesta((string) $segunda->token, 40, 200, '2026-12-05');
        $motor = $this->motorQueFalla(MLEngineException::timeout('resolver_disponibilidad', 30));

        // Act
        $filas = $this->servicio()->listarConRecomendacion();

        // Assert
        $this->assertCount(1, $motor->llamadas);
        $this->assertSame([true, true], array_column($filas, 'evaluacion_pendiente'));
    }

    public function test_the_compras_page_renders_when_the_engine_fails(): void
    {
        // Arrange
        [$solicitud, $actor] = $this->solicitudEnviada();
        $this->servicio()->registrarRespuesta((string) $solicitud->token, 40, 200, '2026-12-05');
        $this->motorQueFalla();

        // Act
        $respuesta = $this->actingAs($actor)->get('/compras/disponibilidad');

        // Assert
        $respuesta->assertOk();
        $respuesta->assertInertia(fn ($page) => $page
            ->where('solicitudes.0.evaluacion_pendiente', true)
            ->where('solicitudes.0.recomendacion', null)
        );
    }

    public function test_the_reevaluation_command_resolves_pending_answers_and_is_scheduled(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $this->motorQueFalla();
        $this->servicio()->responder((string) $solicitud->token, 40, 200, '2026-12-05');
        $this->motorQueResponde();

        // Act
        $this->artisan('disponibilidad:reevaluar')
            ->expectsOutput('Respuestas de disponibilidad evaluadas: 1.')
            ->assertSuccessful();

        // Assert
        $this->assertSame('Respondida', $solicitud->refresh()->estado);
        $comandos = collect(app(Schedule::class)->events())->map(fn ($evento): string => (string) $evento->command);
        $this->assertTrue($comandos->contains(fn (string $comando): bool => str_contains($comando, 'disponibilidad:reevaluar')));
    }
}
