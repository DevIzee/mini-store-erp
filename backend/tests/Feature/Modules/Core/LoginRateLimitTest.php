<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seuil fixé à 3 et langue fixée : le test ne dépend ni du .env local ni du défaut de production.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en', 'auth.login_max_attempts' => 3]);
    }

    /**
     * Tentative de connexion depuis la SPA (Referer requis par Sanctum, voir AuthTest).
     */
    private function attempt(string $login, string $password = 'mauvais-mot-de-passe'): TestResponse
    {
        return $this->withHeaders(['Referer' => 'http://localhost'])
            ->postJson('/api/v1/auth/login', ['login' => $login, 'password' => $password]);
    }

    /**
     * Au-delà du seuil : 429 TOO_MANY_REQUESTS, avec Retry-After (enveloppe unifiée).
     */
    public function test_la_tentative_au_dela_de_la_limite_est_refusee(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->attempt('victime@example.test')->assertStatus(422);
        }

        $this->attempt('victime@example.test')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('error', 'TOO_MANY_REQUESTS');
    }

    /**
     * Le compteur est par identifiant : bloquer un compte ne bloque pas les autres
     * (même adresse IP, ici celle des tests).
     */
    public function test_un_autre_identifiant_n_est_pas_bloque(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->attempt('victime@example.test');
        }

        $this->attempt('victime@example.test')->assertStatus(429);
        $this->attempt('autre@example.test')->assertStatus(422);
    }

    /**
     * Témoin : une connexion valide dans la limite fonctionne toujours.
     */
    public function test_une_connexion_valide_dans_la_limite_fonctionne(): void
    {
        User::factory()->create([
            'email' => 'caissier@example.test',
            'password' => 'mot-de-passe-test-123',
        ]);

        $this->attempt('caissier@example.test')->assertStatus(422);

        $this->attempt('caissier@example.test', 'mot-de-passe-test-123')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
