<?php

namespace App\Http\Requests\Rondas;

use App\Enums\RondaCondicion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EscanearRondaRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Se acepta más largo y se recorta al guardar: la lectura nunca se rechaza por longitud.
            'valor' => ['required', 'string', 'max:4000'],
            'origen' => ['nullable', Rule::in(['camara', 'manual'])],
            'condicion' => ['nullable', Rule::enum(RondaCondicion::class)],
            'comentario' => ['nullable', 'string', 'max:1000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'precision' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }
}
