<?php

namespace Database\Factories;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    /** Entrepôt actif d'une organisation créée à la volée (surchargeable via create([...])). */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            // Unique par organisation (contrainte UNIQUE organisation_id + name).
            'name' => fake()->unique()->bothify('Depot_####'),
            'is_active' => true,
        ];
    }
}
