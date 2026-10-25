<?php

namespace Database\Factories;

use App\Modules\Core\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    /**
     * Permission `<ressource>.read` unique ; le groupe est le préfixe du nom (comme PermissionSeeder).
     */
    public function definition(): array
    {
        $resource = fake()->unique()->lexify('????????');

        return [
            'name' => $resource.'.read',
            'permission_group' => $resource,
        ];
    }
}
