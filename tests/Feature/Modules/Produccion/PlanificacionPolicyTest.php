<?php

namespace Tests\Feature\Modules\Produccion;

use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PlanificacionPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConRol(?Rol $rol = null): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();

        if ($rol !== null) {
            $usuario->assignRole($rol->value);
        }

        return $usuario;
    }

    public function test_administrador_and_supervisor_can_manage_planificaciones(): void
    {
        // Arrange
        $admin = $this->usuarioConRol(Rol::Administrador);
        $supervisor = $this->usuarioConRol(Rol::SupervisorProduccion);
        $planificacion = PlanificacionDeProduccion::factory()->create();

        // Act / Assert
        foreach ([$admin, $supervisor] as $actor) {
            $this->assertTrue(Gate::forUser($actor)->allows('viewAny', PlanificacionDeProduccion::class));
            $this->assertTrue(Gate::forUser($actor)->allows('create', PlanificacionDeProduccion::class));
            $this->assertTrue(Gate::forUser($actor)->allows('update', $planificacion));
            $this->assertTrue(Gate::forUser($actor)->allows('delete', $planificacion));
        }
    }

    public function test_other_roles_cannot_manage_planificaciones(): void
    {
        // Arrange
        $encargadoCompras = $this->usuarioConRol(Rol::EncargadoCompras);
        $sinRol = $this->usuarioConRol();
        $planificacion = PlanificacionDeProduccion::factory()->create();

        // Act / Assert
        foreach ([$encargadoCompras, $sinRol] as $actor) {
            $this->assertFalse(Gate::forUser($actor)->allows('viewAny', PlanificacionDeProduccion::class));
            $this->assertFalse(Gate::forUser($actor)->allows('create', PlanificacionDeProduccion::class));
            $this->assertFalse(Gate::forUser($actor)->allows('update', $planificacion));
            $this->assertFalse(Gate::forUser($actor)->allows('delete', $planificacion));
        }
    }
}
