<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'code',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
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

    /**
     * Las áreas no guardan ID de People (People sólo manda el nombre del
     * departamento de cada colaborador y la sincronización la busca o la crea
     * por nombre). Se considera "de People" mientras tenga dentro al menos un
     * colaborador sincronizado: renombrarla o borrarla haría que la siguiente
     * sincronización la duplicara. Sin colaboradores de People es propia.
     */
    public function isFromPeople(): bool
    {
        return $this->responsiblePeople()->whereNotNull('people_colaborador_id')->exists();
    }

    /**
     * @param  Builder<Department>  $query
     * @return Builder<Department>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
