<?php

namespace App\Modules\Compras\Database\Seeders\Demo;

use App\Modules\Compras\Enums\EstadoSolicitudDeCotizacion;
use App\Modules\Compras\Models\Cotizacion;
use App\Modules\Compras\Models\DesempenoProveedor;
use App\Modules\Compras\Models\Proveedor;
use App\Modules\Compras\Models\SolicitudDeCotizacion;
use App\Modules\Compras\Services\GestionCotizacionesService;
use App\Modules\Usuarios\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Purchasing data of the "smart supply" demonstration (P2): three suppliers
 * with a delivery history and a past request, so the system knows who to invite
 * and how long a replacement takes, and the later simulation of their answers.
 *
 * Run it after the inventory seeder of the same scenario.
 */
class AbastecimientoDemoSeeder extends Seeder
{
    /**
     * Supplier profiles: real delivery days of the past orders (about five days,
     * so the prudent order-by date still lies ahead when the risk shows up),
     * and the offer
     * each one sends when the tender goes out (unit price, share of the
     * requested quantity, days promised).
     *
     * @var array<int, array{razon_social: string, cuit: string, email: string, entregas: array<int, int>, precio: float, proporcion: float, dias: int}>
     */
    private const PROVEEDORES = [
        ['razon_social' => 'Maderera del Paraná S.A.', 'cuit' => '30-70123456-1', 'email' => 'ventas@maderera-parana.test', 'entregas' => [4, 5, 4, 5, 5, 4], 'precio' => 18500.0, 'proporcion' => 1.0, 'dias' => 3],
        ['razon_social' => 'Aserradero Misiones S.R.L.', 'cuit' => '30-70234567-2', 'email' => 'comercial@aserradero-misiones.test', 'entregas' => [5, 5, 6, 5, 4, 5], 'precio' => 16800.0, 'proporcion' => 1.0, 'dias' => 5],
        ['razon_social' => 'Maderas del Sur S.A.', 'cuit' => '30-70345678-3', 'email' => 'pedidos@maderas-del-sur.test', 'entregas' => [6, 5, 6, 5, 6, 6], 'precio' => 15200.0, 'proporcion' => 0.8, 'dias' => 7],
    ];

    /** Quantity of the past request each supplier quoted. */
    private const CANTIDAD_HISTORICA = 600.0;

    public function run(int $articuloId): void
    {
        $solicitud = SolicitudDeCotizacion::query()->create([
            'fecha' => today()->subDays(60)->toDateString(),
            'fecha_vencimiento' => today()->subDays(53)->toDateString(),
            'estado' => EstadoSolicitudDeCotizacion::Adjudicada->value,
        ]);

        $solicitud->lineas()->create(['articulo_id' => $articuloId, 'cantidad_solicitada' => self::CANTIDAD_HISTORICA]);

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
                    'fecha_registro' => today()->subDays(20 + $posicion * 12)->toDateString(),
                ]);
            }

            $solicitud->proveedores()->attach($proveedor->id, ['token' => null]);

            $cotizacion = Cotizacion::query()->create([
                'solicitud_de_cotizacion_id' => $solicitud->id,
                'proveedor_id' => $proveedor->id,
                'fecha' => today()->subDays(58)->toDateString(),
            ]);

            $cotizacion->lineas()->create([
                'articulo_id' => $articuloId,
                'precio_unitario' => $perfil['precio'],
                'cantidad_ofertada' => self::CANTIDAD_HISTORICA,
                'fecha_prometida' => today()->subDays(54)->toDateString(),
                'adjudicada' => $indice === 1,
            ]);
        }
    }

    /**
     * Send the three answers the suppliers would give to the open tender and
     * return how many were registered.
     */
    public function simularRespuestas(Usuario $actor, int $articuloId): int
    {
        $solicitud = SolicitudDeCotizacion::query()
            ->where('estado', EstadoSolicitudDeCotizacion::Enviada->value)
            ->whereHas('lineas', fn ($lineas) => $lineas->where('articulo_id', $articuloId))
            ->orderByDesc('id')
            ->first();

        if ($solicitud === null) {
            throw ValidationException::withMessages([
                'accion' => 'Todavía no hay una licitación enviada: primero tiene que entrar el pedido grande.',
            ]);
        }

        $pedido = (float) $solicitud->lineas()->where('articulo_id', $articuloId)->value('cantidad_solicitada');
        $perfiles = collect(self::PROVEEDORES)->keyBy('email');
        $registradas = 0;

        $invitaciones = DB::table('solicitud_de_cotizacion_proveedor')
            ->join('proveedores', 'proveedores.id', '=', 'solicitud_de_cotizacion_proveedor.proveedor_id')
            ->where('solicitud_de_cotizacion_id', $solicitud->id)
            ->whereNotNull('token')
            ->get(['proveedores.email', 'solicitud_de_cotizacion_proveedor.token']);

        foreach ($invitaciones as $invitacion) {
            $perfil = $perfiles->get($invitacion->email);

            if ($perfil === null) {
                continue;
            }

            $promesa = today()->addDays($perfil['dias']);

            app(GestionCotizacionesService::class)->registrar(
                (string) $invitacion->token,
                [[
                    'articulo_id' => $articuloId,
                    'precio_unitario' => $perfil['precio'],
                    'cantidad_ofertada' => round($pedido * $perfil['proporcion'], 2),
                    'fecha_prometida' => min($promesa, $solicitud->fecha_vencimiento)->toDateString(),
                ]],
                null,
                $actor,
            );

            $registradas++;
        }

        return $registradas;
    }
}
