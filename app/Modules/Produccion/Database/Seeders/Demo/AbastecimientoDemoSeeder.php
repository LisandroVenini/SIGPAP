<?php

namespace App\Modules\Produccion\Database\Seeders\Demo;

use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
use App\Modules\Produccion\Models\Etapa;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Services\GestionHojaDeRutaService;
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Produccion\Services\GestionRecetasService;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Production data of the "smart supply" demonstration (P2): the route and the
 * recipe of the product that consumes the demo raw material, and the large
 * order that makes that material run short.
 *
 * Run it after the inventory seeder of the same scenario.
 */
class AbastecimientoDemoSeeder extends Seeder
{
    /** Square metres of raw material one unit of the product takes. */
    public const CONSUMO_POR_UNIDAD = 18.0;

    public const UNIDADES_DEL_PEDIDO_GRANDE = 50.0;

    /** Days between today and the delivery date of the large order. */
    private const DIAS_HASTA_LA_ENTREGA = 45;

    /** Minutes per unit of each stage of the route. */
    private const RUTA = [['Corte', 25], ['Armado', 40]];

    public function run(string $skuDelProducto, string $skuDelInsumo): void
    {
        $actor = $this->supervisor();
        $articulos = app(GestionArticulosService::class)->porSku([$skuDelProducto, $skuDelInsumo]);

        foreach (self::RUTA as [$etapa, $minutos]) {
            app(GestionHojaDeRutaService::class)->asignar(
                $actor,
                $articulos[$skuDelProducto]['id'],
                Etapa::query()->where('nombre', $etapa)->firstOrFail()->id,
                (float) $minutos,
            );
        }

        app(GestionRecetasService::class)->agregarComponente(
            $actor,
            $articulos[$skuDelProducto]['id'],
            $articulos[$skuDelInsumo]['id'],
            self::CONSUMO_POR_UNIDAD,
        );
    }

    /**
     * Enter the large order through the real service, which reserves the raw
     * material it needs.
     */
    public function crearPedidoGrande(string $skuDelProducto): void
    {
        $producto = app(GestionArticulosService::class)->porSku([$skuDelProducto])[$skuDelProducto];

        $planificacion = PlanificacionDeProduccion::query()->firstOrCreate(
            ['nombre' => 'Pedido de la sala de reuniones'],
            [
                'fecha_inicio' => today()->toDateString(),
                'fecha_fin' => today()->addDays(self::DIAS_HASTA_LA_ENTREGA)->toDateString(),
            ],
        );

        app(GestionOrdenesDeProduccionService::class)->crear(
            $this->supervisor(),
            $planificacion->id,
            today()->addDays(self::DIAS_HASTA_LA_ENTREGA)->toDateString(),
            [['articulo_id' => $producto['id'], 'cantidad' => self::UNIDADES_DEL_PEDIDO_GRANDE]],
            ModoDeAltaOrden::Todas,
        );
    }

    private function supervisor(): Usuario
    {
        return app(UsuariosService::class)->buscarPorEmail('supervisor.demo@sigpap.local')
            ?? throw new RuntimeException('Falta el usuario demo de supervisión.');
    }
}
