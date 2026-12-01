<?php

namespace Database\Seeders;

use App\Modules\Usuarios\Enums\Rol;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $inventario = Permission::firstOrCreate([
            'name' => 'inventario.gestionar',
            'guard_name' => 'web',
        ]);

        $produccion = Permission::firstOrCreate([
            'name' => 'produccion.gestionar',
            'guard_name' => 'web',
        ]);

        $compras = Permission::firstOrCreate([
            'name' => 'compras.gestionar',
            'guard_name' => 'web',
        ]);

        $auditoria = Permission::firstOrCreate([
            'name' => 'auditoria.consultar',
            'guard_name' => 'web',
        ]);

        $alertas = Permission::firstOrCreate([
            'name' => 'alertas.gestionar',
            'guard_name' => 'web',
        ]);

        $predictivo = Permission::firstOrCreate([
            'name' => 'predictivo.consultar',
            'guard_name' => 'web',
        ]);

        $usuarios = Permission::firstOrCreate([
            'name' => 'usuarios.gestionar',
            'guard_name' => 'web',
        ]);

        $predictivoSimular = Permission::firstOrCreate([
            'name' => 'predictivo.simular',
            'guard_name' => 'web',
        ]);

        $demo = Permission::firstOrCreate([
            'name' => 'demo.gestionar',
            'guard_name' => 'web',
        ]);

        Role::findByName(Rol::Administrador->value, 'web')->givePermissionTo([$inventario, $produccion, $compras, $usuarios, $auditoria, $alertas, $predictivo, $predictivoSimular, $demo]);
        Role::findByName(Rol::Gerente->value, 'web')->givePermissionTo([$produccion, $auditoria, $alertas, $predictivo, $predictivoSimular]);
        Role::findByName(Rol::EncargadoStock->value, 'web')->givePermissionTo($inventario);
        Role::findByName(Rol::SupervisorProduccion->value, 'web')->givePermissionTo($produccion);
        Role::findByName(Rol::EncargadoCompras->value, 'web')->givePermissionTo($compras);
    }
}
