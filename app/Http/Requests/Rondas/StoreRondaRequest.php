<?php

namespace App\Http\Requests\Rondas;

use App\Enums\RondaRecurrencia;
use App\Models\Branch;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRondaRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['nullable', 'string', 'max:255'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'responsable_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'programada_para' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio_programada' => ['nullable', 'date_format:H:i'],
            'fecha_limite' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:programada_para'],
            'recurrencia' => ['required', Rule::enum(RondaRecurrencia::class)],
            'asset_type_ids' => ['nullable', 'array', 'max:50'],
            'asset_type_ids.*' => ['integer', 'distinct', 'exists:asset_types,id'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'programada_para.after_or_equal' => 'La fecha programada no puede ser anterior a hoy.',
            'fecha_limite.after_or_equal' => 'La fecha límite debe ser igual o posterior a la fecha programada.',
            'responsable_id.exists' => 'El responsable seleccionado no existe o está inactivo.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $companyId = $this->integer('company_id');
                $branch = Branch::query()->find($this->integer('branch_id'));

                if ($branch && $branch->company_id !== $companyId) {
                    $validator->errors()->add('branch_id', 'La sucursal seleccionada no pertenece a la empresa elegida.');
                }

                if ($this->filled('department_id')) {
                    $department = Department::query()->find($this->integer('department_id'));

                    if ($department && $department->company_id !== null && $department->company_id !== $companyId) {
                        $validator->errors()->add('department_id', 'El área seleccionada no pertenece a la empresa elegida.');
                    }
                }

                $responsable = User::query()->find($this->integer('responsable_id'));

                if ($responsable && ! $responsable->can('realizar-rondas') && ! $responsable->can('gestionar-rondas')) {
                    $validator->errors()->add('responsable_id', 'El usuario seleccionado no tiene permiso para realizar rondas.');
                }
            },
        ];
    }
}
