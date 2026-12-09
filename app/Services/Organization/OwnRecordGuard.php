<?php

namespace App\Services\Organization;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\ResponsiblePerson;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas para tocar la estructura de /organizacion a mano:
 *
 *  - Lo que llega de People (empresa, sucursal o persona con su ID de People;
 *    área con colaboradores de People dentro) es de solo lectura.
 *  - Lo propio se puede editar y eliminar, pero nunca se elimina algo que
 *    todavía usa el inventario: se explica qué lo ocupa y se deja intacto.
 */
class OwnRecordGuard
{
    public const KEY = 'registro';

    /**
     * Tablas que apuntan a cada entidad: [tabla, columna, singular, plural].
     * Incluye las llaves con nullOnDelete/cascade para que eliminar nunca
     * deje datos de inventario huérfanos ni los borre en cascada.
     *
     * @var array<class-string, list<array{0: string, 1: string|list<string>, 2: string, 3: string}>>
     */
    private const REFERENCES = [
        Company::class => [
            ['assets', 'company_id', 'activo', 'activos'],
            ['branches', 'company_id', 'sucursal', 'sucursales'],
            ['departments', 'company_id', 'área', 'áreas'],
            ['responsible_people', 'company_id', 'persona', 'personas'],
            ['parts', 'company_id', 'pieza', 'piezas'],
            ['loans', 'company_id', 'préstamo', 'préstamos'],
            ['asset_responsibilities', 'company_id', 'responsiva', 'responsivas'],
            ['audits', 'company_id', 'auditoría', 'auditorías'],
            ['rondas', 'company_id', 'ronda', 'rondas'],
            ['almacenes', 'company_id', 'almacén', 'almacenes'],
            ['consumibles', 'company_id', 'consumible', 'consumibles'],
        ],
        Branch::class => [
            ['assets', 'branch_id', 'activo', 'activos'],
            ['responsible_people', 'branch_id', 'persona', 'personas'],
            ['parts', 'branch_id', 'pieza', 'piezas'],
            ['audits', 'branch_id', 'auditoría', 'auditorías'],
            ['audit_items', 'found_branch_id', 'hallazgo de auditoría', 'hallazgos de auditoría'],
            ['rondas', 'branch_id', 'ronda', 'rondas'],
            ['almacenes', 'branch_id', 'almacén', 'almacenes'],
        ],
        Department::class => [
            ['assets', 'department_id', 'activo', 'activos'],
            ['responsible_people', 'department_id', 'persona', 'personas'],
            ['audits', 'department_id', 'auditoría', 'auditorías'],
            ['audit_items', 'found_department_id', 'hallazgo de auditoría', 'hallazgos de auditoría'],
            ['rondas', 'department_id', 'ronda', 'rondas'],
            ['movimientos_consumible', 'department_id', 'movimiento de consumibles', 'movimientos de consumibles'],
        ],
        ResponsiblePerson::class => [
            ['assets', 'current_responsible_id', 'activo asignado', 'activos asignados'],
            ['asset_responsibilities', 'responsible_person_id', 'responsiva', 'responsivas'],
            ['loans', ['assigned_to_responsible_id', 'delivered_by_responsible_id', 'received_by_responsible_id'], 'préstamo', 'préstamos'],
            ['parts', 'responsible_id', 'pieza', 'piezas'],
            ['assets', 'delivered_by_responsible_id', 'entrega de activo', 'entregas de activos'],
            ['audit_items', 'found_responsible_id', 'hallazgo de auditoría', 'hallazgos de auditoría'],
            ['movimientos_consumible', 'responsable_id', 'movimiento de consumibles', 'movimientos de consumibles'],
            ['devoluciones_por_baja', 'responsible_person_id', 'devolución por baja', 'devoluciones por baja'],
        ],
    ];

    /**
     * 403 si el registro viene de People.
     */
    public static function ensureOwn(Company|Branch|Department|ResponsiblePerson $record): void
    {
        abort_if(
            $record->isFromPeople(),
            403,
            'Este registro viene de People y no se puede modificar desde Inventario. Cámbialo en People.',
        );
    }

    /**
     * Lo que todavía usa el registro, ya redactado: ["12 activos", "1 sucursal"].
     *
     * @return list<string>
     */
    public static function usage(Company|Branch|Department|ResponsiblePerson $record): array
    {
        $usage = [];

        foreach (self::REFERENCES[$record::class] as [$table, $columns, $singular, $plural]) {
            $count = DB::table($table)
                ->where(function ($query) use ($columns, $record): void {
                    foreach ((array) $columns as $column) {
                        $query->orWhere($column, $record->getKey());
                    }
                })
                ->count();

            if ($count > 0) {
                $usage[] = number_format($count).' '.($count === 1 ? $singular : $plural);
            }
        }

        return $usage;
    }

    /**
     * 422 con el motivo si el registro sigue en uso.
     */
    public static function ensureDeletable(Company|Branch|Department|ResponsiblePerson $record): void
    {
        $usage = self::usage($record);

        if ($usage !== []) {
            throw ValidationException::withMessages([
                self::KEY => 'Tiene '.self::join($usage).'. Reasígnalos antes de eliminarla.',
            ]);
        }
    }

    /**
     * 422 si se intenta mover de empresa algo que ya tiene inventario: los
     * activos quedarían en una empresa y su sucursal o área en otra.
     */
    public static function ensureCompanyUnchangedWhileInUse(Branch|Department|ResponsiblePerson $record, mixed $newCompanyId): void
    {
        if ((int) $record->company_id === (int) $newCompanyId) {
            return;
        }

        $usage = self::usage($record);

        if ($usage !== []) {
            throw ValidationException::withMessages([
                'company_id' => 'No se puede cambiar de empresa: tiene '.self::join($usage).'.',
            ]);
        }
    }

    /**
     * @param  list<string>  $parts
     */
    private static function join(array $parts): string
    {
        $last = array_pop($parts);

        return $parts === [] ? (string) $last : implode(', ', $parts).' y '.$last;
    }
}
