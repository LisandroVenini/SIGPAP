<?php

namespace App\Modules\Produccion\Database\Seeders\Demo;

use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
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
 * Demo queue for the recommendations center (R1): a long order sits in front of
 * a short one that is due sooner, so the short one is late until it moves up.
 * Moving it up barely hurts the long order, which has plenty of room.
 *
 * Any order already in the queue (the supply scenario's large order) is sent to
 * the back. Run it on top of the base catalog.
 */
class ColaConAtrasoDemoSeeder extends Seeder
{
    public const SKU_DE_LA_ORDEN_LARGA = 'PT-002';

    public const CANTIDAD_DE_LA_ORDEN_LARGA = 60.0;

    public const SKU_DE_LA_ORDEN_CORTA = 'PT-004';

    public const CANTIDAD_DE_LA_ORDEN_CORTA = 100.0;

    /** Working days between the finish of each order and its delivery date, once the short one goes first. */
    public const DIAS_DE_MARGEN_DE_LA_CORTA = 1;

    public const DIAS_DE_MARGEN_DE_LA_LARGA = 5;

    public function run(): void
    {
        $actor = $this->supervisor();
        $articulos = app(GestionArticulosService::class)->porSku([self::SKU_DE_LA_ORDEN_LARGA, self::SKU_DE_LA_ORDEN_CORTA]);

        $planificacion = PlanificacionDeProduccion::query()->firstOrCreate(
            ['nombre' => 'Cola con atraso'],
            [
                'fecha_inicio' => today()->startOfWeek()->toDateString(),
                'fecha_fin' => today()->startOfWeek()->addDays(6)->toDateString(),
            ],
        );

        foreach ([
            [self::SKU_DE_LA_ORDEN_LARGA, self::CANTIDAD_DE_LA_ORDEN_LARGA],
            [self::SKU_DE_LA_ORDEN_CORTA, self::CANTIDAD_DE_LA_ORDEN_CORTA],
        ] as [$sku, $cantidad]) {
            app(GestionOrdenesDeProduccionService::class)->crear(
                $actor,
                $planificacion->id,
                today()->addDays(90)->toDateString(),
                [['articulo_id' => $articulos[$sku]['id'], 'cantidad' => $cantidad]],
                ModoDeAltaOrden::Todas,
            );
        }

        $larga = $this->orden($articulos[self::SKU_DE_LA_ORDEN_LARGA]['id'], self::CANTIDAD_DE_LA_ORDEN_LARGA);
        $corta = $this->orden($articulos[self::SKU_DE_LA_ORDEN_CORTA]['id'], self::CANTIDAD_DE_LA_ORDEN_CORTA);

        OrdenDeProduccion::query()->whereIn('estado', EstadoOrdenProduccion::activos())->update(['prioridad_actual' => 3]);
        OrdenDeProduccion::query()->whereKey($larga->id)->update(['prioridad_actual' => 1]);
        OrdenDeProduccion::query()->whereKey($corta->id)->update(['prioridad_actual' => 2]);

        $this->ajustarLasEntregas($larga, $corta);
    }

    /**
     * Move the last order of the queue to the front, the way someone would do
     * it from the production schedule, so the recommendations calculated
     * before no longer describe the queue.
     */
    public function cambiarLaCola(Usuario $actor): void
    {
        $ultima = OrdenDeProduccion::query()->activasEnElCronograma()->get()->last()
            ?? throw new RuntimeException('No hay órdenes en la cola de demostración.');

        app(GestionCronogramaService::class)->reordenar(
            $actor,
            $ultima,
            1,
            MotivoCambioPrioridad::DecisionGerencial->value,
            'Cambio hecho desde el cronograma, fuera del centro de recomendaciones.',
            true,
        );
    }

    /**
     * Each order is due just after it would finish with the short one first:
     * with the long one first, the short one is late.
     */
    private function ajustarLasEntregas(OrdenDeProduccion $larga, OrdenDeProduccion $corta): void
    {
        $filas = collect(app(GestionCronogramaService::class)->proyectar(null, 1, [$corta->id, $larga->id])['filas'])
            ->keyBy('orden_id');

        OrdenDeProduccion::query()->whereKey($corta->id)->update([
            'fecha_entrega' => $this->entrega($filas->get($corta->id), self::DIAS_DE_MARGEN_DE_LA_CORTA),
        ]);
        OrdenDeProduccion::query()->whereKey($larga->id)->update([
            'fecha_entrega' => $this->entrega($filas->get($larga->id), self::DIAS_DE_MARGEN_DE_LA_LARGA),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $fila
     */
    private function entrega(?array $fila, int $diasHabiles): string
    {
        $etapas = (array) ($fila['etapas'] ?? []);

        if ($etapas === []) {
            throw new RuntimeException('No se pudo proyectar la cola de demostración.');
        }

        $entrega = CarbonImmutable::parse($etapas[array_key_last($etapas)]['fin'])->startOfDay();

        for ($dia = 0; $dia < $diasHabiles; $dia++) {
            $entrega = app(CalendarioLaboral::class)->siguienteInicio($entrega->addDay())->startOfDay();
        }

        return $entrega->toDateString();
    }

    private function orden(int $articuloId, float $cantidad): OrdenDeProduccion
    {
        return OrdenDeProduccion::query()
            ->where('articulo_id', $articuloId)
            ->where('cantidad_requerida', $cantidad)
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function supervisor(): Usuario
    {
        return app(UsuariosService::class)->buscarPorEmail('supervisor.demo@sigpap.local')
            ?? throw new RuntimeException('Falta el usuario demo de supervisión.');
    }
}
