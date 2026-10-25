<?php

namespace Database\Factories;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    /**
     * Rôle niveau 1 d'une organisation créée à la volée (surchargeable via create([...])).
     */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            // Unique par organisation (contrainte UNIQUE organisation_id + name).
            'name' => fake()->unique()->bothify('Role_####'),
            'is_system' => false,
            'is_active' => true,
            'hierarchy_level' => 1,
        ];
    }
}
