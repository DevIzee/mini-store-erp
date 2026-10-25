<?php

namespace Database\Factories;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * Mot de passe haché une seule fois par process (bcrypt est lent même avec BCRYPT_ROUNDS=4).
     */
    protected static ?string $password;

    /**
     * Utilisateur actif ; son rôle est créé dans la MÊME organisation
     * (l'ordre des clés compte : organisation_id est résolu avant role_id).
     */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            'role_id' => fn (array $attributes) => Role::factory()
                ->create(['organisation_id' => $attributes['organisation_id']])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'timezone' => 'Africa/Abidjan',
            'language' => 'fr',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Email non vérifié.
     */
    public function unverified(): static
    {
        return $this->state(
            fn (array $attributes) => [
                'email_verified_at' => null,
            ]
        );
    }
}
