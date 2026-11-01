<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\FiscalYear;
use App\Modules\Core\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckFiscalYearTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Langue par défaut fixée (messages comparés en littéral) + route sonde derrière la pile
     * d'une route financière : auth, contexte tenant, exercice fiscal ouvert.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en']);

        Route::middleware(['api', 'auth:sanctum', 'set.tenant', 'check.fiscal'])
            ->prefix('api/v1/_probe')
            ->group(function () {
                Route::get('financial', fn () => response()->json([
                    'fiscal_year_id' => request('current_fiscal_year_id'),
                ]));
            });
    }

    /**
     * Aucun exercice : 422 FISCAL_YEAR_CLOSED, enveloppe d'erreur unifiée.
     */
    public function test_sans_exercice_retourne_fiscal_year_closed(): void
    {
        $org = Organisation::factory()->create();

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertExactJson([
                'success' => false,
                'error' => 'FISCAL_YEAR_CLOSED',
                'message' => 'No open fiscal year. Create or open one before continuing.',
            ]);
    }

    /**
     * Seul un exercice clôturé existe : même refus (le verrou temporel est effectif).
     */
    public function test_exercice_cloture_retourne_fiscal_year_closed(): void
    {
        $org = Organisation::factory()->create();
        FiscalYear::factory()->closed()->create(['organisation_id' => $org->id]);

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');
    }

    /**
     * Témoin : avec un exercice ouvert, la requête passe et son id est injecté dans la requête
     * (évite une seconde requête DB dans le controller).
     */
    public function test_exercice_ouvert_laisse_passer_et_injecte_son_id(): void
    {
        $org = Organisation::factory()->create();
        $fiscalYear = FiscalYear::factory()->create(['organisation_id' => $org->id]);

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertOk()
            ->assertJsonPath('fiscal_year_id', $fiscalYear->id);
    }

    /**
     * Isolation tenant : l'exercice ouvert d'une AUTRE organisation ne compte pas.
     */
    public function test_exercice_ouvert_d_un_autre_tenant_est_ignore(): void
    {
        $orgA = Organisation::factory()->create();
        $orgB = Organisation::factory()->create();
        FiscalYear::factory()->create(['organisation_id' => $orgA->id]);

        $this->asUserOf($orgB)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');
    }

    /**
     * Le message d'exercice fermé est localisé (fr).
     */
    public function test_exercice_ferme_est_localise_en_francais(): void
    {
        $org = Organisation::factory()->create();

        $this->asUserOf($org, 'fr')
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Aucun exercice fiscal ouvert. Créez ou ouvrez un exercice avant de continuer.'
            );
    }
}
