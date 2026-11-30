<?php

namespace App\Modules\Produccion\Requests;

use App\Modules\Inventario\Rules\CantidadSegunUnidad;
use Illuminate\Foundation\Http\FormRequest;

class UpdateComponenteDeRecetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('produccion.gestionar') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:999999.99', CantidadSegunUnidad::delArticulo($this->route('componente')?->articulo_id)],
        ];
    }
}
