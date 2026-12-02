<?php

namespace App\Modules\Compras\Database\Seeders\Demo;

use App\Modules\Compras\Enums\EstadoOrdenDeCompra;
use App\Modules\Compras\Enums\EstadoSolicitudDeCotizacion;
use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\DesempenoProveedor;
use App\Modules\Compras\Models\OrdenDeCompra;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Models\SolicitudDeCotizacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Purchasing data of an ordinary working day: four suppliers with a delivery
 * history, two tenders still open (one half answered, one waiting for the
 * buyer to pick a winner) and three purchase orders in different stages.
 *
 * Rows are written straight with the module's own models so no invitation or
 * confirmation e-mail goes out while the presentation is being prepared.
 */
class DiaNormalDemoSeeder extends Seeder
{
    /**
     * @var array<int, array{razon_social: string, cuit: string, email: string, entregas: array<int, int>}>
     */
    private const PROVEEDORES = [
        ['razon_social' => 'Maderera del Paraná S.A.', 'cuit' => '30-70123456-1', 'email' => 'ventas@maderera-parana.test', 'entregas' => [12, 14, 15, 13, 14]],
        ['razon_social' => 'Aserradero Misiones S.R.L.', 'cuit' => '30-70234567-2', 'email' => 'comercial@aserradero-misiones.test', 'entregas' => [18, 20, 22, 19, 21]],
        ['razon_social' => 'Herrajes y Tornillos Litoral', 'cuit' => '30-70456789-4', 'email' => 'ventas@herrajes-litoral.test', 'entregas' => [5, 6, 5, 7, 6]],
        ['razon_social' => 'Pinturas del Norte S.A.', 'cuit' => '30-70567890-5', 'email' => 'pedidos@pinturas-norte.test', 'entregas' => [9, 8, 10, 9, 11]],
    ];

    /**
     * @param  array<int, int>  $articuloIds  Raw materials the tenders and orders are about (at least two).
     * @return array<int, Proveedor>
     */
    public function run(array $articuloIds = []): array
    {
        $proveedores = $this->sembrarProveedores();

        if (count($articuloIds) < 2) {
            return $proveedores;
        }

        [$madera, $insumo] = array_values($articuloIds);

        $this->licitacionConRespuestasParciales($proveedores, $madera);
        $this->licitacionEsperandoAdjudicacion($proveedores, $insumo);

        $this->ordenDeCompra($proveedores[0], $madera, 400.0, 18500.0, EstadoOrdenDeCompra::Emitida, today()->subDay());
        $this->ordenDeCompra($proveedores[1], $madera, 250.0, 16800.0, EstadoOrdenDeCompra::Confirmada, today()->subDays(6));
        $recibida = $this->ordenDeCompra($proveedores[2], $insumo, 120.0, 950.0, EstadoOrdenDeCompra::Recibida, today()->subDays(24));

        DesempenoProveedor::query()->create([
            'proveedor_id' => $recibida->proveedor_id,
            'orden_de_compra_id' => $recibida->id,
            'tiempo_entrega_real' => 6,
            'fecha_registro' => today()->subDays(18)->toDateString(),
        ]);

        return $proveedores;
    }

    /**
     * @return array<int, Proveedor>
     */
    private function sembrarProveedores(): array
    {
        $proveedores = [];

        foreach (self::PROVEEDORES as $indice => $perfil) {
            $proveedor = Proveedor::query()->create([
                'razon_social' => $perfil['razon_social'],
                'cuit' => $perfil['cuit'],
                'email' => $perfil['email'],
                'telefono' => '+54 376 400-00'.($indice + 1).'0',
                'estado' => 'Activo',
            ]);

            foreach ($perfil['entregas'] as $posicion => $dias) {
                DesempenoProveedor::query()->create([
                    'proveedor_id' => $proveedor->id,
                    'orden_de_compra_id' => null,
                    'tiempo_entrega_real' => $dias,
                    'fecha_registro' => today()->subDays(30 + $posicion * 14)->toDateString(),
                ]);
            }

            $proveedores[] = $proveedor;
        }

        return $proveedores;
    }

    /**
     * Two suppliers were invited, only one has answered so far.
     *
     * @param  array<int, Proveedor>  $proveedores
     */
    private function licitacionConRespuestasParciales(array $proveedores, int $articuloId): void
    {
        $solicitud = $this->solicitudAbierta($articuloId, 500.0, today()->subDays(2), today()->addDays(3));

        foreach ([$proveedores[0], $proveedores[1]] as $proveedor) {
            $solicitud->proveedores()->attach($proveedor->id, ['token' => (string) Str::uuid()]);
        }

        $this->cotizacion($solicitud, $proveedores[0], $articuloId, 500.0, 18900.0, 4);
    }

    /**
     * Everyone answered: the buyer only has to compare and pick.
     *
     * @param  array<int, Proveedor>  $proveedores
     */
    private function licitacionEsperandoAdjudicacion(array $proveedores, int $articuloId): void
    {
        $solicitud = $this->solicitudAbierta($articuloId, 200.0, today()->subDays(5), today()->addDay());

        foreach ([[$proveedores[2], 980.0, 3], [$proveedores[3], 940.0, 6]] as [$proveedor, $precio, $dias]) {
            $solicitud->proveedores()->attach($proveedor->id, ['token' => (string) Str::uuid()]);
            $this->cotizacion($solicitud, $proveedor, $articuloId, 200.0, $precio, $dias);
        }
    }

    private function solicitudAbierta(int $articuloId, float $cantidad, \DateTimeInterface $fecha, \DateTimeInterface $vencimiento): SolicitudDeCotizacion
    {
        $solicitud = SolicitudDeCotizacion::query()->create([
            'fecha' => $fecha->format('Y-m-d'),
            'fecha_vencimiento' => $vencimiento->format('Y-m-d'),
            'estado' => EstadoSolicitudDeCotizacion::Enviada->value,
        ]);

        $solicitud->lineas()->create(['articulo_id' => $articuloId, 'cantidad_solicitada' => $cantidad]);

        return $solicitud;
    }

    private function cotizacion(SolicitudDeCotizacion $solicitud, Proveedor $proveedor, int $articuloId, float $cantidad, float $precio, int $diasDePromesa): Cotizacion
    {
        $cotizacion = Cotizacion::query()->create([
            'solicitud_de_cotizacion_id' => $solicitud->id,
            'proveedor_id' => $proveedor->id,
            'fecha' => today()->subDay()->toDateString(),
        ]);

        $cotizacion->lineas()->create([
            'articulo_id' => $articuloId,
            'precio_unitario' => $precio,
            'cantidad_ofertada' => $cantidad,
            'fecha_prometida' => min(today()->addDays($diasDePromesa), $solicitud->fecha_vencimiento)->toDateString(),
            'adjudicada' => false,
        ]);

        return $cotizacion;
    }

    /**
     * A purchase order that came out of an already adjudicated tender.
     */
    private function ordenDeCompra(Proveedor $proveedor, int $articuloId, float $cantidad, float $precio, EstadoOrdenDeCompra $estado, \DateTimeInterface $emision): OrdenDeCompra
    {
        $solicitud = SolicitudDeCotizacion::query()->create([
            'fecha' => Carbon::instance($emision)->subDays(3)->toDateString(),
            'fecha_vencimiento' => $emision->format('Y-m-d'),
            'estado' => EstadoSolicitudDeCotizacion::Adjudicada->value,
        ]);

        $solicitud->lineas()->create(['articulo_id' => $articuloId, 'cantidad_solicitada' => $cantidad]);
        $solicitud->proveedores()->attach($proveedor->id, ['token' => null]);

        $cotizacion = $this->cotizacion($solicitud, $proveedor, $articuloId, $cantidad, $precio, 5);
        $cotizacion->lineas()->update(['adjudicada' => true]);

        $orden = OrdenDeCompra::query()->create([
            'numero_oc' => 'OC-'.today()->year.'-'.str_pad((string) (OrdenDeCompra::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'proveedor_id' => $proveedor->id,
            'cotizacion_id' => $cotizacion->id,
            'estado' => $estado->value,
            'entrega_parcial' => false,
            'fecha_emision' => $emision->format('Y-m-d'),
            'fecha_confirmacion' => $estado === EstadoOrdenDeCompra::Emitida ? null : Carbon::instance($emision)->addDay()->toDateString(),
            'token' => (string) Str::uuid(),
        ]);

        $orden->lineas()->create(['articulo_id' => $articuloId, 'cantidad' => $cantidad, 'precio_pactado' => $precio]);

        return $orden;
    }
}
