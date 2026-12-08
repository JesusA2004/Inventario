<?php

namespace App\Http\Requests\Rondas;

use App\Enums\RondaCondicion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CondicionActivoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'condicion' => ['required', Rule::enum(RondaCondicion::class)],
            'comentario' => [
                Rule::requiredIf(fn () => $this->input('condicion') === RondaCondicion::Danado->value),
                'nullable', 'string', 'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comentario.required' => 'Describe el daño para dejar registro de la incidencia.',
        ];
    }
}
