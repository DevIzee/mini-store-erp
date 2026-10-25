<?php

namespace Database\Factories;

use App\Modules\Core\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    protected $model = Organisation::class;

    /** Organisation minimale valide ; le reste vient des défauts de la migration. */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'currency_code' => 'XOF',
            'timezone' => 'Africa/Abidjan',
            'language' => 'fr',
        ];
    }
}
