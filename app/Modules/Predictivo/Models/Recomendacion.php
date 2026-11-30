<?php

namespace App\Modules\Predictivo\Models;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Recomendacion extends Model
{
    /**
     * @var string
     */
    protected $table = 'recomendaciones';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'tipo',
        'clave',
        'estado',
        'urgencia',
        'titulo',
        'mensaje',
        'impacto_dias',
        'accion',
        'evidencia',
        'firma',
        'orden_de_produccion_id',
        'articulo_id',
        'escenario_de_simulacion_id',
        'vence_en',
        'decidida_por',
        'decidida_en',
        'motivo_descarte',
        'detalle_descarte',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoRecomendacion::class,
            'estado' => EstadoRecomendacion::class,
            'urgencia' => UrgenciaRecomendacion::class,
            'impacto_dias' => 'decimal:2',
            'accion' => 'array',
            'evidencia' => 'array',
            'vence_en' => 'datetime',
            'decidida_en' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Recomendacion>  $consulta
     * @return Builder<Recomendacion>
     */
    public function scopeNuevas(Builder $consulta): Builder
    {
        return $consulta->where('estado', EstadoRecomendacion::Nueva->value);
    }

    /**
     * @param  Builder<Recomendacion>  $consulta
     * @return Builder<Recomendacion>
     */
    public function scopeDelTipo(Builder $consulta, TipoRecomendacion $tipo): Builder
    {
        return $consulta->where('tipo', $tipo->value);
    }

    /**
     * @param  Builder<Recomendacion>  $consulta
     * @return Builder<Recomendacion>
     */
    public function scopeConUrgencia(Builder $consulta, UrgenciaRecomendacion $urgencia): Builder
    {
        return $consulta->where('urgencia', $urgencia->value);
    }

    /**
     * @param  Builder<Recomendacion>  $consulta
     * @return Builder<Recomendacion>
     */
    public function scopeEnEstado(Builder $consulta, EstadoRecomendacion $estado): Builder
    {
        return $consulta->where('estado', $estado->value);
    }
}
