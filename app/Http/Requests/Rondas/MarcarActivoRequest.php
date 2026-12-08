<?php

namespace App\Http\Requests\Rondas;

use App\Enums\RondaActivoEstado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarcarActivoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in([RondaActivoEstado::NoLocalizado->value, RondaActivoEstado::ConIncidencia->value])],
            'comentario' => [
                Rule::requiredIf(fn () => $this->input('estado') === RondaActivoEstado::ConIncidencia->value),
                'nullable', 'string', 'max:1000',
            ],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'precision' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comentario.required' => 'Describe la incidencia para dejar registro.',
        ];
    }
}
