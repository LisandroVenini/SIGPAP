<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Carbon\CarbonImmutable;

/**
 * R3: tells whether an urgent order is worth accepting.
 *
 * It takes a simulation and compares it with the other positions the order
 * could take in the queue. It decides on three facts: the order reaches its
 * deadline, no delivery that is met today gets missed, and the domino effect
 * stays under the tolerance. The accept verdicts are kept as recommendations
 * so the decision is made by a person and stays on record.
 */
class VeredictoDePedidoUrgenteService
{
    public const ACEPTAR = 'aceptar';

    public const ACEPTAR_CON_CONDICIONES = 'aceptar_con_condiciones';

    public const RECHAZAR = 'rechazar';

    public const NO_EVALUABLE = 'no_evaluable';

    public function __construct(
        private readonly SimularEscenarioService $simulador,
        private readonly GestionRecomendacionesService $recomendaciones,
        private readonly ParametroGlobalService $parametros,
    ) {}

    /**
     * @param  array<string, mixed>  $resultado  what `SimularEscenarioService::simular` returned
     * @return array{veredicto: string, titulo: string, mensaje: string, posicion_evaluada: int, mejor_posicion: int|null, fecha_minima_viable: string|null, ordenes_a_renegociar: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int}>, impacto_dias: float, tolerancia_dias: int, alternativas: array<int, array<string, mixed>>, recomendacion_id: int|null}
     */
    public function evaluar(array $resultado): array
    {
        $tolerancia = $this->tolerancia();
        $pedido = $resultado['pedido'];
        $elegida = (int) $pedido['posicion'];

        if ($resultado['motivo'] === 'articulo_sin_ruta') {
            return $this->armar(self::NO_EVALUABLE, 'No se puede evaluar', 'El artículo no tiene hoja de ruta: no hay forma de proyectar cuándo se produciría.', $elegida, null, null, [], 0.0, $tolerancia, []);
        }

        $evaluaciones = $this->evaluarPosiciones($resultado, $elegida);
        $actual = $evaluaciones[$elegida];
        $mejor = $this->mejorAlternativa($evaluaciones, $elegida);
        $limite = (string) $pedido['fecha_limite'];

        if ($this->cumple($actual, $tolerancia)) {
            $veredicto = $this->armar(
                self::ACEPTAR,
                'Aceptar el pedido',
                "Llega el {$actual['fin']} (límite {$limite}) sin atrasar ninguna entrega comprometida.",
                $elegida,
                null,
                null,
                [],
                $actual['impacto'],
                $tolerancia,
                $evaluaciones,
            );

            return $this->registrar($resultado, $veredicto);
        }

        if ($actual['viable'] || $mejor !== null) {
            $mensaje = $actual['viable']
                ? $this->mensajeDeCondiciones($actual, $tolerancia)
                : "En la posición {$elegida} no llega al límite ({$actual['fin']} contra {$limite}).";

            if ($mejor !== null) {
                $mensaje .= " En la posición {$mejor['posicion']} llega el {$mejor['fin']}"
                    .($mejor['nuevos'] === 0 ? ' sin romper entregas comprometidas.' : " y rompe {$mejor['nuevos']} entrega(s).");
            }

            $veredicto = $this->armar(
                self::ACEPTAR_CON_CONDICIONES,
                'Aceptar con condiciones',
                $mensaje,
                $elegida,
                $mejor['posicion'] ?? null,
                null,
                $actual['afectadas'],
                $actual['impacto'],
                $tolerancia,
                $evaluaciones,
            );

            return $this->registrar($resultado, $veredicto);
        }

        $minima = collect($evaluaciones)->pluck('fin')->filter()->min();

        return $this->armar(
            self::RECHAZAR,
            'Rechazar el pedido',
            "No llega al límite ({$limite}) en ninguna posición."
                .($minima !== null ? " La fecha mínima viable es el {$minima}." : ''),
            $elegida,
            null,
            $minima,
            [],
            $actual['impacto'],
            $tolerancia,
            $evaluaciones,
        );
    }

    /**
     * @param  array<string, mixed>  $resultado
     * @return array<int, array{posicion: int, viable: bool, fin: string|null, nuevos: int, impacto: float, afectadas: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int}>}>
     */
    private function evaluarPosiciones(array $resultado, int $elegida): array
    {
        $pedido = $resultado['pedido'];
        $posiciones = count($resultado['cronograma']['filas'] ?? []);
        $evaluaciones = [$elegida => $this->resumen($resultado, $elegida)];

        foreach (range(1, min(max($posiciones, 1), $this->maximoDePosiciones())) as $posicion) {
            if ($posicion === $elegida) {
                continue;
            }

            $calculo = $this->simulador->calcular(
                (int) $pedido['articulo_id'],
                (float) $pedido['cantidad'],
                (string) $pedido['fecha_limite'],
                $posicion,
            );

            $evaluaciones[$posicion] = $this->resumen($calculo, $posicion);
        }

        ksort($evaluaciones);

        return $evaluaciones;
    }

    /**
     * @param  array<string, mixed>  $calculo
     * @return array{posicion: int, viable: bool, fin: string|null, nuevos: int, impacto: float, afectadas: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int}>}
     */
    private function resumen(array $calculo, int $posicion): array
    {
        $afectadas = collect($calculo['retrasos'])
            ->where('incumple_entrega', true)
            ->map(fn (array $retraso): array => [
                'orden_id' => $retraso['orden_id'],
                'producto' => $retraso['producto'],
                'fecha_entrega' => $retraso['fecha_entrega'],
                'dias_retraso' => $retraso['dias_retraso'],
            ])
            ->values()
            ->all();

        return [
            'posicion' => $posicion,
            'viable' => (bool) $calculo['viable'],
            'fin' => $calculo['pedido']['fecha_fin_proyectada'],
            'nuevos' => count($afectadas),
            'impacto' => (float) $calculo['impacto_proyectado'],
            'afectadas' => $afectadas,
        ];
    }

    /**
     * @param  array{viable: bool, nuevos: int, impacto: float}  $evaluacion
     */
    private function cumple(array $evaluacion, int $tolerancia): bool
    {
        return $evaluacion['viable'] && $evaluacion['nuevos'] === 0 && $evaluacion['impacto'] <= $tolerancia;
    }

    /**
     * The best viable position other than the chosen one, only when it is
     * better than the chosen one.
     *
     * @param  array<int, array{posicion: int, viable: bool, fin: string|null, nuevos: int, impacto: float, afectadas: array<int, mixed>}>  $evaluaciones
     * @return array{posicion: int, viable: bool, fin: string|null, nuevos: int, impacto: float, afectadas: array<int, mixed>}|null
     */
    private function mejorAlternativa(array $evaluaciones, int $elegida): ?array
    {
        $clave = fn (array $evaluacion): array => [
            $evaluacion['viable'] ? 0 : 1,
            $evaluacion['nuevos'],
            $evaluacion['impacto'],
            $evaluacion['posicion'],
        ];

        $candidatas = collect($evaluaciones)
            ->reject(fn (array $evaluacion): bool => $evaluacion['posicion'] === $elegida || ! $evaluacion['viable'])
            ->sortBy(fn (array $evaluacion): array => $clave($evaluacion))
            ->values();

        $mejor = $candidatas->first();

        if ($mejor === null) {
            return null;
        }

        $actual = $evaluaciones[$elegida];

        if ($actual['viable'] && $clave($mejor) >= $clave($actual)) {
            return null;
        }

        return $mejor;
    }

    /**
     * @param  array{nuevos: int, impacto: float, afectadas: array<int, array{orden_id: int, dias_retraso: int}>}  $evaluacion
     */
    private function mensajeDeCondiciones(array $evaluacion, int $tolerancia): string
    {
        if ($evaluacion['nuevos'] > 0) {
            $ordenes = collect($evaluacion['afectadas'])
                ->map(fn (array $orden): string => "#{$orden['orden_id']} (+{$orden['dias_retraso']} d)")
                ->implode(', ');

            return "Solo conviene si se renegocian las entregas de {$ordenes}.";
        }

        return "El efecto dominó suma {$evaluacion['impacto']} días y supera la tolerancia de {$tolerancia}.";
    }

    /**
     * @param  array<int, array<string, mixed>>  $alternativas
     * @param  array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int}>  $aRenegociar
     * @return array{veredicto: string, titulo: string, mensaje: string, posicion_evaluada: int, mejor_posicion: int|null, fecha_minima_viable: string|null, ordenes_a_renegociar: array<int, array{orden_id: int, producto: string, fecha_entrega: string|null, dias_retraso: int}>, impacto_dias: float, tolerancia_dias: int, alternativas: array<int, array<string, mixed>>, recomendacion_id: int|null}
     */
    private function armar(
        string $veredicto,
        string $titulo,
        string $mensaje,
        int $elegida,
        ?int $mejorPosicion,
        ?string $fechaMinima,
        array $aRenegociar,
        float $impacto,
        int $tolerancia,
        array $alternativas,
    ): array {
        return [
            'veredicto' => $veredicto,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'posicion_evaluada' => $elegida,
            'mejor_posicion' => $mejorPosicion,
            'fecha_minima_viable' => $fechaMinima,
            'ordenes_a_renegociar' => $aRenegociar,
            'impacto_dias' => $impacto,
            'tolerancia_dias' => $tolerancia,
            'alternativas' => array_values(array_map(
                fn (array $evaluacion): array => [
                    'posicion' => $evaluacion['posicion'],
                    'viable' => $evaluacion['viable'],
                    'fin' => $evaluacion['fin'],
                    'entregas_rotas' => $evaluacion['nuevos'],
                    'impacto_dias' => $evaluacion['impacto'],
                ],
                $alternativas,
            )),
            'recomendacion_id' => null,
        ];
    }

    /**
     * Keeps the accept verdicts as recommendations of the scenario.
     *
     * @param  array<string, mixed>  $resultado
     * @param  array<string, mixed>  $veredicto
     * @return array<string, mixed>
     */
    private function registrar(array $resultado, array $veredicto): array
    {
        if ($resultado['escenario_id'] === null || $resultado['firma_cola'] === null) {
            return $veredicto;
        }

        $pedido = $resultado['pedido'];
        $recomendacion = $this->recomendaciones->emitir(TipoRecomendacion::VeredictoPedido, [
            'clave' => 'r3:escenario:'.$resultado['escenario_id'],
            'urgencia' => $veredicto['veredicto'] === self::ACEPTAR ? 'media' : 'alta',
            'titulo' => $veredicto['titulo'].': '.($pedido['articulo'] ?? 'pedido urgente').' ×'.$pedido['cantidad'],
            'mensaje' => $veredicto['mensaje'],
            'impacto_dias' => null,
            'accion' => [
                'articulo_id' => $pedido['articulo_id'],
                'cantidad' => $pedido['cantidad'],
                'fecha_entrega' => $pedido['fecha_limite'],
                'posicion' => $veredicto['mejor_posicion'] ?? $pedido['posicion'],
            ],
            'evidencia' => [
                'veredicto' => $veredicto['veredicto'],
                'articulo' => $pedido['articulo'],
                'cantidad' => $pedido['cantidad'],
                'fecha_limite' => $pedido['fecha_limite'],
                'fecha_fin_proyectada' => $pedido['fecha_fin_proyectada'],
                'posicion_evaluada' => $veredicto['posicion_evaluada'],
                'mejor_posicion' => $veredicto['mejor_posicion'],
                'impacto_dias' => $veredicto['impacto_dias'],
                'tolerancia_dias' => $veredicto['tolerancia_dias'],
                'ordenes_a_renegociar' => $veredicto['ordenes_a_renegociar'],
                'posiciones_evaluadas' => $veredicto['alternativas'],
                'calculado_el' => CarbonImmutable::now()->toDateTimeString(),
            ],
            'firma' => $resultado['firma_cola'],
            'articulo_id' => $pedido['articulo_id'],
            'escenario_de_simulacion_id' => $resultado['escenario_id'],
        ]);

        return [...$veredicto, 'recomendacion_id' => $recomendacion->id];
    }

    private function tolerancia(): int
    {
        $valor = $this->parametros->parametro('predictivo_tolerancia_domino_dias');

        return max(0, $valor !== null ? (int) $valor : 2);
    }

    private function maximoDePosiciones(): int
    {
        $valor = $this->parametros->parametro('predictivo_max_posiciones_veredicto');

        return max(1, $valor !== null ? (int) $valor : 15);
    }
}
