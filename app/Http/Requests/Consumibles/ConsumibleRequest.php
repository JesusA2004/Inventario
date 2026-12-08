<?php

namespace App\Http\Requests\Consumibles;

use App\Models\Almacen;
use App\Models\Consumible;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsumibleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('sku')) {
            $this->merge(['sku' => mb_strtoupper(trim((string) $this->input('sku')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeConsumible = $this->route('consumible');
        $consumibleId = $routeConsumible instanceof Consumible ? $routeConsumible->id : null;
        $creando = $consumibleId === null;

        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'sku' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9._\-\/]+$/',
                Rule::unique('consumibles', 'sku')
                    ->where('company_id', $this->integer('company_id'))
                    ->ignore($consumibleId),
            ],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'unidad' => ['required', 'string', Rule::in(array_keys(Consumible::UNIDADES))],
            'marca' => ['nullable', 'string', 'max:100'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'stock_maximo' => ['nullable', 'numeric', 'min:0', 'max:99999999999', 'gte:stock_minimo'],
            'activo' => ['boolean'],
            'needs_label' => ['boolean'],
            // Existencia inicial opcional, solo al dar de alta.
            'existencia_inicial' => $creando ? ['nullable', 'numeric', 'gt:0', 'max:99999999999'] : ['prohibited'],
            'almacen_inicial_id' => $creando ? ['nullable', 'required_with:existencia_inicial', 'integer', 'exists:almacenes,id'] : ['prohibited'],
            'costo_inicial' => $creando ? ['nullable', 'numeric', 'min:0', 'max:9999999999'] : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'Ya existe un consumible con este SKU en la empresa.',
            'sku.regex' => 'El SKU solo puede contener letras, números, guiones, puntos y diagonales.',
            'stock_maximo.gte' => 'El stock máximo debe ser mayor o igual al mínimo.',
            'almacen_inicial_id.required_with' => 'Elige el almacén donde se recibe la existencia inicial.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $almacenId = $this->integer('almacen_inicial_id');

            if ($almacenId && ($almacen = Almacen::find($almacenId)) && $almacen->company_id !== $this->integer('company_id')) {
                $validator->errors()->add('almacen_inicial_id', 'El almacén no pertenece a la empresa elegida.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_id' => 'empresa',
            'stock_minimo' => 'stock mínimo',
            'stock_maximo' => 'stock máximo',
            'existencia_inicial' => 'existencia inicial',
            'almacen_inicial_id' => 'almacén',
            'costo_inicial' => 'costo unitario',
        ];
    }
}
