<?php

namespace App\Modules\Inventario\Requests;

use App\Modules\Inventario\Enums\OrigenArticulo;
use App\Modules\Inventario\Enums\TipoArticulo;
use App\Modules\Inventario\Models\Articulo;
use App\Modules\Inventario\Rules\CantidadSegunUnidad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArticuloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Articulo::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'codigo_sku' => ['required', 'string', 'max:255', 'unique:articulos,codigo_sku'],
            'descripcion' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', Rule::in(TipoArticulo::values())],
            'origen' => [
                'nullable',
                'string',
                Rule::in(OrigenArticulo::values()),
                Rule::requiredIf(fn () => $this->input('tipo') === TipoArticulo::ProductoTerminado->value),
            ],
            'unidad_de_medida_id' => ['required', 'integer', 'exists:unidades_de_medida,id'],
            'stock_minimo' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', CantidadSegunUnidad::dellaUnidad($this->input('unidad_de_medida_id'))],
            'stock_maximo' => ['nullable', 'numeric', 'min:0', 'gte:stock_minimo', 'max:9999999999.99', CantidadSegunUnidad::dellaUnidad($this->input('unidad_de_medida_id'))],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
