<?php

namespace App\Modules\Produccion\Services;

use App\Modules\Auditoria\Services\AuditoriaService;
use App\Modules\Inventario\Services\GestionArticulosService;
use App\Modules\Predictivo\Services\PrediccionDeTiemposService;
use App\Modules\Produccion\DTOs\OrdenDeSimulacion;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Enums\MotivoCambioPrioridad;
use App\Modules\Produccion\Models\LineaBaseDeCronograma;
use App\Modules\Produccion\Models\OrdenDeProduccion;
use App\Modules\Produccion\Models\RegistroPrioridad;
use App\Modules\Produccion\Queries\HojaDeRutaQuery;
use App\Modules\Produccion\Queries\PartesDiariosQuery;
use App\Modules\Usuarios\Models\Usuario;
use App\Modules\Usuarios\Services\UsuariosService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionCronogramaService
{
    private const DIAS_MINIMOS = 14;

    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly CalendarioLaboral $calendario,
        private readonly GestionArticulosService $articulos,
        private readonly HojaDeRutaQuery $hojaDeRuta,
        private readonly PartesDiariosQuery $partesDiarios,
        private readonly UsuariosService $usuarios,
        private readonly PrediccionDeTiemposService $predicciones,
    ) {}

    /**
     * How late an order finishes according to the projected schedule: the same
     * figure the Gantt draws, with each stage at its own current rate and the
     * order's place in the queue taken into account.
     *
     * @return array{fecha_entrega: string, fecha_proyectada: string, dias_retraso: int}|null null when the order is not in the schedule or has no delivery date
     */
    public function retrasoProyectado(int $ordenId): ?array
    {
        $fila = collect($this->proyectar()['filas'])->firstWhere('orden_id', $ordenId);
        $fin = $fila === null ? null : collect($fila['etapas'])->pluck('fin_en')->filter()->max();

        if ($fin === null || $fila['fecha_entrega'] === null) {
            return null;
        }

        $fechaProyectada = Carbon::parse($fin)->startOfDay();
        $fechaEntrega = Carbon::parse($fila['fecha_entrega'])->startOfDay();

        return [
            'fecha_entrega' => $fechaEntrega->toDateString(),
            'fecha_proyectada' => $fechaProyectada->toDateString(),
            'dias_retraso' => max(0, (int) $fechaEntrega->diffInDays($fechaProyectada, false)),
        ];
    }

    /**
     * @param  Collection<int, OrdenDeSimulacion>|null  $ordenesExtra
     * @param  int  $posicionExtra  1-based place of the simulated orders in the queue
     * @param  array<int, int>|null  $ordenDeIds  hypothetical queue order of real orders
     * @return array{inicio: string, hoy: string, dias: int, filas: array<int, array{orden_id:int, producto:string, estado:string, prioridad:int, fecha_entrega:string|null, reubicable:bool, conflicto_entrega:bool, cantidad_requerida:float, etapa_actual:string|null, avance:float, dias_totales:int, etapas: array<int, array{etapa_id:int, etapa:string, inicio:string, fin:string, inicio_en:string, fin_en:string, dias:int, minutos:int, segmentos: array<int, array{inicio:string, fin:string}>, producida:float, plan: array{inicio:string, fin:string}|null}>, historial: array<int, array{prioridad_anterior:int|null, prioridad_nueva:int, motivo:string, detalle:string|null, fecha:string|null, usuario:string|null}>}>}
     */
    public function proyectar(?Collection $ordenesExtra = null, int $posicionExtra = 1, ?array $ordenDeIds = null): array
    {
        $inicio = Carbon::today();
        $ordenes = OrdenDeProduccion::query()->activasEnElCronograma()->get();

        if ($ordenDeIds !== null) {
            // Hypothetical queue: the listed orders go first, in that order.
            $posiciones = array_flip($ordenDeIds);
            $ordenes = $ordenes
                ->sortBy(fn (OrdenDeProduccion $orden): int => $posiciones[$orden->id] ?? PHP_INT_MAX)
                ->values();
        }

        if ($ordenesExtra !== null && $ordenesExtra->isNotEmpty()) {
            // A simulated order takes the requested place in the queue; by
            // default it jumps ahead of every real order.
            $indice = max(0, $posicionExtra - 1);
            $ordenes = $ordenes->take($indice)
                ->concat($ordenesExtra)
                ->concat($ordenes->slice($indice))
                ->values();
        }

        $filas = $this->construirFilas($ordenes);

        $ultimoFin = collect($filas)
            ->pluck('etapas')
            ->flatten(1)
            ->pluck('fin_en')
            ->filter()
            ->max();

        $dias = $ultimoFin !== null
            ? (int) $inicio->diffInDays(Carbon::parse($ultimoFin)->startOfDay()) + 1
            : 0;

        return [
            'inicio' => $inicio->toDateString(),
            'hoy' => $inicio->toDateString(),
            'dias' => max(self::DIAS_MINIMOS, $dias),
            'filas' => $filas,
        ];
    }

    public function reordenar(
        Usuario $actor,
        OrdenDeProduccion $orden,
        int $nuevaPrioridad,
        string $motivo,
        ?string $detalle,
        bool $confirmarConflicto,
        ?string $direccionIp = null,
    ): void {
        if ($nuevaPrioridad < 1) {
            throw ValidationException::withMessages([
                'prioridad' => 'La prioridad debe ser un número mayor o igual a 1.',
            ]);
        }

        if (! in_array($motivo, MotivoCambioPrioridad::values(), true)) {
            throw ValidationException::withMessages([
                'motivo' => 'El motivo del cambio de prioridad no es válido.',
            ]);
        }

        DB::transaction(function () use ($actor, $orden, $nuevaPrioridad, $motivo, $detalle, $confirmarConflicto, $direccionIp): void {
            $orden = OrdenDeProduccion::query()->whereKey($orden->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true)) {
                throw ValidationException::withMessages([
                    'estado' => 'Las órdenes En Curso no pueden reubicarse.',
                ]);
            }

            $conflictosPrevios = $this->conflictos($this->proyectar()['filas']);
            $prioridadAnterior = (int) $orden->prioridad_actual;

            $orden->prioridad_actual = $nuevaPrioridad;
            $orden->save();

            $conflictosNuevos = array_values(array_diff($this->conflictos($this->proyectar()['filas']), $conflictosPrevios));

            if ($conflictosNuevos !== [] && ! $confirmarConflicto) {
                throw ValidationException::withMessages([
                    'conflicto' => 'El reordenamiento incumple la fecha de entrega de las órdenes: '.implode(', ', $conflictosNuevos).'.',
                ]);
            }

            RegistroPrioridad::create([
                'orden_de_produccion_id' => $orden->id,
                'usuario_id' => $actor->id,
                'prioridad_anterior' => $prioridadAnterior,
                'prioridad_nueva' => $nuevaPrioridad,
                'fecha_cambio' => now(),
                'motivo' => $motivo,
                'detalle' => $detalle,
            ]);

            $this->auditoria->registrarEvento(
                $actor->id,
                'reordenar_orden_produccion',
                ['prioridad_actual' => $prioridadAnterior],
                ['prioridad_actual' => $nuevaPrioridad, 'motivo' => $motivo, 'detalle' => $detalle],
                $direccionIp,
                OrdenDeProduccion::class,
                $orden->id,
            );
        });
    }

    /**
     * Moves an order to a place of the queue.
     *
     * The queue is sorted by priority, then delivery date, then id, and in
     * practice many orders share the same priority, so changing only the moved
     * order cannot always land it where it was asked. The orders that would end
     * up out of place get the smallest priority that keeps the new sequence;
     * the others keep theirs. Every change is registered and audited, and the
     * orders already in production never move.
     *
     * @param  int  $posicion  1-based place among the active orders
     */
    public function moverEnLaCola(
        Usuario $actor,
        int $ordenId,
        int $posicion,
        string $motivo,
        ?string $detalle,
        bool $confirmarConflicto,
        ?string $direccionIp = null,
    ): void {
        if (! in_array($motivo, MotivoCambioPrioridad::values(), true)) {
            throw ValidationException::withMessages([
                'motivo' => 'El motivo del cambio de prioridad no es válido.',
            ]);
        }

        DB::transaction(function () use ($actor, $ordenId, $posicion, $motivo, $detalle, $confirmarConflicto, $direccionIp): void {
            $cola = OrdenDeProduccion::query()->activasEnElCronograma()->lockForUpdate()->get()->values();
            $movida = $cola->firstWhere('id', $ordenId);

            if ($movida === null) {
                throw ValidationException::withMessages([
                    'orden' => 'La orden ya no está en la cola de producción.',
                ]);
            }

            if (in_array($movida->estado, EstadoOrdenProduccion::enProduccion(), true)) {
                throw ValidationException::withMessages([
                    'estado' => 'Las órdenes En Curso no pueden reubicarse.',
                ]);
            }

            $secuencia = $cola->reject(fn (OrdenDeProduccion $orden): bool => $orden->id === $ordenId)->values();
            $secuencia->splice(max(0, min($posicion, $cola->count()) - 1), 0, [$movida]);

            $nuevas = $this->prioridadesParaSecuencia($secuencia, $ordenId);
            $cambios = $secuencia->filter(fn (OrdenDeProduccion $orden): bool => $nuevas[$orden->id] !== (int) $orden->prioridad_actual);

            if ($cambios->isEmpty()) {
                throw ValidationException::withMessages([
                    'posicion' => 'La orden ya está en esa posición de la cola.',
                ]);
            }

            if ($cambios->contains(fn (OrdenDeProduccion $orden): bool => in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true))) {
                throw ValidationException::withMessages([
                    'estado' => 'Mover la orden obligaría a reubicar una orden En Curso.',
                ]);
            }

            $conflictosPrevios = $this->conflictos($this->proyectar()['filas']);

            foreach ($cambios as $orden) {
                $anterior = (int) $orden->prioridad_actual;
                $orden->prioridad_actual = $nuevas[$orden->id];
                $orden->save();
                $esLaMovida = $orden->id === $ordenId;
                $texto = $esLaMovida ? $detalle : trim(($detalle !== null ? $detalle.' ' : '')."(Renumerada al mover la orden #{$ordenId}.)");

                RegistroPrioridad::create([
                    'orden_de_produccion_id' => $orden->id,
                    'usuario_id' => $actor->id,
                    'prioridad_anterior' => $anterior,
                    'prioridad_nueva' => $nuevas[$orden->id],
                    'fecha_cambio' => now(),
                    'motivo' => $motivo,
                    'detalle' => $texto,
                ]);

                $this->auditoria->registrarEvento(
                    $actor->id,
                    'reordenar_orden_produccion',
                    ['prioridad_actual' => $anterior],
                    ['prioridad_actual' => $nuevas[$orden->id], 'motivo' => $motivo, 'detalle' => $texto],
                    $direccionIp,
                    OrdenDeProduccion::class,
                    $orden->id,
                );
            }

            $conflictosNuevos = array_values(array_diff($this->conflictos($this->proyectar()['filas']), $conflictosPrevios));

            if ($conflictosNuevos !== [] && ! $confirmarConflicto) {
                throw ValidationException::withMessages([
                    'conflicto' => 'El reordenamiento incumple la fecha de entrega de las órdenes: '.implode(', ', $conflictosNuevos).'.',
                ]);
            }
        });
    }

    /**
     * Smallest priorities that make the queue sort exactly as the sequence.
     *
     * The moved order takes the lowest value that fits after the one before it,
     * so it is the one that visibly changes; the followers only move when they
     * would otherwise end up ahead of it.
     *
     * @param  Collection<int, OrdenDeProduccion>  $secuencia
     * @return array<int, int> priority per order id
     */
    private function prioridadesParaSecuencia(Collection $secuencia, int $movidaId): array
    {
        $asignadas = [];
        $previa = null;
        $previaAsignada = 0;

        foreach ($secuencia as $orden) {
            $actual = (int) $orden->prioridad_actual;

            $minimo = $previa === null
                ? 1
                : ($this->ordenaDespues($orden, $previa) ? $previaAsignada : $previaAsignada + 1);

            $asignada = $orden->id === $movidaId ? $minimo : max($actual, $minimo);

            $asignadas[$orden->id] = $asignada;
            $previa = $orden;
            $previaAsignada = $asignada;
        }

        return $asignadas;
    }

    /**
     * Tie-break of the queue when two orders share a priority: delivery date,
     * then id.
     */
    private function ordenaDespues(OrdenDeProduccion $orden, OrdenDeProduccion $otra): bool
    {
        $fecha = $orden->fecha_entrega?->toDateString() ?? '9999-12-31';
        $fechaOtra = $otra->fecha_entrega?->toDateString() ?? '9999-12-31';

        return $fecha === $fechaOtra ? $orden->id > $otra->id : $fecha > $fechaOtra;
    }

    /**
     * @param  Collection<int, OrdenDeProduccion|OrdenDeSimulacion>  $ordenes
     * @return array<int, array{orden_id:int, producto:string, estado:string, prioridad:int, fecha_entrega:string|null, reubicable:bool, conflicto_entrega:bool, cantidad_requerida:float, etapa_actual:string|null, avance:float, dias_totales:int, etapas: array<int, array{etapa_id:int, etapa:string, inicio:string, fin:string, inicio_en:string, fin_en:string, dias:int, minutos:int, segmentos: array<int, array{inicio:string, fin:string}>, producida:float, plan: array{inicio:string, fin:string}|null}>, historial: array<int, array{prioridad_anterior:int|null, prioridad_nueva:int, motivo:string, detalle:string|null, fecha:string|null, usuario:string|null}>}>
     */
    private function construirFilas(Collection $ordenes): array
    {
        $articuloIds = $ordenes->pluck('articulo_id')->unique()->values()->all();
        $resumenes = $this->articulos->resumenesDeArticulos($articuloIds);
        $rutas = $this->hojaDeRuta->rutaPorArticulo($articuloIds);
        $primerasEtapas = $this->hojaDeRuta->primeraEtapaPorArticulo($articuloIds);
        $conformado = $this->partesDiarios->conformadoPorOrdenes($ordenes->pluck('id')->all());
        $tasas = $this->predicciones->tasaVigentePorEtapa();
        $lineasBase = LineaBaseDeCronograma::query()
            ->whereIn('orden_de_produccion_id', $ordenes->pluck('id')->all())
            ->get()
            ->groupBy('orden_de_produccion_id');

        $cursor = CarbonImmutable::instance(now());
        $filas = [];

        foreach ($ordenes as $orden) {
            $cantidad = (float) $orden->cantidad_requerida;
            $cantidadRequerida = (float) $orden->cantidad_requerida;
            $conformadoPorEtapa = $conformado[$orden->id] ?? [];
            $rutaDelProducto = $rutas[$orden->articulo_id] ?? [];

            if (in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true)) {
                $primeraEtapaId = $primerasEtapas[$orden->articulo_id] ?? null;
                $conformadoPrimera = $primeraEtapaId !== null
                    ? ($conformado[$orden->id][$primeraEtapaId] ?? 0.0)
                    : 0.0;
                $cantidad = max(0.0, round($cantidad - $conformadoPrimera, 2));
            }

            $inicio = $cursor;

            if ($orden->estado === EstadoOrdenProduccion::Pospuesta->value
                && $orden->fecha_prevista_inicio !== null
                && $orden->fecha_prevista_inicio->copy()->startOfDay()->gt($inicio)) {
                $inicio = CarbonImmutable::instance($orden->fecha_prevista_inicio)->startOfDay();
            }

            $segmentos = [];
            $ultimoFin = null;

            foreach ($rutaDelProducto as $etapa) {
                // A stage slower than standard (rate < 1) takes longer.
                $tasa = (float) ($tasas[$etapa['etapa_id']]['valor'] ?? 1.0);
                $tiempoAjustado = (float) $etapa['tiempo_por_unidad'] / max($tasa, 0.0001);
                $minutos = $cantidad * $tiempoAjustado;
                $bloques = $this->calendario->segmentos($inicio, $minutos);

                if ($bloques === []) {
                    // Zero workload: the stage still occupies an instant on the
                    // next working moment, so the Gantt can place it.
                    $instante = $this->calendario->siguienteInicio($inicio);
                    $bloques = [['inicio' => $instante, 'fin' => $instante]];
                }

                $primerInicio = $bloques[0]['inicio'];
                $finEtapa = $bloques[array_key_last($bloques)]['fin'];
                $plan = $lineasBase->get($orden->id)?->firstWhere('etapa_id', $etapa['etapa_id']);

                $segmentos[] = [
                    'etapa_id' => $etapa['etapa_id'],
                    'etapa' => $etapa['etapa'],
                    'inicio' => $primerInicio->toDateString(),
                    'fin' => $finEtapa->toDateString(),
                    'inicio_en' => $primerInicio->toDateTimeString(),
                    'fin_en' => $finEtapa->toDateTimeString(),
                    'dias' => max(1, (int) $primerInicio->startOfDay()->diffInDays($finEtapa->startOfDay()) + 1),
                    'minutos' => (int) ceil($minutos),
                    'segmentos' => array_map(fn (array $bloque): array => [
                        'inicio' => $bloque['inicio']->toDateTimeString(),
                        'fin' => $bloque['fin']->toDateTimeString(),
                    ], $bloques),
                    'producida' => round((float) ($conformadoPorEtapa[$etapa['etapa_id']] ?? 0.0), 2),
                    'plan' => $plan !== null
                        ? [
                            'inicio' => $plan->inicio_plan->toDateTimeString(),
                            'fin' => $plan->fin_plan->toDateTimeString(),
                        ]
                        : null,
                ];

                $ultimoFin = $finEtapa;
                $inicio = $finEtapa;
            }

            if ($ultimoFin !== null) {
                $cursor = $ultimoFin;
            }

            $fechaEntrega = $orden->fecha_entrega?->toDateString();
            $conformadoCompleto = $rutaDelProducto === []
                ? 0.0
                : (float) min(array_map(
                    fn (array $etapa): float => (float) ($conformadoPorEtapa[$etapa['etapa_id']] ?? 0.0),
                    $rutaDelProducto,
                ));
            $avance = $cantidadRequerida > 0
                ? round(min(100.0, ($conformadoCompleto / $cantidadRequerida) * 100), 2)
                : 0.0;
            $etapaActual = null;

            foreach ($rutaDelProducto as $etapa) {
                if ((float) ($conformadoPorEtapa[$etapa['etapa_id']] ?? 0.0) < $cantidadRequerida) {
                    $etapaActual = $etapa['etapa'];

                    break;
                }
            }

            if ($etapaActual === null && $rutaDelProducto !== []) {
                $etapaActual = $rutaDelProducto[array_key_last($rutaDelProducto)]['etapa'];
            }

            $filas[] = [
                'orden_id' => $orden->id,
                'producto' => $resumenes[$orden->articulo_id]['descripcion'] ?? '',
                'estado' => $orden->estado,
                'prioridad' => (int) $orden->prioridad_actual,
                'fecha_entrega' => $fechaEntrega,
                'reubicable' => ! in_array($orden->estado, EstadoOrdenProduccion::enProduccion(), true),
                'conflicto_entrega' => $fechaEntrega !== null
                    && $ultimoFin !== null
                    && $ultimoFin->startOfDay()->greaterThan(Carbon::parse($fechaEntrega)->startOfDay()),
                'cantidad_requerida' => $cantidadRequerida,
                'etapa_actual' => $etapaActual,
                'avance' => $avance,
                'dias_totales' => array_sum(array_column($segmentos, 'dias')),
                'etapas' => $segmentos,
            ];
        }

        $registros = RegistroPrioridad::query()
            ->whereIn('orden_de_produccion_id', $ordenes->pluck('id')->all())
            ->orderByDesc('fecha_cambio')
            ->orderByDesc('id')
            ->get();

        $usuarios = $this->usuarios->resumenesDeUsuarios(
            $registros->pluck('usuario_id')->unique()->values()->all(),
        );

        $historialPorOrden = $registros
            ->groupBy('orden_de_produccion_id')
            ->map(fn ($grupo) => $grupo->map(fn (RegistroPrioridad $registro): array => [
                'prioridad_anterior' => $registro->prioridad_anterior !== null ? (int) $registro->prioridad_anterior : null,
                'prioridad_nueva' => (int) $registro->prioridad_nueva,
                'motivo' => $registro->motivo,
                'detalle' => $registro->detalle,
                'fecha' => $registro->fecha_cambio?->toDateTimeString(),
                'usuario' => $usuarios[$registro->usuario_id]['nombre'] ?? null,
            ])->values()->all())
            ->all();

        foreach ($filas as $indice => $fila) {
            $filas[$indice]['historial'] = $historialPorOrden[$fila['orden_id']] ?? [];
        }

        return $filas;
    }

    /**
     * @param  array<int, array{orden_id:int, conflicto_entrega:bool}>  $filas
     * @return array<int, int>
     */
    private function conflictos(array $filas): array
    {
        return collect($filas)
            ->where('conflicto_entrega', true)
            ->pluck('orden_id')
            ->values()
            ->all();
    }
}
