<?php

namespace Tests\Feature\Integracion;

use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * `UsuariosService::autorizar` is the single authority behind the access
 * checks of the other modules (Policies and Form Requests delegate to it).
 */
class AutorizacionEntreModulosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    }

    private function usuarioConRol(?Rol $rol): Usuario
    {
        $usuario = Usuario::factory()->create();

        if ($rol !== null) {
            $usuario->assignRole($rol->value);
        }

        return $usuario;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string, 4: Rol, 5: Rol}>
     */
    public static function escriturasPrivilegiadas(): array
    {
        return [
            'compras: create supplier' => [
                '/compras/proveedores',
                'proveedores',
                ['razon_social' => 'Aceros del Sur', 'cuit' => '30-11111111-1'],
                'compras.gestionar',
                Rol::EncargadoStock,
                Rol::EncargadoCompras,
            ],
            'inventario: create unit of measure' => [
                '/inventario/unidades-de-medida',
                'unidades_de_medida',
                ['nombre' => 'Bobina', 'permite_decimales' => false],
                'inventario.gestionar',
                Rol::EncargadoCompras,
                Rol::EncargadoStock,
            ],
            'produccion: create stage' => [
                '/produccion/etapas',
                'etapas',
                ['nombre' => 'Lijado'],
                'produccion.gestionar',
                Rol::EncargadoStock,
                Rol::SupervisorProduccion,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('escriturasPrivilegiadas')]
    public function test_a_write_is_forbidden_and_leaves_no_trace_without_the_permission(
        string $uri,
        string $tabla,
        array $payload,
        string $permiso,
        Rol $rolSinPermiso,
        Rol $rolAutorizado,
    ): void {
        // Arrange
        $this->assertNotSame($rolAutorizado, $rolSinPermiso);
        $usuario = $this->usuarioConRol($rolSinPermiso);

        // Act
        $response = $this->actingAs($usuario)->post($uri, $payload);

        // Assert
        $response->assertForbidden();
        $this->assertFalse(app(UsuariosService::class)->autorizar($usuario, $permiso));
        $this->assertSame(0, DB::table($tabla)->count());
        $this->assertSame(0, DB::table('eventos_de_auditoria')->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('escriturasPrivilegiadas')]
    public function test_a_user_without_any_role_is_forbidden_to_write(
        string $uri,
        string $tabla,
        array $payload,
        string $permiso,
        Rol $rolSinPermiso,
        Rol $rolAutorizado,
    ): void {
        // Arrange
        $usuario = $this->usuarioConRol(null);
        $this->assertFalse($usuario->hasAnyRole([$rolSinPermiso->value, $rolAutorizado->value]));

        // Act
        $response = $this->actingAs($usuario)->post($uri, $payload);

        // Assert
        $response->assertForbidden();
        $this->assertFalse(app(UsuariosService::class)->autorizar($usuario, $permiso));
        $this->assertSame(0, DB::table($tabla)->count());
        $this->assertSame(0, DB::table('eventos_de_auditoria')->count());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('escriturasPrivilegiadas')]
    public function test_the_same_write_succeeds_for_the_authorized_role(
        string $uri,
        string $tabla,
        array $payload,
        string $permiso,
        Rol $rolSinPermiso,
        Rol $rolAutorizado,
    ): void {
        // Arrange
        $usuario = $this->usuarioConRol($rolAutorizado);

        // Act
        $response = $this->actingAs($usuario)->post($uri, $payload);

        // Assert
        $this->assertTrue(app(UsuariosService::class)->autorizar($usuario, $permiso));
        $response->assertSessionHasNoErrors();
        $this->assertNotSame(403, $response->getStatusCode());
        $this->assertSame(1, DB::table($tabla)->count());
        $this->assertGreaterThan(0, DB::table('eventos_de_auditoria')->where('usuario_id', $usuario->id)->count());
    }

    public function test_the_audit_log_is_forbidden_without_the_permission_and_open_to_the_authorized_role(): void
    {
        // Arrange
        $sinPermiso = $this->usuarioConRol(Rol::EncargadoCompras);
        $autorizado = $this->usuarioConRol(Rol::Gerente);

        // Act
        $denegado = $this->actingAs($sinPermiso)->get('/auditoria');
        $permitido = $this->actingAs($autorizado)->get('/auditoria');

        // Assert
        $denegado->assertForbidden();
        $permitido->assertOk();
    }
}
