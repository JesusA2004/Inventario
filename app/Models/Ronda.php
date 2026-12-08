<?php

namespace App\Models;

use App\Enums\RondaActivoEstado;
use App\Enums\RondaEstado;
use App\Enums\RondaRecurrencia;
use Carbon\CarbonImmutable;
use Database\Factories\RondaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ronda de escaneo: recorrido programado en el que un responsable verifica,
 * con el QR, que los activos de una sucursal (o área) siguen en su lugar.
 *
 * @property int $id
 * @property string|null $folio
 * @property string $nombre
 * @property int $company_id
 * @property int $branch_id
 * @property int|null $department_id
 * @property int $responsable_id
 * @property CarbonImmutable $programada_para
 * @property string|null $hora_inicio_programada
 * @property CarbonImmutable|null $fecha_limite
 * @property RondaEstado $estado
 * @property CarbonImmutable|null $iniciada_en
 * @property CarbonImmutable|null $completada_en
 * @property CarbonImmutable|null $cancelada_en
 * @property string|null $motivo_cancelacion
 * @property string|null $notas
 * @property RondaRecurrencia $recurrencia
 * @property int|null $ronda_origen_id
 * @property array{asset_type_ids?: list<int>}|null $alcance
 * @property int $total_esperados
 * @property int $total_escaneados
 * @property int $total_no_localizados
 * @property int $total_fuera_de_ruta
 * @property int|null $created_by
 */
class Ronda extends Model
{
    /** @use HasFactory<RondaFactory> */
    use HasFactory;

    protected $table = 'rondas';

    protected $fillable = [
        'folio',
        'nombre',
        'company_id',
        'branch_id',
        'department_id',
        'responsable_id',
        'programada_para',
        'hora_inicio_programada',
        'fecha_limite',
        'estado',
        'iniciada_en',
        'completada_en',
        'cancelada_en',
        'motivo_cancelacion',
        'notas',
        'recurrencia',
        'ronda_origen_id',
        'alcance',
        'total_esperados',
        'total_escaneados',
        'total_no_localizados',
        'total_fuera_de_ruta',
        'created_by',
    ];

    protected $attributes = [
        'estado' => 'programada',
        'recurrencia' => 'ninguna',
        'total_esperados' => 0,
        'total_escaneados' => 0,
        'total_no_localizados' => 0,
        'total_fuera_de_ruta' => 0,
    ];

    protected function casts(): array
    {
        return [
            'estado' => RondaEstado::class,
            'recurrencia' => RondaRecurrencia::class,
            'programada_para' => 'date',
            'fecha_limite' => 'date',
            'iniciada_en' => 'datetime',
            'completada_en' => 'datetime',
            'cancelada_en' => 'datetime',
            'alcance' => 'array',
            'total_esperados' => 'integer',
            'total_escaneados' => 'integer',
            'total_no_localizados' => 'integer',
            'total_fuera_de_ruta' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $ronda): void {
            if (! $ronda->folio) {
                $ronda->folio = self::folioPara($ronda->id);
                $ronda->saveQuietly();
            }
        });
    }

    public static function folioPara(int $id): string
    {
        return 'RON-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Último día en el que la ronda está dentro de plazo.
     */
    public function vencimiento(): CarbonImmutable
    {
        return CarbonImmutable::parse(($this->fecha_limite ?? $this->programada_para)->toDateString());
    }

    public function estaFueraDePlazo(): bool
    {
        $referencia = $this->completada_en ? CarbonImmutable::parse($this->completada_en) : CarbonImmutable::now();

        return $referencia->startOfDay()->greaterThan($this->vencimiento());
    }

    public function totalPendientes(): int
    {
        return max(0, $this->total_esperados - $this->total_escaneados - $this->total_no_localizados);
    }

    public function porcentaje(): int
    {
        return $this->total_esperados > 0
            ? (int) floor(($this->total_escaneados / $this->total_esperados) * 100)
            : 0;
    }

    /**
     * Serie a la que pertenece: el id de la primera ronda de la recurrencia.
     */
    public function serieId(): int
    {
        return $this->ronda_origen_id ?? $this->id;
    }

    /**
     * @param  Builder<Ronda>  $query
     * @return Builder<Ronda>
     */
    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->whereIn('estado', RondaEstado::abiertas());
    }

    /**
     * Rondas que el usuario puede ver: quien gestiona ve todas; quien solo
     * las realiza ve únicamente las suyas; el perfil de consulta ve todas.
     *
     * @param  Builder<Ronda>  $query
     * @return Builder<Ronda>
     */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        if ($user->can('gestionar-rondas') || ! $user->can('realizar-rondas')) {
            return $query;
        }

        return $query->where('responsable_id', $user->id);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<Ronda, $this>
     */
    public function origen(): BelongsTo
    {
        return $this->belongsTo(Ronda::class, 'ronda_origen_id');
    }

    /**
     * @return HasMany<RondaActivo, $this>
     */
    public function activos(): HasMany
    {
        return $this->hasMany(RondaActivo::class);
    }

    /**
     * @return HasMany<RondaActivo, $this>
     */
    public function activosPendientes(): HasMany
    {
        return $this->hasMany(RondaActivo::class)
            ->where('esperado', true)
            ->where('estado', RondaActivoEstado::Pendiente);
    }

    /**
     * @return HasMany<RondaEscaneo, $this>
     */
    public function escaneos(): HasMany
    {
        return $this->hasMany(RondaEscaneo::class);
    }
}
