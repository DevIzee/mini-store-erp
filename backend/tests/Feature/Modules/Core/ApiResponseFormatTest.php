<?php

namespace Tests\Feature\Modules\Core;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApiResponseFormatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Requête non authentifiée : enveloppe d'erreur unifiée, code stable `UNAUTHENTICATED`.
     * Le message est comparé en littéral : avec __() des deux côtés, une clé de langue
     * manquante ferait passer le test à tort (la clé est renvoyée telle quelle).
     */
    public function test_requete_non_authentifiee_retourne_l_enveloppe_d_erreur(): void
    {
        $response = $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(401)->assertExactJson([
            'success' => false,
            'error' => 'UNAUTHENTICATED',
            'message' => 'Authentication required.',
        ]);
    }

    /**
     * Validation échouée : enveloppe d'erreur + champ `errors` par champ, code stable `VALIDATION_ERROR`.
     * Les textes des erreurs par champ ne sont pas comparés ici : ils migrent vers lang/ en 7f.
     */
    public function test_validation_echouee_retourne_l_enveloppe_avec_les_erreurs_par_champ(): void
    {
        $response = $this->withHeaders(['Referer' => 'http://localhost'])
            ->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'VALIDATION_ERROR')
            ->assertJsonPath('message', 'The submitted data is invalid.')
            ->assertJsonStructure(['errors' => ['login', 'password']]);
    }

    /**
     * Route API inexistante : enveloppe d'erreur, code stable `NOT_FOUND`.
     */
    public function test_route_inexistante_retourne_l_enveloppe_not_found(): void
    {
        $this->getJson('/api/v1/cette-route-n-existe-pas')
            ->assertStatus(404)
            ->assertExactJson([
                'success' => false,
                'error' => 'NOT_FOUND',
                'message' => 'Resource not found.',
            ]);
    }

    /**
     * Accès refusé : enveloppe d'erreur, code stable `FORBIDDEN`.
     * Deux chemins : AuthorizationException (policies/gates, convertie en 403 par Laravel)
     * et abort(403).
     */
    public function test_acces_refuse_retourne_l_enveloppe_forbidden(): void
    {
        Route::middleware('api')->prefix('api/v1/_probe')->group(function () {
            Route::get('forbidden-policy', fn () => throw new AuthorizationException);
            Route::get('forbidden-abort', fn () => abort(403));
        });

        foreach (['forbidden-policy', 'forbidden-abort'] as $path) {
            $this->getJson("/api/v1/_probe/{$path}")
                ->assertStatus(403)
                ->assertExactJson([
                    'success' => false,
                    'error' => 'FORBIDDEN',
                    'message' => 'You do not have permission to perform this action.',
                ]);
        }
    }

    /**
     * Limite de débit dépassée : enveloppe d'erreur, code `TOO_MANY_REQUESTS`,
     * et l'en-tête Retry-After du throttle est conservé.
     */
    public function test_trop_de_requetes_retourne_l_enveloppe_et_conserve_retry_after(): void
    {
        Route::middleware(['api', 'throttle:1,1'])
            ->get('api/v1/_probe/throttled', fn () => response()->json(['ok' => true]));

        $this->getJson('/api/v1/_probe/throttled')->assertOk();

        $this->getJson('/api/v1/_probe/throttled')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertExactJson([
                'success' => false,
                'error' => 'TOO_MANY_REQUESTS',
                'message' => 'Too many requests. Please try again later.',
            ]);
    }

    /**
     * Exception non gérée : 500 `INTERNAL_ERROR`, sans aucun détail technique pour le client.
     * Le mode debug est désactivé explicitement : le filet ne s'applique pas en debug.
     */
    public function test_erreur_serveur_retourne_l_enveloppe_sans_detail_technique(): void
    {
        config(['app.debug' => false]);

        Route::middleware('api')
            ->get('api/v1/_probe/boom', fn () => throw new RuntimeException('detail interne secret'));

        $this->getJson('/api/v1/_probe/boom')
            ->assertStatus(500)
            ->assertExactJson([
                'success' => false,
                'error' => 'INTERNAL_ERROR',
                'message' => 'An unexpected error occurred.',
            ]);
    }
}
