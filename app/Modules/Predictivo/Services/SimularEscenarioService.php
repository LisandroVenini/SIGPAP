<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Predictivo\Models\EscenarioDeSimulacion;
use App\Modules\Predictivo\Services\Recomendaciones\FirmaDeCola;
use App\Modules\Produccion\DTOs\OrdenDeSimulacion;
use App\Modules\Produccion\Enums\EstadoOrdenProduccion;
use App\Modules\Produccion\Services\GestionCronogramaService;
use Carbon\CarbonImmutable;

/**
 * CU-PRED-04: simulate an urgent order.
 *
 * The module inserts an unsaved order into the real projection, at the position
 * the user picks (the front of the queue by default), and compares both schedules. It never touches production: the only write is its
 * own `EscenarioDeSimulacion`.
 */
class SimularEscenarioService
{
    public function __construct(
        private readonly GestionCronogramaService $cronograma,
        private readonly FirmaDeCola $firma,
    ) {}

    /**
     * Simulates the order and keeps the scenario.
     *
     * @return array{escenario_id: int|null, viable: bool, motivo: string|null, firma_cola: string|null, pedido: array{articulo_id: int, articulo: string|null, cantidad: float, fecha_limite: string, fecha_fin_proyectada: string|null, posicion: int}, retrasos: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int, incumple_entrega: bool}>, impacto_proyectado: float, cronograma: array{inicio: string, hoy: string, dias: int, filas: array<int, array<string, mixed>>}|null}
     */
    public function simular(int $articuloId, float $cantidad, string $fechaLimite, int $posicion = 1): array
    {
        $resultado = $this->calcular($articuloId, $cantidad, $fechaLimite, $posicion);

        if ($resultado['motivo'] === 'articulo_sin_ruta') {
            return $resultado;
        }

        $escenario = EscenarioDeSimulacion::query()->create([
            'articulo_id' => $articuloId,
            'cantidad_ficticia' => $cantidad,
            'fecha_limite' => $fechaLimite,
            'prioridad' => $resultado['pedido']['posicion'],
            'impacto_proyectado' => $resultado['impacto_proyectado'],
        ]);

        return [...$resultado, 'escenario_id' => (int) $escenario->id];
    }

    /**
     * Simulates the order without keeping anything, so other positions can be
     * tried freely.
     *
     * @return array{escenario_id: int|null, viable: bool, motivo: string|null, firma_cola: string|null, pedido: array{articulo_id: int, articulo: string|null, cantidad: float, fecha_limite: string, fecha_fin_proyectada: string|null, posicion: int}, retrasos: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int, incumple_entrega: bool}>, impacto_proyectado: float, cronograma: array{inicio: string, hoy: string, dias: int, filas: array<int, array<string, mixed>>}|null}
     */
    public function calcular(int $articuloId, float $cantidad, string $fechaLimite, int $posicion = 1): array
    {
        $ficticia = $this->ordenFicticia($articuloId, $cantidad, $fechaLimite);
        $posicion = max(1, $posicion);

        $base = $this->cronograma->proyectar();
        $simulada = $this->cronograma->proyectar(collect([$ficticia]), $posicion);

        $filaPedido = collect($simulada['filas'])->firstWhere('orden_id', $ficticia->id);
        $finPedido = $filaPedido !== null ? $this->fechaFin($filaPedido) : null;

        if ($finPedido === null) {
            return [
                'escenario_id' => null,
                'viable' => false,
                'motivo' => 'articulo_sin_ruta',
                'firma_cola' => null,
                'pedido' => [
                    'articulo_id' => $articuloId,
                    'articulo' => $filaPedido['producto'] ?? null,
                    'cantidad' => $cantidad,
                    'fecha_limite' => $fechaLimite,
                    'fecha_fin_proyectada' => null,
                    'posicion' => $posicion,
                ],
                'retrasos' => [],
                'impacto_proyectado' => 0.0,
                'cronograma' => null,
            ];
        }

        $limite = CarbonImmutable::parse($fechaLimite)->startOfDay();
        // Finishing during the deadline day still meets it.
        $viable = $finPedido->startOfDay()->lessThanOrEqualTo($limite);

        $basePorOrden = collect($base['filas'])->keyBy('orden_id');
        $retrasos = [];
        $impacto = 0.0;

        foreach ($simulada['filas'] as $fila) {
            if ($fila['orden_id'] === $ficticia->id) {
                continue;
            }

            $filaBase = $basePorOrden->get($fila['orden_id']);
            $finBase = $filaBase !== null ? $this->fechaFin($filaBase) : null;
            $finSimulado = $this->fechaFin($fila);

            if ($finBase === null || $finSimulado === null) {
                continue;
            }

            $dias = (int) ceil(
                ($finSimulado->startOfDay()->getTimestamp() - $finBase->startOfDay()->getTimestamp()) / 86_400,
            );

            if ($dias > 0) {
                $retrasos[] = [
                    'orden_id' => (int) $fila['orden_id'],
                    'producto' => (string) $fila['producto'],
                    'fecha_entrega' => $fila['fecha_entrega'],
                    'dias_retraso' => $dias,
                    'incumple_entrega' => $this->incumpleAhora($fila['fecha_entrega'], $finBase, $finSimulado),
                ];
                $impacto += $dias;
            }
        }

        usort($retrasos, fn (array $a, array $b): int => $b['dias_retraso'] <=> $a['dias_retraso']);

        return [
            'escenario_id' => null,
            'viable' => $viable,
            'motivo' => $viable ? null : 'no_llega_a_la_fecha_limite',
            'firma_cola' => $this->firma->desde($base['filas']),
            'pedido' => [
                'articulo_id' => $articuloId,
                'articulo' => $filaPedido['producto'] ?? null,
                'cantidad' => $cantidad,
                'fecha_limite' => $fechaLimite,
                'fecha_fin_proyectada' => $finPedido->toDateString(),
                'posicion' => $posicion,
            ],
            'retrasos' => $retrasos,
            'impacto_proyectado' => round($impacto, 2),
            'cronograma' => $this->cronogramaSimulado($simulada, $ficticia->id),
        ];
    }

    /**
     * The real queue the simulated order can be placed in, front to back.
     *
     * @return array<int, array{posicion: int, orden_id: int, producto: string}>
     */
    public function cola(): array
    {
        return collect($this->cronograma->proyectar()['filas'])
            ->values()
            ->map(fn (array $fila, int $indice): array => [
                'posicion' => $indice + 1,
                'orden_id' => (int) $fila['orden_id'],
                'producto' => (string) $fila['producto'],
            ])
            ->all();
    }

    /**
     * The simulated schedule, with the simulated order labelled so the Gantt
     * shows where it would land and how the others shift around it.
     *
     * @param  array{inicio: string, hoy: string, dias: int, filas: array<int, array<string, mixed>>}  $simulada
     * @return array{inicio: string, hoy: string, dias: int, filas: array<int, array<string, mixed>>}
     */
    private function cronogramaSimulado(array $simulada, int $ordenFicticiaId): array
    {
        $simulada['filas'] = array_map(function (array $fila) use ($ordenFicticiaId): array {
            if ((int) $fila['orden_id'] === $ordenFicticiaId) {
                $fila['producto'] = 'Pedido simulado · '.$fila['producto'];
            }

            return $fila;
        }, $simulada['filas']);

        return $simulada;
    }

    private function ordenFicticia(int $articuloId, float $cantidad, string $fechaLimite): OrdenDeSimulacion
    {
        // Never persisted: a negative key keeps it out of the real data.
        return new OrdenDeSimulacion(
            id: -1,
            articulo_id: $articuloId,
            cantidad_requerida: $cantidad,
            estado: EstadoOrdenProduccion::Pendiente->value,
            fecha_entrega: CarbonImmutable::parse($fechaLimite)->startOfDay(),
            prioridad_actual: 1,
        );
    }

    /**
     * True when the order met its delivery date and the simulated order makes
     * it miss it.
     */
    private function incumpleAhora(?string $fechaEntrega, CarbonImmutable $finBase, CarbonImmutable $finSimulado): bool
    {
        if ($fechaEntrega === null) {
            return false;
        }

        $entrega = CarbonImmutable::parse($fechaEntrega)->startOfDay();

        return $finBase->startOfDay()->lessThanOrEqualTo($entrega)
            && $finSimulado->startOfDay()->greaterThan($entrega);
    }

    /**
     * @param  array{etapas: array<int, array{fin_en: string}>}  $fila
     */
    private function fechaFin(array $fila): ?CarbonImmutable
    {
        $fin = collect($fila['etapas'])->pluck('fin_en')->filter()->max();

        return $fin !== null ? CarbonImmutable::parse($fin) : null;
    }
}
