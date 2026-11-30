<?php

namespace App\Modules\Predictivo\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AplicarRecomendacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * What the user chose in the confirmation step; each kind of
     * recommendation reads only the fields it needs.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:100'],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
