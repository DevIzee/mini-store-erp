<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SetTenantContextTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Langue par défaut fixée (messages comparés en littéral) + route sonde derrière la pile de
     * production (session SPA, auth, contexte tenant), car Core n'a pas encore d'endpoint scopé.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en']);

        Route::middleware(['api', 'auth:sanctum', 'set.tenant'])
            ->prefix('api/v1/_probe')
            ->group(function () {
                Route::get('tenant', fn () => response()->json(['tenant_id' => app('tenant_id')]));
            });
    }

    /**
     * Utilisateur authentifié mais sans tenant_id en session : 401 SESSION_EXPIRED.
     */
    public function test_session_sans_tenant_retourne_session_expiree(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['language' => 'en']);

        $this->actingAs($user)
            ->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/v1/_probe/tenant')
            ->assertStatus(401)
            ->assertExactJson([
                'success' => false,
                'error' => 'SESSION_EXPIRED',
                'message' => 'Session expired. Please sign in again.',
            ]);
    }

    /**
     * Le message de session expirée est localisé (fr).
     */
    public function test_session_expiree_est_localisee_en_francais(): void
    {
        // users.language l'emporte sur Accept-Language (SetLocale) : l'utilisateur est francophone.
        /** @var User $user */
        $user = User::factory()->create(['language' => 'fr']);

        $this->actingAs($user)
            ->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/v1/_probe/tenant')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Session expirée. Veuillez vous reconnecter.');
    }

    /**
     * Témoin : avec un tenant en session, la requête passe et le tenant est lié à l'application
     * (prouve que le 401 ci-dessus vient bien de l'absence de tenant, pas d'une route cassée).
     */
    public function test_tenant_en_session_est_lie_a_l_application(): void
    {
        $org = Organisation::factory()->create();

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/tenant')
            ->assertOk()
            ->assertJsonPath('tenant_id', $org->id);
    }
}
