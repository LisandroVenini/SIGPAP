<?php

namespace App\Modules\Produccion\Database\Seeders\Demo;

use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Produccion\Database\Seeders\ProduccionSeeder;
use App\Modules\Produccion\Enums\ModoDeAltaOrden;
use App\Modules\Produccion\Models\AsignacionDeEtapa;
use App\Modules\Produccion\Models\Operario;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\PlanificacionDeProduccion;
use App\Modules\Produccion\Services\CalendarioLaboral;
use App\Modules\Produccion\Services\GestionCronogramaService;
use App\Modules\Produccion\Services\GestionOrdenesDeProduccionService;
use App\Modules\Produccion\Services\GestionPartesDiariosService;
use App\Modules\Produccion\Services\GestionRecursosDeOrdenService;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Demo scenario for the "predictive bottleneck" process (P1).
 *
 * `run()` leaves one order in progress whose cutting stage is slowing down but
 * still meets the delivery date. `registrarParteFlojo()` then records one weak
 * daily part through the real service, which is what triggers the recalculation.
 *
 * Run it on top of the base catalog (a fresh `ReinicioDeDatosSeeder`).
 */
class CuelloDeBotellaDemoSeeder extends ProduccionSeeder
{
    public const SKU_DEL_PRODUCTO = 'PT-004';

    public const CANTIDAD = 1000.0;

    /** Share of the standard daily capacity reached on each previous working day, oldest first. */
    public const TASAS_PREVIAS = [1.0, 0.98, 0.96, 0.94];

    /** Share of the standard daily capacity reached by the part recorded on stage. */
    public const TASA_DEL_PARTE_FLOJO = 0.2;

    /** Working days of margin between the projected finish and the delivery date. */
    public const DIAS_DE_MARGEN = 1;

    public function run(): void
    {
        $actor = $this->supervisor();
        $producto = $this->producto();
        $hoy = $this->ultimoDiaHabil();

        $planificacion = PlanificacionDeProduccion::query()->firstOrCreate(
            ['nombre' => 'Semana en curso'],
            [
                'fecha_inicio' => $hoy->startOfWeek()->toDateString(),
                'fecha_fin' => $hoy->startOfWeek()->addDays(6)->toDateString(),
            ],
        );

        app(GestionOrdenesDeProduccionService::class)->crear(
            $actor,
            $planificacion->id,
            $hoy->addDays(60)->toDateString(),
            [['articulo_id' => $producto['id'], 'cantidad' => self::CANTIDAD]],
            ModoDeAltaOrden::Todas,
        );

        $orden = $this->orden();

        app(GestionRecursosDeOrdenService::class)->asignar(
            $actor,
            $orden,
            Operario::query()->orderBy('id')->limit(2)->pluck('id')->all(),
            $this->maquinariasQueCubrenLaRuta($orden),
        );
        app(GestionRecursosDeOrdenService::class)->iniciar($actor, $orden);

        foreach (self::TASAS_PREVIAS as $indice => $tasa) {
            $dia = $this->diaHabilAnterior($hoy, count(self::TASAS_PREVIAS) - $indice);

            $this->registrarParte($actor, $orden, $dia, $tasa, 'Producción del día.');
        }

        $this->ajustarLaEntrega($orden);

        $this->command?->info('Escenario de cuello de botella preparado: orden #'.$orden->id.'.');
    }

    /**
     * Record the weak daily part of the demonstration and return its date.
     */
    public function registrarParteFlojo(): CarbonImmutable
    {
        $dia = $this->ultimoDiaHabil();

        $this->registrarParte(
            $this->supervisor(),
            $this->orden(),
            $dia,
            self::TASA_DEL_PARTE_FLOJO,
            'Falla en la sierra: producción reducida.',
        );

        return $dia;
    }

    /**
     * Sets the delivery date just after the projected finish, so the order
     * meets it with a thin margin and any slowdown breaks it.
     */
    private function ajustarLaEntrega(OrdenDeProduccion $orden): void
    {
        $fila = collect(app(GestionCronogramaService::class)->proyectar()['filas'])
            ->firstWhere('orden_id', $orden->id);
        $etapas = (array) ($fila['etapas'] ?? []);

        if ($etapas === []) {
            throw new RuntimeException('No se pudo proyectar la orden de demostración.');
        }

        $fin = CarbonImmutable::parse($etapas[array_key_last($etapas)]['fin'])->startOfDay();
        $entrega = $fin;

        for ($margen = self::DIAS_DE_MARGEN; $margen > 0; $margen--) {
            $entrega = app(CalendarioLaboral::class)->siguienteInicio($entrega->addDay())->startOfDay();
        }

        $orden->update(['fecha_entrega' => $entrega->toDateString()]);
    }

    private function registrarParte(Usuario $actor, OrdenDeProduccion $orden, CarbonImmutable $dia, float $tasa, string $observaciones): void
    {
        $etapa = AsignacionDeEtapa::query()
            ->where('articulo_id', $orden->articulo_id)
            ->ordenadas()
            ->firstOrFail();

        $capacidad = app(CalendarioLaboral::class)->minutosDelDia($dia) / (float) $etapa->tiempo_por_unidad;

        app(GestionPartesDiariosService::class)->registrar(
            $actor,
            $orden,
            $etapa->etapa_id,
            $this->maquinariaDeLaEtapa($orden, $etapa->etapa_id),
            $dia->toDateString(),
            (float) floor($capacidad * $tasa),
            $observaciones,
        );
    }

    private function supervisor(): Usuario
    {
        return app(UsuariosService::class)->buscarPorEmail('supervisor.demo@sigpap.local')
            ?? throw new RuntimeException('Falta el usuario demo de supervisión.');
    }

    /**
     * @return array{id: int, codigo_sku: string, descripcion: string}
     */
    private function producto(): array
    {
        return app(GestionArticulosService::class)->porSku([self::SKU_DEL_PRODUCTO])[self::SKU_DEL_PRODUCTO]
            ?? throw new RuntimeException('Falta el producto del catálogo base.');
    }

    private function orden(): OrdenDeProduccion
    {
        return OrdenDeProduccion::query()
            ->where('articulo_id', $this->producto()['id'])
            ->where('cantidad_requerida', self::CANTIDAD)
            ->orderByDesc('id')
            ->firstOrFail();
    }

    /** Today, or the last working day before it when today is not one. */
    private function ultimoDiaHabil(): CarbonImmutable
    {
        $dia = CarbonImmutable::today();

        while (! app(CalendarioLaboral::class)->esHabil($dia)) {
            $dia = $dia->subDay();
        }

        return $dia;
    }

    private function diaHabilAnterior(CarbonImmutable $desde, int $cantidad): CarbonImmutable
    {
        $dia = $desde;

        while ($cantidad > 0) {
            $dia = $dia->subDay();

            if (app(CalendarioLaboral::class)->esHabil($dia)) {
                $cantidad--;
            }
        }

        return $dia;
    }
}
