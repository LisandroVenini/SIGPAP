<?php

namespace Tests\Feature\Modules\Usuarios;

use App\Modules\Usuarios\Enums\Rol;
use App\Shared\Alertas\Enums\ModuloDeAlerta;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_auditoria_consultar_is_granted_to_administrador_and_gerente(): void
    {
        // Arrange
        $this->seed(RoleSeeder::class);

        // Act
        $this->seed(PermissionSeeder::class);

        // Assert
        $this->assertTrue(Role::findByName(Rol::Administrador->value, 'web')->hasPermissionTo('auditoria.consultar'));
        $this->assertTrue(Role::findByName(Rol::Gerente->value, 'web')->hasPermissionTo('auditoria.consultar'));
        $this->assertFalse(Role::findByName(Rol::EncargadoCompras->value, 'web')->hasPermissionTo('auditoria.consultar'));
    }

    public function test_the_gerente_manages_production_but_not_stock_nor_purchases(): void
    {
        // Arrange
        $this->seed(RoleSeeder::class);

        // Act
        $this->seed(PermissionSeeder::class);

        // Assert
        $gerente = Role::findByName(Rol::Gerente->value, 'web');
        $this->assertTrue($gerente->hasPermissionTo('produccion.gestionar'));
        $this->assertFalse($gerente->hasPermissionTo('inventario.gestionar'));
        $this->assertFalse($gerente->hasPermissionTo('compras.gestionar'));
    }

    public function test_every_permission_an_alert_module_asks_for_exists_after_seeding(): void
    {
        // Arrange
        $this->seed(RoleSeeder::class);

        // Act
        $this->seed(PermissionSeeder::class);

        // Assert
        foreach (ModuloDeAlerta::cases() as $modulo) {
            $this->assertTrue(
                Permission::query()->where('name', $modulo->permiso())->where('guard_name', 'web')->exists(),
                "Permission {$modulo->permiso()} of the {$modulo->value} alert module is not seeded.",
            );
        }
    }
}
