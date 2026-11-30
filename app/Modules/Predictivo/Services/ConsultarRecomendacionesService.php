<?php

namespace App\Modules\Predictivo\Services;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use App\Modules\Predictivo\Queries\RecomendacionesQuery;
use App\Modules\Usuarios\Models\Usuario;

/**
 * Read model of the recommendation center.
 */
class ConsultarRecomendacionesService
{
    public function __construct(
        private readonly RecomendacionesQuery $consulta,
        private readonly GestionRecomendacionesService $gestion,
    ) {}

    /**
     * @param  array{tipo?: string|null, urgencia?: string|null, estado?: string|null}  $filtros
     * @return array<string, mixed>
     */
    public function para(Usuario $actor, array $filtros = []): array
    {
        $tipos = $this->gestion->tiposVisibles($actor);
        $estado = array_key_exists('estado', $filtros) ? $filtros['estado'] : EstadoRecomendacion::Nueva->value;

        $recomendaciones = $this->consulta->listar($tipos, [
            'tipo' => $filtros['tipo'] ?? null,
            'urgencia' => $filtros['urgencia'] ?? null,
            'estado' => $estado === '' ? null : $estado,
        ]);

        return [
            'recomendaciones' => $recomendaciones
                ->map(fn (Recomendacion $recomendacion): array => $this->fila($actor, $recomendacion))
                ->values()
                ->all(),
            'contadores' => $this->consulta->contadores($tipos),
            'filtros' => [
                'tipo' => $filtros['tipo'] ?? null,
                'urgencia' => $filtros['urgencia'] ?? null,
                'estado' => $estado ?? '',
            ],
            'tipos' => array_values(array_filter(
                TipoRecomendacion::opciones(),
                fn (array $opcion): bool => in_array($opcion['valor'], $tipos, true),
            )),
            'urgencias' => UrgenciaRecomendacion::opciones(),
            'estados' => EstadoRecomendacion::opciones(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(Usuario $actor, Recomendacion $recomendacion): array
    {
        return [
            'id' => $recomendacion->id,
            'tipo' => $recomendacion->tipo->value,
            'tipo_etiqueta' => $recomendacion->tipo->etiqueta(),
            'estado' => $recomendacion->estado->value,
            'estado_etiqueta' => $recomendacion->estado->etiqueta(),
            'urgencia' => $recomendacion->urgencia->value,
            'urgencia_etiqueta' => $recomendacion->urgencia->etiqueta(),
            'titulo' => $recomendacion->titulo,
            'mensaje' => $recomendacion->mensaje,
            'impacto_dias' => $recomendacion->impacto_dias !== null ? (float) $recomendacion->impacto_dias : null,
            'evidencia' => $recomendacion->evidencia ?? [],
            'accion' => $recomendacion->accion ?? [],
            'motivos_al_aplicar' => $recomendacion->tipo->motivosAlAplicar(),
            'vence_en' => $recomendacion->vence_en->toIso8601String(),
            'decidida_en' => $recomendacion->decidida_en?->toIso8601String(),
            'motivo_descarte' => $recomendacion->motivo_descarte,
            'puede_decidir' => $recomendacion->estado === EstadoRecomendacion::Nueva
                && $this->gestion->puedeDecidir($actor, $recomendacion),
        ];
    }
}
