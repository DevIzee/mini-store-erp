<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SetLocaleTest extends TestCase
{
    use RefreshDatabase;

    private const EN = 'Authentication required.';

    private const FR = 'Authentification requise.';

    /**
     * Défaut fixé explicitement : le test ne doit pas dépendre de l'APP_LOCALE du .env local.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en']);
    }

    /**
     * Sans en-tête Accept-Language ni utilisateur : langue par défaut (APP_LOCALE).
     */
    public function test_sans_en_tete_la_langue_par_defaut_est_utilisee(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertJsonPath('message', self::EN);
    }

    /**
     * Accept-Language: fr → messages en français (page de login, utilisateur inconnu).
     */
    public function test_accept_language_fr_donne_des_messages_en_francais(): void
    {
        $this->withHeaders(['Accept-Language' => 'fr'])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('message', self::FR);
    }

    /**
     * En-tête de navigateur réaliste (région + priorités) : « fr-FR » est rattaché à « fr ».
     */
    public function test_en_tete_de_navigateur_avec_region_est_rattache_a_la_langue(): void
    {
        $this->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9,en;q=0.8'])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('message', self::FR);
    }

    /**
     * Langue non supportée dans l'en-tête : retour à la langue par défaut.
     */
    public function test_langue_non_supportee_retombe_sur_le_defaut(): void
    {
        $this->withHeaders(['Accept-Language' => 'de'])
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('message', self::EN);
    }

    /**
     * Utilisateur connecté : users.language l'emporte sur Accept-Language.
     */
    public function test_la_langue_de_l_utilisateur_l_emporte_sur_l_en_tete(): void
    {
        Route::middleware('api')->get('api/v1/_probe/locale', fn () => abort(403));
        $user = User::factory()->create(['language' => 'fr']);

        /** @var User $user */
        $this->actingAs($user)
            ->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/v1/_probe/locale')
            ->assertStatus(403)
            ->assertJsonPath('message', "Vous n'avez pas la permission d'effectuer cette action.");
    }

    /**
     * users.language inconnue (ex. « es ») : ignorée, on retombe sur Accept-Language.
     */
    public function test_langue_utilisateur_non_supportee_retombe_sur_l_en_tete(): void
    {
        Route::middleware('api')->get('api/v1/_probe/locale', fn () => abort(403));
        $user = User::factory()->create(['language' => 'es']);

        /** @var User $user */
        $this->actingAs($user)
            ->withHeaders(['Accept-Language' => 'fr'])
            ->getJson('/api/v1/_probe/locale')
            ->assertStatus(403)
            ->assertJsonPath('message', "Vous n'avez pas la permission d'effectuer cette action.");
    }
}
