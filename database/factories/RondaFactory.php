<?php

namespace Database\Factories;

use App\Enums\RondaEstado;
use App\Enums\RondaRecurrencia;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Ronda;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ronda>
 */
class RondaFactory extends Factory
{
    protected $model = Ronda::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Ronda '.fake()->city(),
            'company_id' => fn () => Company::create([
                'name' => 'Empresa '.fake()->unique()->numerify('###'),
                'code' => strtoupper(fake()->unique()->lexify('???')),
                'active' => true,
            ])->id,
            'branch_id' => fn (array $attributes) => Branch::create([
                'company_id' => $attributes['company_id'],
                'name' => 'Sucursal '.fake()->unique()->numerify('###'),
                'code' => strtoupper(fake()->unique()->lexify('????')),
                'active' => true,
            ])->id,
            'responsable_id' => User::factory(),
            'programada_para' => now()->toDateString(),
            'estado' => RondaEstado::Programada,
            'recurrencia' => RondaRecurrencia::Ninguna,
            'alcance' => ['asset_type_ids' => []],
        ];
    }

    public function enCurso(): static
    {
        return $this->state(fn () => [
            'estado' => RondaEstado::EnCurso,
            'iniciada_en' => now(),
        ]);
    }
}
