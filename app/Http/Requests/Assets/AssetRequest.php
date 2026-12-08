<?php

namespace App\Http\Requests\Assets;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Department;
use App\Models\ResponsiblePerson;
use App\Services\Depreciacion\DepreciacionService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AssetRequest extends FormRequest
{
    /** Monedas aceptadas para el valor de adquisición. */
    public const array MONEDAS = ['MXN', 'USD', 'EUR'];

    /**
     * Moneda y método de depreciación tienen valor por omisión en la base
     * de datos; si el formulario no los envía (o los envía vacíos) se
     * normalizan aquí para no intentar guardar NULL.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'moneda' => mb_strtoupper((string) ($this->input('moneda') ?: 'MXN')),
            'metodo_depreciacion' => $this->input('metodo_depreciacion') ?: DepreciacionService::LINEA_RECTA,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'valor_adquisicion' => 'valor de adquisición',
            'proveedor_id' => 'proveedor',
            'numero_factura' => 'número de factura',
            'garantia_hasta' => 'garantía hasta',
            'vida_util_meses' => 'vida útil (meses)',
            'valor_residual' => 'valor residual',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeAsset = $this->route('asset');
        $assetId = $routeAsset instanceof Asset ? $routeAsset->id : null;

        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'asset_type_id' => ['required', 'integer', 'exists:asset_types,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'internal_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('assets', 'internal_code')->ignore($assetId),
            ],
            'status' => ['required', new Enum(AssetStatus::class)],
            'in_inventory' => ['boolean'],
            'current_responsible_id' => ['nullable', 'integer', 'exists:responsible_people,id'],
            'delivered_by_responsible_id' => ['nullable', 'integer', 'exists:responsible_people,id'],
            'components' => ['nullable', 'string', 'max:5000'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000', function ($attribute, $value, $fail) {
                if ($value && preg_match('/(contrase[ñn]a|password|pwd|wifi)\s*[:=]/i', (string) $value)) {
                    $fail('No guardes contraseñas ni credenciales en las observaciones. Usa un gestor de contraseñas seguro.');
                }
            }],
            'invoice_url' => ['nullable', 'url', 'max:500'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'max:5120'],
            'purchase_date' => ['nullable', 'date'],
            'acquired_at' => ['required', 'date'],
            'last_reviewed_at' => ['nullable', 'date'],

            // Datos financieros y de garantía (todos opcionales).
            'valor_adquisicion' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'moneda' => ['required', 'string', Rule::in(self::MONEDAS)],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'numero_factura' => ['nullable', 'string', 'max:100'],
            'garantia_hasta' => ['nullable', 'date'],
            'vida_util_meses' => ['nullable', 'integer', 'min:1', 'max:600'],
            'valor_residual' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'metodo_depreciacion' => ['required', Rule::in([DepreciacionService::LINEA_RECTA])],
        ];
    }

    /**
     * El frontend ya filtra las opciones por empresa, pero el backend no
     * puede confiar solo en eso: aquí se rechaza cualquier combinación de
     * sucursal/área/responsable que pertenezca a otra empresa distinta de
     * la seleccionada.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $valor = $this->input('valor_adquisicion');
            $residual = $this->input('valor_residual');

            if (is_numeric($residual) && ! is_numeric($valor)) {
                $validator->errors()->add('valor_residual', 'Captura el valor de adquisición antes del valor residual.');
            } elseif (is_numeric($residual) && (float) $residual > (float) $valor) {
                $validator->errors()->add('valor_residual', 'El valor residual no puede ser mayor al valor de adquisición.');
            }

            $compra = $this->input('purchase_date') ?: $this->input('acquired_at');
            $garantia = $this->input('garantia_hasta');

            if ($compra && $garantia && strtotime((string) $garantia) !== false && strtotime((string) $compra) !== false
                && strtotime((string) $garantia) < strtotime((string) $compra)) {
                $validator->errors()->add('garantia_hasta', 'La garantía no puede terminar antes de la fecha de compra.');
            }

            $companyId = $this->integer('company_id') ?: null;

            if (! $companyId) {
                return;
            }

            if ($branchId = $this->integer('branch_id')) {
                $branch = Branch::find($branchId);

                if ($branch && $branch->company_id !== $companyId) {
                    $validator->errors()->add('branch_id', 'La sucursal seleccionada no pertenece a la empresa elegida.');
                }
            }

            if ($departmentId = $this->integer('department_id')) {
                $department = Department::find($departmentId);

                if ($department && $department->company_id !== null && $department->company_id !== $companyId) {
                    $validator->errors()->add('department_id', 'El área seleccionada no pertenece a la empresa elegida.');
                }
            }

            foreach (['current_responsible_id', 'delivered_by_responsible_id'] as $field) {
                $responsibleId = $this->integer($field);

                if (! $responsibleId) {
                    continue;
                }

                $responsible = ResponsiblePerson::find($responsibleId);

                if ($responsible && $responsible->company_id !== $companyId) {
                    $validator->errors()->add($field, 'El responsable seleccionado no pertenece a la empresa elegida.');
                }
            }
        });
    }
}
