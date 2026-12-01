<?php

namespace App\Modules\Produccion\Database\Seeders\Demo;

use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Services\CalendarioLaboral;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo queue for the "urgent order" process (P3): three orders loaded back to
 * back, each with a delivery date just after its projected finish, so any
 * order that jumps the queue breaks real commitments.
 *
 * Run it on top of the base catalog (a fresh `ReinicioDeDatosSeeder`).
 */
class ColaCargadaDemoSeeder extends Seeder
{
    /** SKU and quantity of each order of the queue, front to back. */
    public const ORDENES = [['PT-002', 40.0], ['PT-003', 30.0], ['PT-001', 50.0]];

    /** Working days between the projected finish and the delivery date. */
    public const DIAS_DE_MARGEN = 1;

    public function run(): void
    {
        $actor = $this->supervisor();
        $articulos = app(GestionArticulosService::class)->porSku(array_column(self::ORDENES, 0));

        $planificacion = PlanificacionDeProduccion::query()->firstOrCreate(
            ['nombre' => 'Cola de la semana'],
            [
                'fecha_inicio' => today()->startOfWeek()->toDateString(),
                'fecha_fin' => today()->startOfWeek()->addDays(6)->toDateString(),
            ],
        );

        foreach (self::ORDENES as [$sku, $cantidad]) {
            app(GestionOrdenesDeProduccionService::class)->crear(
                $actor,
                $planificacion->id,
                today()->addDays(90)->toDateString(),
                [['articulo_id' => $articulos[$sku]['id'], 'cantidad' => $cantidad]],
                ModoDeAltaOrden::Todas,
            );
        }

        $this->ajustarLasEntregas();
    }

    /**
     * Gives every order a delivery date just after its projected finish, so
     * the queue meets all of them with a thin margin.
     */
    private function ajustarLasEntregas(): void
    {
        $filas = app(GestionCronogramaService::class)->proyectar()['filas'];

        if ($filas === []) {
            throw new RuntimeException('No se pudo proyectar la cola de demostración.');
        }

        foreach ($filas as $fila) {
            $etapas = (array) $fila['etapas'];
            $entrega = CarbonImmutable::parse($etapas[array_key_last($etapas)]['fin'])->startOfDay();

            for ($margen = self::DIAS_DE_MARGEN; $margen > 0; $margen--) {
                $entrega = app(CalendarioLaboral::class)->siguienteInicio($entrega->addDay())->startOfDay();
            }

            OrdenDeProduccion::query()->whereKey($fila['orden_id'])->update(['fecha_entrega' => $entrega->toDateString()]);
        }
    }

    private function supervisor(): Usuario
    {
        return app(UsuariosService::class)->buscarPorEmail('supervisor.demo@sigpap.local')
            ?? throw new RuntimeException('Falta el usuario demo de supervisión.');
    }
}
