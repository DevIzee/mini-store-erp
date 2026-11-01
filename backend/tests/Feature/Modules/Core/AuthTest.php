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
     * Langue par défaut fixée explicitement : les messages sont comparés en littéral
     * et ne doivent pas dépendre de l'APP_LOCALE du .env local.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en']);
    }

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
     * Login valide : 200, enveloppe de succès avec utilisateur + permissions,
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
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'caissier@example.test')
            ->assertJsonPath('data.permissions', ['sales.create']);
        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas('tenant_id', $org->id);
    }

    /**
     * Mauvais mot de passe : 422 VALIDATION_ERROR, message localisé, non authentifié.
     */
    public function test_login_avec_mauvais_mot_de_passe_est_refuse(): void
    {
        User::factory()->create(
            [
                'email' => 'caissier@example.test',
                'password' => 'bon-mot-de-passe-123',
            ]
        );

        $response = $this->spa()->postJson(
            '/api/v1/auth/login',
            [
                'login' => 'caissier@example.test',
                'password' => 'mauvais-mot-de-passe',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath('error', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.login.0', 'Invalid credentials.');
        $this->assertGuest();
    }

    /**
     * Utilisateur désactivé : même refus qu'un mauvais mot de passe (is_active filtré à la requête).
     */
    public function test_login_utilisateur_inactif_est_refuse(): void
    {
        User::factory()->create(
            [
                'email' => 'inactif@example.test',
                'password' => 'mot-de-passe-test-123',
                'is_active' => false,
            ]
        );

        $response = $this->spa()->postJson(
            '/api/v1/auth/login',
            [
                'login' => 'inactif@example.test',
                'password' => 'mot-de-passe-test-123',
            ]
        );

        $response->assertStatus(422)
            ->assertJsonPath('error', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.login.0', 'Invalid credentials.');
        $this->assertGuest();
    }

    /**
     * Le message d'identifiants incorrects suit Accept-Language (page de login : pas encore d'utilisateur).
     */
    public function test_login_refuse_est_localise_selon_accept_language(): void
    {
        User::factory()->create(
            [
                'email' => 'caissier@example.test',
                'password' => 'bon-mot-de-passe-123',
            ]
        );

        $this->spa()
            ->withHeaders(['Accept-Language' => 'fr'])
            ->postJson(
                '/api/v1/auth/login',
                [
                    'login' => 'caissier@example.test',
                    'password' => 'mauvais-mot-de-passe',
                ]
            )
            ->assertStatus(422)
            ->assertJsonPath('errors.login.0', 'Identifiants incorrects.');
    }

    /**
     * Champs manquants : messages de validation du formulaire localisés (lang/auth.php).
     */
    public function test_login_sans_champs_retourne_les_messages_de_validation(): void
    {
        $this->spa()
            ->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('errors.login.0', 'Email or phone number is required.')
            ->assertJsonPath('errors.password.0', 'Password is required.');
    }

    /**
     * Logout : 200, enveloppe de succès sans données, et l'utilisateur n'est plus authentifié.
     */
    public function test_logout_deconnecte_l_utilisateur(): void
    {
        $user = User::factory()->create();

        /** @var User $user */
        $this->actingAs($user)
            ->spa()
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => null]);

        // Garde 'web' explicite : la garde 'sanctum' met l'utilisateur en cache pendant la requête.
        $this->assertGuest('web');
    }

    /**
     * `me` sans session : 401 (route protégée par auth:sanctum).
     */
    public function test_me_sans_authentification_retourne_401(): void
    {
        $this->spa()->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    /**
     * `me` : renvoie l'utilisateur courant (avec rôle) et les permissions mises en cache en session.
     */
    public function test_me_retourne_utilisateur_et_permissions_de_la_session(): void
    {
        $user = User::factory()->create();

        /** @var User $user */
        $response = $this->actingAs($user)
            ->withSession(['permissions' => ['sales.create']])
            ->spa()
            ->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role.id', $user->role_id)
            ->assertJsonPath('data.permissions', ['sales.create']);
    }
}
