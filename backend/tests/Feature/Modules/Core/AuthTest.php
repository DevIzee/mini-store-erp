<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Permission;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Sanctum n'active la session que pour les requêtes
     * issues d'un domaine "stateful"
     * (SANCTUM_STATEFUL_DOMAINS, `localhost` par défaut) :
     * on simule la SPA via Referer.
     */
    private function spa(): static
    {
        return $this->withHeaders(['Referer' => 'http://localhost']);
    }

    /**
     * Login valide : 200, utilisateur + permissions renvoyés,
     * tenant_id et permissions stockés en session (ADR-002).
     */
    public function test_login_valide_retourne_utilisateur_et_permissions(): void
    {
        $org = Organisation::factory()->create();
        $role = Role::factory()->create(['organisation_id' => $org->id]);
        $role->permissions()->attach(Permission::factory()->create(['name' => 'sales.create']));
        $user = User::factory()->create(
            [
                'organisation_id' => $org->id,
                'role_id' => $role->id,
                'email' => 'caissier@example.test',
                'password' => 'mot-de-passe-test-123',
            ]
        );

        $response = $this->spa()->postJson(
            '/api/v1/auth/login',
            [
                'login' => 'caissier@example.test',
                'password' => 'mot-de-passe-test-123',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', 'caissier@example.test')
            ->assertJsonPath('permissions', ['sales.create']);
        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas('tenant_id', $org->id);
    }
}
