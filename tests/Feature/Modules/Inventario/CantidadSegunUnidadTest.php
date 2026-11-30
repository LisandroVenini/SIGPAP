<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Enums\MotivoAjuste;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\UnidadDeMedida;
use App\Modules\Inventario\Rules\CantidadSegunUnidad;
use App\Modules\Usuarios\Enums\Rol;
use App\Modules\Usuarios\Models\Usuario;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CantidadSegunUnidadTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioConRol(Rol $rol): Usuario
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class]);

        $usuario = Usuario::factory()->create();
        $usuario->assignRole($rol->value);

        return $usuario;
    }

    public function test_a_fractional_quantity_is_rejected_for_a_whole_unit(): void
    {
        // Arrange
        $articulo = Articulo::factory()->for(UnidadDeMedida::factory()->entera())->create();
        $datos = ['lineas' => [['articulo_id' => $articulo->id, 'cantidad' => 2.5]]];

        // Act
        $validador = Validator::make($datos, [
            'lineas.*.cantidad' => [CantidadSegunUnidad::delArticuloDeLaLinea()],
        ]);

        // Assert
        $this->assertTrue($validador->fails());
        $this->assertTrue($validador->errors()->has('lineas.0.cantidad'));
    }

    public function test_a_whole_quantity_is_accepted_for_a_whole_unit(): void
    {
        // Arrange
        $articulo = Articulo::factory()->for(UnidadDeMedida::factory()->entera())->create();
        $datos = ['lineas' => [['articulo_id' => $articulo->id, 'cantidad' => 3]]];

        // Act
        $validador = Validator::make($datos, [
            'lineas.*.cantidad' => [CantidadSegunUnidad::delArticuloDeLaLinea()],
        ]);

        // Assert
        $this->assertFalse($validador->fails());
    }

    public function test_a_fractional_quantity_is_accepted_for_a_continuous_unit(): void
    {
        // Arrange
        $articulo = Articulo::factory()->for(UnidadDeMedida::factory())->create();
        $datos = ['lineas' => [['articulo_id' => $articulo->id, 'cantidad' => 2.5]]];

        // Act
        $validador = Validator::make($datos, [
            'lineas.*.cantidad' => [CantidadSegunUnidad::delArticuloDeLaLinea()],
        ]);

        // Assert
        $this->assertFalse($validador->fails());
    }

    public function test_a_stock_adjustment_with_decimals_is_rejected_for_a_whole_unit(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::EncargadoStock);
        $articulo = Articulo::factory()->for(UnidadDeMedida::factory()->entera())->create();

        // Act
        $response = $this->actingAs($usuario)->patch("/inventario/articulos/{$articulo->id}/ajuste", [
            'nuevo_stock' => 4.5,
            'motivo' => MotivoAjuste::Merma->value,
        ]);

        // Assert
        $response->assertSessionHasErrors('nuevo_stock');
    }

    public function test_the_stock_limits_of_an_article_must_be_whole_for_a_whole_unit(): void
    {
        // Arrange
        $usuario = $this->usuarioConRol(Rol::EncargadoStock);
        $unidad = UnidadDeMedida::factory()->entera()->create();

        // Act
        $response = $this->actingAs($usuario)->post('/inventario/articulos', [
            'codigo_sku' => 'SKU-ENT-1',
            'descripcion' => 'Tornillo',
            'tipo' => 'Materia Prima',
            'unidad_de_medida_id' => $unidad->id,
            'stock_minimo' => 5.5,
            'stock_maximo' => 20,
        ]);

        // Assert
        $response->assertSessionHasErrors('stock_minimo');
    }
}
