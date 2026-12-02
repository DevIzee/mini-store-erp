<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\FiscalYear;
use App\Modules\Core\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckFiscalYearTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Langue par défaut et date fixées (messages comparés en littéral, exercices dépendants de la date),
     * + route sonde derrière la pile d'une route financière : auth, contexte tenant, exercice fiscal.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'en']);
        $this->travelTo(Carbon::parse('2026-11-15 10:00:00', 'UTC'));

        Route::middleware(['api', 'auth:sanctum', 'set.tenant', 'check.fiscal'])
            ->prefix('api/v1/_probe')
            ->group(function () {
                Route::get('financial', fn () => response()->json([
                    'fiscal_year_id' => request('current_fiscal_year_id'),
                ]));
            });
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    private function organisation(string $mode, array $attributes = []): Organisation
    {
        return Organisation::factory()->create(['fiscal_year_mode' => $mode, ...$attributes]);
    }

    private function fiscalYear(Organisation $org, string $start, string $end, bool $closed = false): FiscalYear
    {
        $factory = $closed ? FiscalYear::factory()->closed() : FiscalYear::factory();

        return $factory->create([
            'organisation_id' => $org->id,
            'name' => 'Exercice '.substr($start, 0, 4),
            'starts_at' => $start,
            'ends_at' => $end,
        ]);
    }

    // ─── Mode « managed » : l'exercice doit exister et couvrir la date ─────────

    public function test_managed_sans_exercice_retourne_fiscal_year_closed(): void
    {
        $org = $this->organisation('managed');

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertExactJson([
                'success' => false,
                'error' => 'FISCAL_YEAR_CLOSED',
                'message' => 'No open fiscal year. Create or open one before continuing.',
            ]);

        $this->assertSame(0, FiscalYear::where('organisation_id', $org->id)->count());
    }

    public function test_managed_exercice_cloture_retourne_fiscal_year_closed(): void
    {
        $org = $this->organisation('managed');
        $this->fiscalYear($org, '2026-01-01', '2026-12-31', closed: true);

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');
    }

    /**
     * Témoin : avec un exercice ouvert qui couvre la date, la requête passe et son id est injecté
     * (évite une seconde requête dans le controller).
     */
    public function test_managed_exercice_ouvert_laisse_passer_et_injecte_son_id(): void
    {
        $org = $this->organisation('managed');
        $fiscalYear = $this->fiscalYear($org, '2026-01-01', '2026-12-31');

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
        $orgA = $this->organisation('managed');
        $orgB = $this->organisation('managed');
        $this->fiscalYear($orgA, '2026-01-01', '2026-12-31');

        $this->asUserOf($orgB)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');
    }

    public function test_exercice_ferme_est_localise_en_francais(): void
    {
        $org = $this->organisation('managed');

        $this->asUserOf($org, 'fr')
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Aucun exercice fiscal ouvert. Créez ou ouvrez un exercice avant de continuer.'
            );
    }

    // ─── Mode « simple » : l'exercice est créé automatiquement ─────────────────

    public function test_simple_cree_l_exercice_courant_s_il_n_existe_pas(): void
    {
        $org = $this->organisation('simple');

        $response = $this->asUserOf($org)->getJson('/api/v1/_probe/financial');

        $fiscalYear = FiscalYear::where('organisation_id', $org->id)->sole();
        $response->assertOk()->assertJsonPath('fiscal_year_id', $fiscalYear->id);
        $this->assertSame('Exercice 2026', $fiscalYear->name);
        $this->assertSame('2026-01-01', $fiscalYear->starts_at->toDateString());
        $this->assertSame('2026-12-31', $fiscalYear->ends_at->toDateString());
        $this->assertSame('open', $fiscalYear->status);
    }

    public function test_simple_reutilise_l_exercice_ouvert_sans_en_creer_un_autre(): void
    {
        $org = $this->organisation('simple');
        $fiscalYear = $this->fiscalYear($org, '2026-01-01', '2026-12-31');

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertOk()
            ->assertJsonPath('fiscal_year_id', $fiscalYear->id);

        $this->assertSame(1, FiscalYear::where('organisation_id', $org->id)->count());
    }

    /**
     * Un exercice clôturé qui couvre la date reste un refus : on ne crée pas d'exercice par-dessus.
     */
    public function test_simple_exercice_cloture_refuse_sans_en_creer_un_nouveau(): void
    {
        $org = $this->organisation('simple');
        $this->fiscalYear($org, '2026-01-01', '2026-12-31', closed: true);

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');

        $this->assertSame(1, FiscalYear::where('organisation_id', $org->id)->count());
    }

    /**
     * L'exercice commence au dernier anniversaire de fiscal_year_start (jour et mois) :
     * début au 1er juillet, au 15 novembre 2026 → du 01/07/2026 au 30/06/2027.
     */
    public function test_simple_respecte_le_debut_d_exercice_de_l_organisation(): void
    {
        $org = $this->organisation('simple', ['fiscal_year_start' => '2025-07-01']);

        $this->asUserOf($org)->getJson('/api/v1/_probe/financial')->assertOk();

        $fiscalYear = FiscalYear::where('organisation_id', $org->id)->sole();
        $this->assertSame('Exercice 2026', $fiscalYear->name);
        $this->assertSame('2026-07-01', $fiscalYear->starts_at->toDateString());
        $this->assertSame('2027-06-30', $fiscalYear->ends_at->toDateString());
    }

    /**
     * Au changement d'année, le nouvel exercice est créé et l'ancien, devenu passé, est clos
     * automatiquement dans la même transaction (mode simple : personne ne gère les exercices).
     */
    public function test_simple_cree_le_nouvel_exercice_et_clot_l_ancien(): void
    {
        $org = $this->organisation('simple');
        $previous = $this->fiscalYear($org, '2026-01-01', '2026-12-31');
        $this->travelTo(Carbon::parse('2027-01-05 10:00:00', 'UTC'));

        $response = $this->asUserOf($org)->getJson('/api/v1/_probe/financial');

        $current = FiscalYear::where('organisation_id', $org->id)->where('name', 'Exercice 2027')->sole();
        $response->assertOk()->assertJsonPath('fiscal_year_id', $current->id);
        $this->assertSame('open', $current->status);
        $this->assertSame('closed', $previous->fresh()->status);
        $this->assertSame(2, FiscalYear::where('organisation_id', $org->id)->count());
    }

    /**
     * Tous les exercices passés encore ouverts sont clos, pas seulement le dernier.
     */
    public function test_simple_clot_tous_les_exercices_passes_encore_ouverts(): void
    {
        $org = $this->organisation('simple');
        $first = $this->fiscalYear($org, '2025-01-01', '2025-12-31');
        $second = $this->fiscalYear($org, '2026-01-01', '2026-12-31');
        $this->travelTo(Carbon::parse('2027-01-05 10:00:00', 'UTC'));

        $this->asUserOf($org)->getJson('/api/v1/_probe/financial')->assertOk();

        $this->assertSame('closed', $first->fresh()->status);
        $this->assertSame('closed', $second->fresh()->status);
    }

    /**
     * Mode managed : rien n'est créé ni clos automatiquement, la gestion reste manuelle.
     */
    public function test_managed_ne_clot_ni_ne_cree_rien_automatiquement(): void
    {
        $org = $this->organisation('managed');
        $old = $this->fiscalYear($org, '2025-01-01', '2025-12-31');

        $this->asUserOf($org)
            ->getJson('/api/v1/_probe/financial')
            ->assertStatus(422)
            ->assertJsonPath('error', 'FISCAL_YEAR_CLOSED');

        $this->assertSame('open', $old->fresh()->status);
        $this->assertSame(1, FiscalYear::where('organisation_id', $org->id)->count());
    }

    /**
     * La date du jour est celle du fuseau de l'organisation : 31/12 à 23h30 UTC est déjà le
     * 1er janvier 2027 à Auckland, donc l'exercice 2026 ne couvre plus la date.
     */
    public function test_la_date_du_jour_suit_le_fuseau_de_l_organisation(): void
    {
        $org = $this->organisation('simple', ['timezone' => 'Pacific/Auckland']);
        $this->fiscalYear($org, '2026-01-01', '2026-12-31');
        $this->travelTo(Carbon::parse('2026-12-31 23:30:00', 'UTC'));

        $response = $this->asUserOf($org)->getJson('/api/v1/_probe/financial');

        $current = FiscalYear::where('organisation_id', $org->id)->where('name', 'Exercice 2027')->sole();
        $response->assertOk()->assertJsonPath('fiscal_year_id', $current->id);
    }
}
