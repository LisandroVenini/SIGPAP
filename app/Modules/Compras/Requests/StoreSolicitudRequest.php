<?php

namespace App\Modules\Compras\Requests;

use App\Modules\Compras\Models\SolicitudDeCotizacion;
use App\Modules\Inventario\Rules\CantidadSegunUnidad;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SolicitudDeCotizacion::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'fecha_vencimiento' => [
                'required',
                'date',
                'after_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (Carbon::parse($value)->gt(today()->addDays(30))) {
                        $fail('El vencimiento no puede superar los 30 días desde hoy.');
                    }
                },
            ],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.articulo_id' => ['required', 'integer', 'exists:articulos,id'],
            'lineas.*.cantidad_solicitada' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', CantidadSegunUnidad::delArticuloDeLaLinea()],
            'proveedores' => ['required', 'array', 'min:1'],
            'proveedores.*' => ['required', 'integer', 'distinct', 'exists:proveedores,id'],
        ];
    }
}
