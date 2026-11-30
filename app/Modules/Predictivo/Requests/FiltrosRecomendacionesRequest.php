<?php

namespace App\Modules\Predictivo\Requests;

use App\Modules\Predictivo\Enums\EstadoRecomendacion;
use App\Modules\Predictivo\Enums\TipoRecomendacion;
use App\Modules\Predictivo\Enums\UrgenciaRecomendacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrosRecomendacionesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['nullable', 'string', Rule::in(TipoRecomendacion::values())],
            'urgencia' => ['nullable', 'string', Rule::in(UrgenciaRecomendacion::values())],
            'estado' => ['nullable', 'string', Rule::in([...EstadoRecomendacion::values(), ''])],
        ];
    }
}
