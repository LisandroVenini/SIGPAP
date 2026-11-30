<?php

namespace Database\Factories;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use App\Modules\Predictivo\Models\Recomendacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recomendacion>
 */
class RecomendacionFactory extends Factory
{
    /**
     * @var class-string<Recomendacion>
     */
    protected $model = Recomendacion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => TipoRecomendacion::ReordenarCola->value,
            'clave' => 'r1:orden:'.fake()->unique()->numberBetween(1, 100000),
            'estado' => EstadoRecomendacion::Nueva->value,
            'urgencia' => UrgenciaRecomendacion::Media->value,
            'titulo' => 'Adelantar la orden #1 a la posición 1',
            'mensaje' => 'Adelantar la orden #1 baja su retraso de 3 a 0 días.',
            'impacto_dias' => 3,
            'accion' => [],
            'evidencia' => [],
            'firma' => hash('sha256', 'cola'),
            'vence_en' => now()->addDay(),
        ];
    }

    public function tipo(TipoRecomendacion $tipo): static
    {
        return $this->state(fn (): array => ['tipo' => $tipo->value]);
    }

    public function urgencia(UrgenciaRecomendacion $urgencia): static
    {
        return $this->state(fn (): array => ['urgencia' => $urgencia->value]);
    }

    public function vencida(): static
    {
        return $this->state(fn (): array => ['estado' => EstadoRecomendacion::Vencida->value]);
    }
}
