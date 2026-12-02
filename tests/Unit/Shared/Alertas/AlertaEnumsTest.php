<?php

namespace Tests\Unit\Shared\Alertas;

use App\Modules\Usuarios\Enums\Rol;
use App\Shared\Alertas\Enums\ModuloDeAlerta;
use App\Shared\Alertas\Enums\SeveridadAlerta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AlertaEnumsTest extends TestCase
{
    /**
     * @return array<string, array{ModuloDeAlerta, string, array<int, Rol>}>
     */
    public static function modulos(): array
    {
        return [
            'inventario' => [ModuloDeAlerta::Inventario, 'inventario.gestionar', [Rol::EncargadoStock]],
            'compras' => [ModuloDeAlerta::Compras, 'compras.gestionar', [Rol::EncargadoCompras]],
            'produccion' => [ModuloDeAlerta::Produccion, 'produccion.gestionar', [Rol::SupervisorProduccion]],
            'usuarios' => [ModuloDeAlerta::Usuarios, 'usuarios.gestionar', []],
            'predictivo' => [ModuloDeAlerta::Predictivo, 'predictivo.consultar', [Rol::Gerente]],
        ];
    }

    /**
     * @param  array<int, Rol>  $roles
     */
    #[DataProvider('modulos')]
    public function test_cada_modulo_define_su_permiso_y_los_roles_del_area(
        ModuloDeAlerta $modulo,
        string $permiso,
        array $roles,
    ): void {
        // Act
        $permisoObtenido = $modulo->permiso();
        $rolesObtenidos = $modulo->rolesDelArea();

        // Assert
        $this->assertSame($permiso, $permisoObtenido);
        $this->assertSame($roles, $rolesObtenidos);
    }

    public function test_las_etiquetas_de_severidad_llevan_tilde_donde_corresponde(): void
    {
        // Act
        $etiquetas = array_map(fn (SeveridadAlerta $severidad): string => $severidad->etiqueta(), SeveridadAlerta::cases());

        // Assert
        $this->assertSame(['Info', 'Atención', 'Crítica'], $etiquetas);
    }

    public function test_los_valores_de_severidad_se_guardan_sin_tilde(): void
    {
        // Act
        $valores = SeveridadAlerta::values();

        // Assert
        $this->assertSame(['Info', 'Atencion', 'Critica'], $valores);
    }
}
