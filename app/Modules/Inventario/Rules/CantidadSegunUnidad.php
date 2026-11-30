<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Services\ConsultaUnidadesService;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * Rejects fractional quantities when the unit of measure only counts whole
 * items. Resolve the unit from an article id or from a unit id.
 */
class CantidadSegunUnidad implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    private function __construct(
        private readonly ?int $articuloId,
        private readonly ?int $unidadId,
        private readonly ?string $campoArticulo = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Resolves the article from a sibling field of the same line, e.g.
     * `lineas.0.cantidad` reads `lineas.0.articulo_id`.
     */
    public static function delArticuloDeLaLinea(string $campoArticulo = 'articulo_id'): self
    {
        return new self(null, null, $campoArticulo);
    }

    public static function delArticulo(mixed $articuloId): self
    {
        return new self(is_numeric($articuloId) ? (int) $articuloId : null, null);
    }

    public static function dellaUnidad(mixed $unidadId): self
    {
        return new self(null, is_numeric($unidadId) ? (int) $unidadId : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || (float) $value === floor((float) $value)) {
            return;
        }

        $unidades = app(ConsultaUnidadesService::class);

        $articuloId = $this->articuloId;

        if ($this->campoArticulo !== null) {
            $linea = substr($attribute, 0, (int) strrpos($attribute, '.'));
            $referencia = Arr::get($this->data, $linea.'.'.$this->campoArticulo);
            $articuloId = is_numeric($referencia) ? (int) $referencia : null;
        }

        $admiteDecimales = match (true) {
            $articuloId !== null => $unidades->articuloAdmiteDecimales($articuloId),
            $this->unidadId !== null => $unidades->unidadAdmiteDecimales($this->unidadId),
            default => true,
        };

        if (! $admiteDecimales) {
            $fail('La cantidad debe ser un número entero para la unidad de medida de este artículo.');
        }
    }
}
