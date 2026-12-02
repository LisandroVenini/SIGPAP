<?php

namespace App\Modules\Inventario\Database\Seeders\Demo;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Models\MovimientoDeStock;
use App\Modules\Inventario\Models\UnidadDeMedida;
use Database\Seeders\UnidadDeMedidaSeeder;
use Illuminate\Database\Seeder;

/**
 * Inventory data of the "smart supply" demonstration (P2): a raw material with
 * plenty of stock and a steady consumption history, plus the finished product
 * that will consume it.
 *
 * Run it on top of the base catalog (a fresh `ReinicioDeDatosSeeder`).
 */
class AbastecimientoDemoSeeder extends Seeder
{
    public const SKU_DEL_INSUMO = 'MP-101';

    public const SKU_DEL_PRODUCTO = 'PT-101';

    /**
     * After the large order reserves 900, 220 are left: 11 days of consumption,
     * so with deliveries of about five days the order-by date falls inside the
     * warning window but is still ahead.
     */
    public const STOCK_INICIAL = 1120.0;

    /** Units consumed on each consumption day. */
    public const CONSUMO_POR_MOVIMIENTO = 60.0;

    /** Days between two consumptions: 60 every 3 days is 20 units a day. */
    public const DIAS_ENTRE_CONSUMOS = 3;

    /** The risk evaluation looks at the last 90 days, so the history covers them. */
    private const DIAS_DE_HISTORIAL = 90;

    public function run(): void
    {
        $this->call(UnidadDeMedidaSeeder::class);

        $insumo = Articulo::query()->create([
            'codigo_sku' => self::SKU_DEL_INSUMO,
            'descripcion' => 'Tabla de lenga seca 25 mm',
            'tipo' => TipoArticulo::MateriaPrima->value,
            'origen' => null,
            'stock_fisico' => self::STOCK_INICIAL,
            'stock_minimo' => 100,
            'stock_maximo' => 1500,
            'estado' => EstadoArticulo::Activo->value,
            'unidad_de_medida_id' => $this->unidad('Metro cuadrado'),
        ]);

        Articulo::query()->create([
            'codigo_sku' => self::SKU_DEL_PRODUCTO,
            'descripcion' => 'Mesa de Reuniones Lenga 2,40 m',
            'tipo' => TipoArticulo::ProductoTerminado->value,
            'origen' => OrigenArticulo::Fabricado->value,
            'stock_fisico' => 0,
            'stock_minimo' => 0,
            'stock_maximo' => 0,
            'estado' => EstadoArticulo::Activo->value,
            'unidad_de_medida_id' => $this->unidad('Unidad'),
        ]);

        for ($dias = 1; $dias < self::DIAS_DE_HISTORIAL; $dias += self::DIAS_ENTRE_CONSUMOS) {
            MovimientoDeStock::query()->create([
                'articulo_id' => $insumo->id,
                'tipo' => TipoMovimientoStock::Consumo->value,
                'cantidad' => -self::CONSUMO_POR_MOVIMIENTO,
                'fecha' => today()->subDays($dias)->toDateString(),
                'motivo' => 'Consumo por parte diario',
            ]);
        }
    }

    private function unidad(string $nombre): int
    {
        return UnidadDeMedida::query()->where('nombre', $nombre)->firstOrFail()->id;
    }
}
