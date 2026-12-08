<?php

namespace App\Http\Requests\Mantenimiento;

use App\Enums\MantenimientoTipo;
use App\Models\Mantenimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class MantenimientoRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editando = $this->route('mantenimiento') instanceof Mantenimiento;

        return [
            'asset_id' => $editando ? ['prohibited'] : ['required', 'integer', 'exists:assets,id'],
            'tipo' => ['required', new Enum(MantenimientoTipo::class)],
            'programado_para' => ['required', 'date'],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'tecnico' => ['nullable', 'string', 'max:255'],
            'costo' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'asset_id' => 'activo',
            'programado_para' => 'fecha programada',
            'proveedor_id' => 'proveedor',
            'tecnico' => 'técnico',
        ];
    }
}
