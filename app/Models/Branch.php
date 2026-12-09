<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'code',
        'address',
        'city',
        'state',
        'phone',
        'notes',
        'active',
        'people_sucursal_id',
        'people_sincronizado_en',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'people_sincronizado_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<ResponsiblePerson, $this>
     */
    public function responsiblePeople(): HasMany
    {
        return $this->hasMany(ResponsiblePerson::class);
    }

    /**
     * @return HasMany<Asset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    /** Llegó (o quedó vinculado) desde People: no se edita ni elimina a mano. */
    public function isFromPeople(): bool
    {
        return $this->people_sucursal_id !== null;
    }

    /**
     * @param  Builder<Branch>  $query
     * @return Builder<Branch>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
