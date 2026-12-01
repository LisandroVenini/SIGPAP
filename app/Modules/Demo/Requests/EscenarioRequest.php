<?php

namespace App\Modules\Demo\Requests;

use App\Modules\Demo\Services\EscenariosDeDemoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EscenarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['escenario' => $this->route('escenario')]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(EscenariosDeDemoService $demo): array
    {
        return [
            'escenario' => ['required', 'string', Rule::in($demo->claves())],
        ];
    }
}
