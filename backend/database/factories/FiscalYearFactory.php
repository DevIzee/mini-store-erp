<?php

namespace Database\Factories;

use App\Modules\Core\Models\FiscalYear;
use App\Modules\Core\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FiscalYear>
 */
class FiscalYearFactory extends Factory
{
    protected $model = FiscalYear::class;

    /** Exercice ouvert couvrant l'année courante, d'une organisation créée à la volée. */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            // Unique par organisation (contrainte UNIQUE organisation_id + name).
            'name' => fake()->unique()->bothify('Exercice ####'),
            'starts_at' => now()->startOfYear()->toDateString(),
            'ends_at' => now()->endOfYear()->toDateString(),
            'status' => 'open',
        ];
    }

    /** Exercice clôturé. */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'closed']);
    }
}
