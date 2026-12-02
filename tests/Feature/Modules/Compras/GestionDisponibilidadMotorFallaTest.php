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

    private function servicio(): GestionDisponibilidadService
    {
        return app(GestionDisponibilidadService::class);
    }

    private function motorQueFalla(): FakeMLEngine
    {
        $motor = new FakeMLEngine(error: MLEngineException::procesoFallido('resolver_disponibilidad', 1, 'boom'));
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
    private function solicitudEnviada(): array
    {
        Mail::fake();
        $actor = $this->actor();
        $articulo = Articulo::factory()->create(['tipo' => 'Materia Prima', 'estado' => 'Activo']);
        $proveedor = Proveedor::factory()->create(['email' => 'ventas@aceros.test', 'estado' => 'Activo']);

        $solicitud = $this->servicio()->crear($actor, $articulo->id, 50, $proveedor->id, '2026-12-10');

        return [$solicitud, $actor];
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

    public function test_a_supplier_response_is_rolled_back_when_the_engine_fails(): void
    {
        // Arrange
        [$solicitud] = $this->solicitudEnviada();
        $token = (string) $solicitud->token;
        $this->motorQueFalla();
        $eventosAntes = DB::table('eventos_de_auditoria')->count();

        // Act
        try {
            $this->servicio()->responder($token, 40, 200, '2026-12-05');
            $this->fail('A MLEngineException was expected.');
        } catch (MLEngineException) {
            // expected: the engine error reaches the caller
        }

        // Assert
        $solicitud->refresh();
        $this->assertSame('Enviada', $solicitud->estado);
        $this->assertSame($token, $solicitud->token);
        $this->assertSame(0, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
        $this->assertSame(0, Alerta::query()->count());
        $this->assertSame($eventosAntes, DB::table('eventos_de_auditoria')->count());
    }

    public function test_the_supplier_can_answer_again_after_the_engine_recovers(): void
    {
        // Arrange
        [$solicitud, $actor] = $this->solicitudEnviada();
        $token = (string) $solicitud->token;
        $this->motorQueFalla();

        try {
            $this->servicio()->responder($token, 40, 200, '2026-12-05');
        } catch (MLEngineException) {
            // first attempt fails
        }

        $this->app->instance(MLEngine::class, new FakeMLEngine);

        // Act
        $resultado = $this->servicio()->responder($token, 40, 200, '2026-12-05');

        // Assert
        $this->assertSame('Ideal', $resultado['escenario']);
        $this->assertSame('Respondida', $solicitud->refresh()->estado);
        $this->assertSame(1, Cotizacion::query()->where('solicitud_de_disponibilidad_id', $solicitud->id)->count());
    }
}
