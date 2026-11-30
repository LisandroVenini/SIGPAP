<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Produccion\Services\GestionCronogramaService;
use Carbon\CarbonImmutable;

/**
 * CU-PRED-06: suggest queue moves that reduce delivery delays.
 *
 * It never changes production. For the most delayed orders it tries a few
 * earlier positions on the real projection and keeps the move that lowers the
 * total delay the most, naming the orders it would push back.
 */
class RecomendarReordenamientosService
{
    private const MAX_ORDENES = 3;

    public function __construct(private readonly GestionCronogramaService $cronograma) {}

    /**
     * @return array<int, array{orden_id: int, producto: string, posicion_actual: int, posicion_sugerida: int, fecha_entrega: string|null, inicio_sugerido: string|null, dias_retraso_antes: int, dias_retraso_despues: int, dias_netos_recuperados: int, perjudicadas: array<int, array{orden_id: int, producto: string, dias_extra: int}>, mensaje: string}>
     */
    public function recomendar(): array
    {
        $cola = collect($this->cronograma->proyectar()['filas'])->values();
        $retrasosBase = $this->retrasos($cola->all());
        $totalBase = array_sum($retrasosBase);

        if ($totalBase === 0) {
            return [];
        }

        $ids = $cola->pluck('orden_id')->map(fn ($id): int => (int) $id)->all();
        $candidatas = $cola
            ->filter(fn (array $fila, int $indice): bool => $indice > 0
                && $fila['reubicable']
                && ($retrasosBase[(int) $fila['orden_id']] ?? 0) > 0)
            ->sortByDesc(fn (array $fila): int => $retrasosBase[(int) $fila['orden_id']])
            ->take(self::MAX_ORDENES);

        $recomendaciones = [];

        foreach ($candidatas as $indice => $fila) {
            $mejor = $this->mejorMovimiento($cola->all(), $ids, (int) $indice, $retrasosBase, $totalBase);

            if ($mejor !== null) {
                $recomendaciones[] = $mejor;
            }
        }

        usort($recomendaciones, fn (array $a, array $b): int => $b['dias_netos_recuperados'] <=> $a['dias_netos_recuperados']);

        return $recomendaciones;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cola
     * @param  array<int, int>  $ids
     * @param  array<int, int>  $retrasosBase
     * @return array<string, mixed>|null
     */
    private function mejorMovimiento(array $cola, array $ids, int $indice, array $retrasosBase, int $totalBase): ?array
    {
        $fila = $cola[$indice];
        $mejor = null;

        foreach ($this->posicionesCandidatas($cola, $indice) as $posicion) {
            $nuevaCola = $ids;
            array_splice($nuevaCola, $indice, 1);
            array_splice($nuevaCola, $posicion - 1, 0, [(int) $fila['orden_id']]);

            $filas = $this->cronograma->proyectar(null, 1, $nuevaCola)['filas'];
            $retrasos = $this->retrasos($filas);
            $total = array_sum($retrasos);

            if ($total < $totalBase && ($mejor === null || $total < $mejor['total'])) {
                $mejor = ['posicion' => $posicion, 'total' => $total, 'filas' => $filas, 'retrasos' => $retrasos];
            }
        }

        if ($mejor === null) {
            return null;
        }

        return $this->armar($fila, $indice, $mejor, $retrasosBase, $totalBase);
    }

    /**
     * Positions ahead of the order it could take: the front, the place its due
     * date calls for and the one in between. It never jumps a started order.
     *
     * @param  array<int, array<string, mixed>>  $cola
     * @return array<int, int>
     */
    private function posicionesCandidatas(array $cola, int $indice): array
    {
        $minima = 1;

        foreach (array_slice($cola, 0, $indice, true) as $posicionPrevia => $previa) {
            if (! $previa['reubicable']) {
                $minima = $posicionPrevia + 2;
            }
        }

        $porFecha = $minima;
        foreach (array_slice($cola, $minima - 1, $indice - $minima + 1, true) as $posicionPrevia => $previa) {
            if ($previa['fecha_entrega'] !== null && $previa['fecha_entrega'] > ($cola[$indice]['fecha_entrega'] ?? '9999-12-31')) {
                $porFecha = $posicionPrevia + 1;
                break;
            }
        }

        $maxima = $indice;

        return collect([$minima, $porFecha, intdiv($minima + $maxima, 2)])
            ->filter(fn (int $posicion): bool => $posicion >= $minima && $posicion <= $maxima)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $fila
     * @param  array{posicion: int, total: int, filas: array<int, array<string, mixed>>, retrasos: array<int, int>}  $mejor
     * @param  array<int, int>  $retrasosBase
     * @return array<string, mixed>
     */
    private function armar(array $fila, int $indice, array $mejor, array $retrasosBase, int $totalBase): array
    {
        $ordenId = (int) $fila['orden_id'];
        $filasNuevas = collect($mejor['filas']);
        $propia = $filasNuevas->firstWhere('orden_id', $ordenId);
        $inicio = collect($propia['etapas'] ?? [])->pluck('inicio_en')->filter()->min();

        $perjudicadas = $filasNuevas
            ->filter(fn (array $otra): bool => (int) $otra['orden_id'] !== $ordenId
                && ($mejor['retrasos'][(int) $otra['orden_id']] ?? 0) > ($retrasosBase[(int) $otra['orden_id']] ?? 0))
            ->map(fn (array $otra): array => [
                'orden_id' => (int) $otra['orden_id'],
                'producto' => (string) $otra['producto'],
                'dias_extra' => $mejor['retrasos'][(int) $otra['orden_id']] - ($retrasosBase[(int) $otra['orden_id']] ?? 0),
            ])
            ->values()
            ->all();

        $antes = $retrasosBase[$ordenId];
        $despues = $mejor['retrasos'][$ordenId] ?? 0;
        $neto = $totalBase - $mejor['total'];
        $inicioSugerido = $inicio !== null ? CarbonImmutable::parse($inicio)->toDateString() : null;

        $mensaje = "Adelantar la orden #{$ordenId} ({$fila['producto']}) a la posición {$mejor['posicion']}"
            .($inicioSugerido !== null ? " para empezar el {$inicioSugerido}" : '')
            ." baja su retraso de {$antes} a {$despues} días y recupera {$neto} días en total.";

        if ($perjudicadas !== []) {
            $mensaje .= ' Retrasaría: '.collect($perjudicadas)
                ->map(fn (array $otra): string => "#{$otra['orden_id']} (+{$otra['dias_extra']} d)")
                ->implode(', ').'.';
        }

        return [
            'orden_id' => $ordenId,
            'producto' => (string) $fila['producto'],
            'posicion_actual' => $indice + 1,
            'posicion_sugerida' => $mejor['posicion'],
            'fecha_entrega' => $fila['fecha_entrega'],
            'inicio_sugerido' => $inicioSugerido,
            'dias_retraso_antes' => $antes,
            'dias_retraso_despues' => $despues,
            'dias_netos_recuperados' => $neto,
            'perjudicadas' => $perjudicadas,
            'mensaje' => $mensaje,
        ];
    }

    /**
     * Delay in days of each order against its delivery date.
     *
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<int, int>
     */
    private function retrasos(array $filas): array
    {
        $retrasos = [];

        foreach ($filas as $fila) {
            $fin = collect($fila['etapas'])->pluck('fin_en')->filter()->max();

            if ($fin === null || $fila['fecha_entrega'] === null) {
                $retrasos[(int) $fila['orden_id']] = 0;

                continue;
            }

            $dias = (int) ceil(
                (CarbonImmutable::parse($fin)->startOfDay()->getTimestamp()
                    - CarbonImmutable::parse($fila['fecha_entrega'])->startOfDay()->getTimestamp()) / 86_400,
            );

            $retrasos[(int) $fila['orden_id']] = max(0, $dias);
        }

        return $retrasos;
    }
}
