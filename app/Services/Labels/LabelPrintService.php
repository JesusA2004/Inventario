<?php

namespace App\Services\Labels;

use App\Models\Asset;
use App\Models\ImpresionEtiqueta;
use App\Models\PlantillaEtiqueta;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Resuelve qué se imprime (plantilla + activos) a partir de los parámetros
 * del centro de impresión y deja constancia en la bitácora.
 */
class LabelPrintService
{
    public const int MAX_ASSETS = 1000;

    public const array RELATIONS = ['company', 'branch', 'department', 'assetType', 'brand', 'currentResponsible'];

    public function __construct(private readonly LabelTemplateService $templates) {}

    /**
     * Reglas de validación compartidas por todos los formatos de impresión.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'plantilla' => ['nullable', 'integer', 'exists:plantillas_etiqueta,id'],
            'activos' => ['nullable'],
            'todos' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:120'],
            'company_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'recent' => ['nullable', 'boolean'],
            'copias' => ['nullable', 'integer', 'min:1', 'max:100'],
            'posicion' => ['nullable', 'integer', 'min:1', 'max:500'],
            'modo' => ['nullable', 'string', 'in:hoja,etiqueta'],
            'guias' => ['nullable', 'boolean'],
            'motivo' => ['nullable', 'string', 'max:500'],
            'reimpresion_de' => ['nullable', 'integer', 'exists:impresiones_etiqueta,id'],
            'dpi' => ['nullable', 'integer', 'in:203,300'],
            'auto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Plantilla a usar: la indicada, la de la impresión original (reimpresión
     * idéntica) o la predeterminada.
     *
     * @param  array<string, mixed>  $params
     * @return array{0: PlantillaEtiqueta|null, 1: array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}}
     */
    public function template(array $params): array
    {
        if (! empty($params['plantilla'])) {
            $model = PlantillaEtiqueta::query()->findOrFail((int) $params['plantilla']);

            return [$model, $this->templates->normalizeTemplate($model->toSnapshot())];
        }

        if (! empty($params['reimpresion_de'])) {
            $original = ImpresionEtiqueta::query()->findOrFail((int) $params['reimpresion_de']);

            return [$original->plantilla, $this->templates->normalizeTemplate($original->plantilla_snapshot)];
        }

        $model = PlantillaEtiqueta::query()->activas()->orderByDesc('es_predeterminada')->orderBy('id')->first();
        if ($model === null) {
            throw ValidationException::withMessages(['plantilla' => 'No hay plantillas de etiqueta. Crea una en el diseñador.']);
        }

        return [$model, $this->templates->normalizeTemplate($model->toSnapshot())];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, Asset>
     */
    public function assets(array $params): Collection
    {
        $ids = $this->publicIds($params['activos'] ?? null);

        if ($ids !== []) {
            $query = Asset::query()->whereIn('public_id', $ids);
        } elseif (! empty($params['todos'])) {
            $query = $this->filtered($params);
        } else {
            throw ValidationException::withMessages(['activos' => 'Selecciona al menos un activo para imprimir sus etiquetas.']);
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            throw ValidationException::withMessages(['activos' => 'Ninguno de los activos seleccionados existe.']);
        }
        if ($total > self::MAX_ASSETS) {
            throw ValidationException::withMessages(['activos' => "Hay {$total} activos seleccionados; el máximo por impresión es ".self::MAX_ASSETS.'. Ajusta los filtros.']);
        }

        return $query->with(self::RELATIONS)->orderBy('internal_code')->get();
    }

    /**
     * Acepta "id1,id2" o un arreglo de public_id (ULID).
     *
     * @return list<string>
     */
    public function publicIds(mixed $value): array
    {
        $list = is_array($value) ? $value : explode(',', (string) $value);
        $ids = [];
        foreach ($list as $id) {
            $id = trim((string) $id);
            if ($id !== '' && preg_match('/^[0-9A-Za-z]{10,40}$/', $id) === 1) {
                $ids[$id] = true;
            }
        }

        return array_slice(array_keys($ids), 0, self::MAX_ASSETS + 1);
    }

    /**
     * Mismos filtros que el listado del centro de etiquetas.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Asset>
     */
    public function filtered(array $filters): Builder
    {
        $search = trim((string) ($filters['q'] ?? ''));

        return Asset::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('internal_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%");
                });
            })
            ->when((int) ($filters['company_id'] ?? 0), fn (Builder $query, int $value) => $query->where('company_id', $value))
            ->when((int) ($filters['branch_id'] ?? 0), fn (Builder $query, int $value) => $query->where('branch_id', $value))
            ->when((int) ($filters['department_id'] ?? 0), fn (Builder $query, int $value) => $query->where('department_id', $value))
            ->when(! empty($filters['recent']), fn (Builder $query) => $query->where('created_at', '>=', now()->subDays(7)));
    }

    /**
     * @param  array{nombre: string, ancho_mm: float, alto_mm: float, radio_mm: float, diseno: array<string, mixed>, hoja: array<string, mixed>}  $tpl
     * @param  Collection<int, Asset>  $assets
     */
    public function log(
        ?User $user,
        ?PlantillaEtiqueta $model,
        array $tpl,
        string $formato,
        string $modo,
        Collection $assets,
        int $copias,
        int $posicion,
        ?string $motivo = null,
        ?int $reimpresionDe = null,
    ): ImpresionEtiqueta {
        return ImpresionEtiqueta::create([
            'user_id' => $user?->id,
            'plantilla_etiqueta_id' => $model?->id,
            'plantilla_snapshot' => $tpl,
            'formato' => in_array($formato, ImpresionEtiqueta::FORMATOS, true) ? $formato : 'html',
            'modo' => $modo === 'etiqueta' ? 'etiqueta' : 'hoja',
            'cantidad' => $assets->count() * max(1, $copias),
            'copias' => max(1, $copias),
            'activos' => $assets->pluck('public_id')->values()->all(),
            'posicion_inicial' => max(1, $posicion),
            'motivo' => $motivo !== null && trim($motivo) !== '' ? trim($motivo) : null,
            'reimpresion_de_id' => $reimpresionDe,
        ]);
    }
}
