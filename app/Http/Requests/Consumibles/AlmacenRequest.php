<?php

namespace App\Http\Requests\Consumibles;

use App\Models\Almacen;
use App\Models\Branch;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlmacenRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('clave')) {
            $this->merge(['clave' => mb_strtoupper(trim((string) $this->input('clave')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeAlmacen = $this->route('almacen');
        $almacenId = $routeAlmacen instanceof Almacen ? $routeAlmacen->id : null;

        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'clave' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9_\-]+$/',
                Rule::unique('almacenes', 'clave')
                    ->where('company_id', $this->integer('company_id'))
                    ->ignore($almacenId),
            ],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'clave.unique' => 'Ya existe un almacén con esta clave en la empresa.',
            'clave.regex' => 'La clave solo puede contener letras, números y guiones.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $branchId = $this->integer('branch_id');

            if ($branchId && ($branch = Branch::find($branchId)) && $branch->company_id !== $this->integer('company_id')) {
                $validator->errors()->add('branch_id', 'La sucursal no pertenece a la empresa elegida.');
            }

            $routeAlmacen = $this->route('almacen');

            if ($routeAlmacen instanceof Almacen
                && $routeAlmacen->company_id !== $this->integer('company_id')
                && $routeAlmacen->existencias()->exists()) {
                $validator->errors()->add('company_id', 'No se puede cambiar la empresa de un almacén con existencias o movimientos.');
            }
        });
    }
}
