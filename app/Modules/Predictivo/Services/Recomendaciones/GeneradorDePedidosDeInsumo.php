<?php

namespace App\Modules\Predictivo\Services\Recomendaciones;

use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Services\EvaluarRiesgoSuministroService;
use App\Modules\Usuarios\Services\ParametroGlobalService;
use Carbon\CarbonImmutable;

/**
 * R2: tells when an input has to be ordered so that a late delivery does not
 * break the stock.
 *
 * It reuses the supply-risk evaluation planning with the 80th percentile of
 * the real delivery time, so the order-by date is the prudent one.
 */
class GeneradorDePedidosDeInsumo implements GeneradorDeRecomendaciones
{
    public function __construct(
        private readonly EvaluarRiesgoSuministroService $riesgo,
        private readonly FirmaDeInsumo $firma,
        private readonly ParametroGlobalService $parametros,
        private readonly ReglasDeUrgencia $reglas = new ReglasDeUrgencia,
    ) {}

    public function tipo(): TipoRecomendacion
    {
        return TipoRecomendacion::PedirInsumo;
    }

    public function generar(): array
    {
        $hoy = now()->toImmutable()->startOfDay();

        return collect($this->riesgo->evaluar($hoy->toDateString(), true)['criticidad'])
            ->map(fn (array $fila): array => $this->item($fila, $hoy))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private function item(array $fila, CarbonImmutable $hoy): array
    {
        $articulo = (string) ($fila['descripcion'] ?? 'Artículo '.$fila['articulo_id']);
        $fechaPedido = isset($fila['fecha_limite_pedido']) ? CarbonImmutable::parse($fila['fecha_limite_pedido']) : null;
        $cantidad = round((float) $fila['cantidad_sugerida'], 2);

        return [
            'clave' => 'r2:articulo:'.$fila['articulo_id'],
            'urgencia' => $this->reglas->urgenciaDePedido($fechaPedido, $hoy, $this->margenDias(), $this->diasAviso())->value,
            'titulo' => match (true) {
                $fechaPedido === null => "Pedir {$articulo}: stock por debajo del mínimo",
                $fechaPedido->lessThanOrEqualTo($hoy) => "Pedir {$articulo} hoy",
                default => "Pedir {$articulo} antes del {$fechaPedido->format('d/m/Y')}",
            },
            'mensaje' => $this->mensaje($articulo, $fila, $fechaPedido, $cantidad, $hoy),
            'impacto_dias' => null,
            'accion' => ['articulo_id' => (int) $fila['articulo_id'], 'cantidad_sugerida' => $cantidad],
            'evidencia' => [
                'articulo' => $articulo,
                'disponible' => $fila['disponible'],
                'consumo_diario' => $fila['consumo_diario'] ?? null,
                'dias_hasta_quiebre' => $fila['dias_hasta_quiebre'] ?? null,
                'fecha_quiebre' => $fila['fecha_quiebre'] ?? null,
                'fecha_pedido_prudente' => $fechaPedido?->toDateString(),
                'plazo_de_entrega_p80_dias' => $fila['lead_time_dias'] ?? null,
                'entregas_consideradas' => $fila['lead_time_entregas'] ?? null,
                'plazo_aproximado' => $fila['lead_time_aproximado'] ?? null,
                'cantidad_sugerida' => $cantidad,
                'motivo' => $fila['motivo'] ?? null,
            ],
            'firma' => $this->firma->desde($fila),
            'articulo_id' => (int) $fila['articulo_id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    private function mensaje(string $articulo, array $fila, ?CarbonImmutable $fechaPedido, float $cantidad, CarbonImmutable $hoy): string
    {
        if ($fechaPedido === null) {
            return "{$articulo} está por debajo del stock mínimo y no hay historial para estimar la fecha de quiebre. Pedí {$cantidad} cuanto antes.";
        }

        $quiebre = CarbonImmutable::parse($fila['fecha_quiebre'])->format('d/m/Y');
        $plazo = $fila['lead_time_dias'];
        $aproximado = ($fila['lead_time_aproximado'] ?? false) ? ' (estimado con pocas entregas)' : '';

        $cuando = $fechaPedido->lessThanOrEqualTo($hoy) ? 'hoy' : "antes del {$fechaPedido->format('d/m/Y')}";

        return "{$articulo} se quiebra el {$quiebre}. Con un plazo de entrega prudente de {$plazo} días{$aproximado}, hay que pedir {$cantidad} {$cuando}.";
    }

    private function margenDias(): int
    {
        $valor = $this->parametros->parametro('predictivo_margen_pedido_dias');

        return max(0, $valor !== null ? (int) $valor : 2);
    }

    private function diasAviso(): int
    {
        $valor = $this->parametros->parametro('predictivo_dias_aviso_riesgo');

        return max(0, $valor !== null ? (int) $valor : 7);
    }
}
