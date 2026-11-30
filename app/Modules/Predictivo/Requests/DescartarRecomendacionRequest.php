<?php

namespace App\Modules\Predictivo\Requests;

use App\Modules\Predictivo\Enums\MotivoDescarteRecomendacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DescartarRecomendacionRequest extends FormRequest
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
            'motivo' => ['nullable', 'string', Rule::in(MotivoDescarteRecomendacion::values())],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
