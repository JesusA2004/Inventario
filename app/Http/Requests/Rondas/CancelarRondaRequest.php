<?php

namespace App\Http\Requests\Rondas;

use Illuminate\Foundation\Http\FormRequest;

class CancelarRondaRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:3', 'max:500'],
            'continuar_serie' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Indica el motivo de la cancelación.',
        ];
    }
}
