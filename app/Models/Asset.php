<?php

namespace App\Models;

use App\Enums\AssetFileType;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'department_id',
        'internal_code',
        'asset_type_id',
        'name',
        'brand_id',
        'model',
        'serial_number',
        'status',
        'in_inventory',
        'current_responsible_id',
        'delivered_by_responsible_id',
        'components',
        'specifications',
        'notes',
        'invoice_url',
        'purchase_date',
        'acquired_at',
        'decommissioned_at',
        'decommission_reason',
        'decommission_notes',
        'last_reviewed_at',
        'created_by',
        // Datos financieros y de garantía.
        'valor_adquisicion',
        'moneda',
        'proveedor_id',
        'numero_factura',
        'garantia_hasta',
        'vida_util_meses',
        'valor_residual',
        'metodo_depreciacion',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'in_inventory' => 'boolean',
            'purchase_date' => 'date',
            'acquired_at' => 'date',
            'decommissioned_at' => 'date',
            'last_reviewed_at' => 'date',
            'valor_adquisicion' => 'decimal:2',
            'valor_residual' => 'decimal:2',
            'garantia_hasta' => 'date',
            'vida_util_meses' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $asset): void {
            if (! $asset->public_id) {
                $asset->public_id = (string) Str::ulid();
            }
        });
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
     * @return BelongsTo<AssetType, $this>
     */
    public function assetType(): BelongsTo
    {
        return $this->belongsTo(AssetType::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<ResponsiblePerson, $this>
     */
    public function currentResponsible(): BelongsTo
    {
        return $this->belongsTo(ResponsiblePerson::class, 'current_responsible_id');
    }

    /**
     * @return BelongsTo<ResponsiblePerson, $this>
     */
    public function deliveredByResponsible(): BelongsTo
    {
        return $this->belongsTo(ResponsiblePerson::class, 'delivered_by_responsible_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AssetFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(AssetFile::class);
    }

    /**
     * La foto más reciente del activo, usada como miniatura en el listado.
     *
     * @return HasOne<AssetFile, $this>
     */
    public function latestPhoto(): HasOne
    {
        return $this->hasOne(AssetFile::class)->where('type', AssetFileType::Foto)->latestOfMany();
    }

    /**
     * @return HasMany<AssetMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class)->latest();
    }

    /**
     * @return HasMany<AssetResponsibility, $this>
     */
    public function responsibilities(): HasMany
    {
        return $this->hasMany(AssetResponsibility::class)->latest('issued_at');
    }

    /**
     * @return HasMany<AssetReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(AssetReview::class)->latest('reviewed_at');
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class)->latest('loan_date');
    }

    /**
     * @return HasMany<Part, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(Part::class, 'related_asset_id');
    }

    /**
     * @return HasMany<AuditItem, $this>
     */
    public function auditItems(): HasMany
    {
        return $this->hasMany(AuditItem::class);
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * @return HasMany<Mantenimiento, $this>
     */
    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class)->orderByDesc('programado_para');
    }

    /**
     * Vida útil efectiva en meses: la capturada en el activo o, si no
     * tiene, la predeterminada de su tipo de activo.
     */
    public function vidaUtilEfectiva(): ?int
    {
        if ($this->vida_util_meses) {
            return (int) $this->vida_util_meses;
        }

        $porTipo = $this->assetType?->getAttribute('vida_util_meses');

        return $porTipo ? (int) $porTipo : null;
    }

    public function activeLoan(): ?Loan
    {
        return $this->loans()->where('status', LoanStatus::Prestado)->first();
    }

    /**
     * @param  Builder<Asset>  $query
     * @return Builder<Asset>
     */
    public function scopeInInventory(Builder $query): Builder
    {
        return $query->where('in_inventory', true);
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
