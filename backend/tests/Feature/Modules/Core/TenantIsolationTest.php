<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\User;
use App\Modules\Core\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Aucun endpoint scopé n'existe encore dans Core : on enregistre deux routes sondes
     * avec la même pile de middleware que la production (session SPA, auth, contexte tenant).
     */
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'set.tenant'])
            ->prefix('api/v1/_probe')
            ->group(function () {
                Route::get('warehouses', fn () => response()->json([
                    'ids' => Warehouse::orderBy('id')->pluck('id'),
                ]));
                Route::get('warehouses/{id}', fn ($id) => response()->json([
                    'id' => Warehouse::findOrFail($id)->id,
                ]));
            });
    }

    /**
     * Simule la SPA connectée en tant qu'utilisateur de $org (tenant_id en session, ADR-002).
     * À appeler APRÈS la création des données du test : la requête lie le tenant à l'application.
     */
    private function asUserOf(Organisation $org): static
    {
        $user = User::factory()->create(['organisation_id' => $org->id]);

        /** @var User $user */
        return $this->actingAs($user)
            ->withSession(['tenant_id' => $org->id])
            ->withHeaders(['Referer' => 'http://localhost']);
    }

    /**
     * Une ressource d'un autre tenant est invisible : 404, jamais 403 (qui confirmerait son existence).
     */
    public function test_ressource_d_un_autre_tenant_retourne_404(): void
    {
        $orgA = Organisation::factory()->create();
        $orgB = Organisation::factory()->create();
        $warehouseA = Warehouse::factory()->create(['organisation_id' => $orgA->id]);

        $this->asUserOf($orgB)
            ->getJson("/api/v1/_probe/warehouses/{$warehouseA->id}")
            ->assertNotFound();
    }

    /**
     * Témoin : la même route renvoie 200 pour le tenant propriétaire
     * (prouve que le 404 ci-dessus vient bien du scope, pas d'une route cassée).
     */
    public function test_ressource_du_meme_tenant_est_accessible(): void
    {
        $org = Organisation::factory()->create();
        $warehouse = Warehouse::factory()->create(['organisation_id' => $org->id]);

        $this->asUserOf($org)
            ->getJson("/api/v1/_probe/warehouses/{$warehouse->id}")
            ->assertOk()
            ->assertJsonPath('id', $warehouse->id);
    }

    /**
     * Une liste ne contient que les ressources du tenant courant.
     */
    public function test_liste_ne_contient_que_les_ressources_du_tenant(): void
    {
        $orgA = Organisation::factory()->create();
        $orgB = Organisation::factory()->create();
        Warehouse::factory()->create(['organisation_id' => $orgA->id]);
        $warehouseB = Warehouse::factory()->create(['organisation_id' => $orgB->id]);

        $this->asUserOf($orgB)
            ->getJson('/api/v1/_probe/warehouses')
            ->assertOk()
            ->assertExactJson(['ids' => [$warehouseB->id]]);
    }

    /**
     * À la création, organisation_id est rempli automatiquement depuis le tenant courant.
     */
    public function test_organisation_id_est_rempli_a_la_creation(): void
    {
        $org = Organisation::factory()->create();
        app()->instance('tenant_id', $org->id);

        $warehouse = Warehouse::create(['name' => 'Dépôt auto']);

        $this->assertSame($org->id, $warehouse->organisation_id);
    }
}
