<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Warehouse;
use App\Modules\Core\Services\DocumentNumberingService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class DocumentNumberingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): DocumentNumberingService
    {
        return new DocumentNumberingService;
    }

    /** Date de test, par défaut en UTC (le fuseau de l'organisation est appliqué par le service). */
    private function at(string $datetime): Carbon
    {
        return Carbon::parse($datetime, 'UTC');
    }

    /**
     * Organisation (4 chiffres d'année, compteur sur 6) et un entrepôt aux préfixes FAC / PRO / BL.
     *
     * @return array{0: Organisation, 1: Warehouse}
     */
    private function tenant(array $organisation = []): array
    {
        $org = Organisation::factory()->create($organisation);
        $warehouse = $this->warehouse($org);

        return [$org, $warehouse];
    }

    private function warehouse(
        Organisation $org,
        string $sale = 'FAC',
        string $proforma = 'PRO',
        string $delivery = 'BL'
    ): Warehouse {
        return Warehouse::factory()->create([
            'organisation_id' => $org->id,
            'prefix_sale' => $sale,
            'prefix_proforma' => $proforma,
            'prefix_delivery' => $delivery,
        ]);
    }

    public function test_format_complet_et_incrementation(): void
    {
        [$org, $warehouse] = $this->tenant();
        $at = $this->at('2026-11-15 10:00:00');

        $this->assertSame('FAC-2026-11-000001', $this->service()->next($org->id, 'sale', $warehouse->id, $at));
        $this->assertSame('FAC-2026-11-000002', $this->service()->next($org->id, 'sale', $warehouse->id, $at));
    }

    public function test_annee_sur_deux_chiffres(): void
    {
        [$org, $warehouse] = $this->tenant(['doc_year_format' => 2]);

        $this->assertSame(
            'FAC-26-11-000001',
            $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-11-15 10:00:00'))
        );
    }

    /**
     * Le compteur est annuel et continu : il ne repart pas à zéro chaque mois.
     */
    public function test_le_compteur_continue_d_un_mois_a_l_autre(): void
    {
        [$org, $warehouse] = $this->tenant();

        $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-11-15 10:00:00'));

        $this->assertSame(
            'FAC-2026-12-000002',
            $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-12-02 10:00:00'))
        );
    }

    public function test_le_compteur_repart_a_un_chaque_annee(): void
    {
        [$org, $warehouse] = $this->tenant();

        $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-12-31 10:00:00'));

        $this->assertSame(
            'FAC-2027-01-000001',
            $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2027-01-02 10:00:00'))
        );
    }

    /**
     * Une série par entrepôt et par type de document : chacune démarre à 1.
     */
    public function test_series_independantes_par_entrepot_et_par_type(): void
    {
        [$org, $warehouseA] = $this->tenant();
        $warehouseB = $this->warehouse($org, 'BOU', 'PRB', 'BLB');
        $at = $this->at('2026-11-15 10:00:00');
        $service = $this->service();

        $this->assertSame('FAC-2026-11-000001', $service->next($org->id, 'sale', $warehouseA->id, $at));
        $this->assertSame('FAC-2026-11-000002', $service->next($org->id, 'sale', $warehouseA->id, $at));
        $this->assertSame('BOU-2026-11-000001', $service->next($org->id, 'sale', $warehouseB->id, $at));
        $this->assertSame('PRO-2026-11-000001', $service->next($org->id, 'proforma', $warehouseA->id, $at));
        $this->assertSame('BL-2026-11-000001', $service->next($org->id, 'delivery_note', $warehouseA->id, $at));
    }

    /**
     * Le bon de commande n'a pas d'entrepôt : sa série est par organisation (portée 0).
     */
    public function test_bon_de_commande_serie_par_organisation(): void
    {
        [$org] = $this->tenant();
        $at = $this->at('2026-11-15 10:00:00');

        $this->assertSame('BC-2026-11-000001', $this->service()->next($org->id, 'purchase_order', 0, $at));
        $this->assertSame('BC-2026-11-000002', $this->service()->next($org->id, 'purchase_order', 0, $at));
    }

    /**
     * Année et mois suivent le fuseau de l'organisation : 31/12 à 23h30 UTC est déjà le 1er janvier
     * 2027 à Auckland, donc la série et le numéro sont ceux de 2027.
     */
    public function test_annee_et_mois_suivent_le_fuseau_de_l_organisation(): void
    {
        [$org, $warehouse] = $this->tenant(['timezone' => 'Pacific/Auckland']);

        $this->assertSame(
            'FAC-2027-01-000001',
            $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-12-31 23:30:00'))
        );
    }

    /**
     * Le format est copié dans la série à sa création : changer un réglage en cours d'année
     * ne change pas la série existante, mais s'applique à la série de l'année suivante.
     */
    public function test_le_format_est_fige_a_la_creation_de_la_serie(): void
    {
        [$org, $warehouse] = $this->tenant();
        $service = $this->service();

        $this->assertSame(
            'FAC-2026-11-000001',
            $service->next($org->id, 'sale', $warehouse->id, $this->at('2026-11-15 10:00:00'))
        );

        DB::table('warehouses')->where('id', $warehouse->id)->update(['prefix_sale' => 'XYZ']);
        $org->update(['doc_counter_width' => 8, 'doc_year_format' => 2]);

        $this->assertSame(
            'FAC-2026-11-000002',
            $service->next($org->id, 'sale', $warehouse->id, $this->at('2026-11-20 10:00:00'))
        );
        $this->assertSame(
            'XYZ-27-01-00000001',
            $service->next($org->id, 'sale', $warehouse->id, $this->at('2027-01-05 10:00:00'))
        );
    }

    /**
     * Un préfixe déjà utilisé par une autre portée de l'organisation est refusé à la création de la série.
     */
    public function test_un_prefixe_deja_utilise_par_un_autre_entrepot_est_refuse(): void
    {
        [$org, $warehouseA] = $this->tenant();
        $warehouseB = $this->warehouse($org, 'ZZZ', 'PRB', 'BLB');
        $at = $this->at('2026-11-15 10:00:00');

        $this->service()->next($org->id, 'sale', $warehouseA->id, $at); // série FAC de l'entrepôt A

        DB::table('warehouses')->where('id', $warehouseB->id)->update(['prefix_sale' => 'FAC']);

        $this->expectException(DomainException::class);

        $this->service()->next($org->id, 'sale', $warehouseB->id, $at);
    }

    /**
     * Contrôle utilisé à la saisie d'un entrepôt : le préfixe est libre pour sa propre portée,
     * pris par un autre entrepôt, ou libre pour un autre type de document.
     */
    public function test_prefix_is_available_tient_compte_des_autres_entrepots(): void
    {
        [$org, $warehouseA] = $this->tenant();
        $warehouseB = $this->warehouse($org, 'ZZZ', 'PRB', 'BLB');
        $service = $this->service();

        $this->assertTrue($service->prefixIsAvailable($org->id, 'sale', 'FAC', $warehouseA->id));
        $this->assertFalse($service->prefixIsAvailable($org->id, 'sale', 'FAC', $warehouseB->id));
        $this->assertTrue($service->prefixIsAvailable($org->id, 'sale', 'NEW', $warehouseB->id));
        $this->assertTrue($service->prefixIsAvailable($org->id, 'proforma', 'FAC', $warehouseB->id));
    }

    /**
     * Deux organisations peuvent avoir le même préfixe et le même numéro.
     */
    public function test_deux_organisations_peuvent_partager_un_prefixe(): void
    {
        [$orgA, $warehouseA] = $this->tenant();
        [$orgB, $warehouseB] = $this->tenant();
        $at = $this->at('2026-11-15 10:00:00');

        $this->assertSame('FAC-2026-11-000001', $this->service()->next($orgA->id, 'sale', $warehouseA->id, $at));
        $this->assertSame('FAC-2026-11-000001', $this->service()->next($orgB->id, 'sale', $warehouseB->id, $at));
    }

    public function test_un_type_de_document_inconnu_est_refuse(): void
    {
        [$org, $warehouse] = $this->tenant();

        $this->expectException(InvalidArgumentException::class);

        $this->service()->next($org->id, 'invoice', $warehouse->id);
    }

    public function test_un_bon_de_commande_exige_la_portee_organisation(): void
    {
        [$org, $warehouse] = $this->tenant();

        $this->expectException(InvalidArgumentException::class);

        $this->service()->next($org->id, 'purchase_order', $warehouse->id);
    }

    public function test_une_vente_exige_un_entrepot(): void
    {
        [$org] = $this->tenant();

        $this->expectException(InvalidArgumentException::class);

        $this->service()->next($org->id, 'sale', 0);
    }

    /**
     * L'entrepôt d'une autre organisation ne peut pas servir de portée.
     */
    public function test_l_entrepot_d_une_autre_organisation_est_refuse(): void
    {
        [$orgA] = $this->tenant();
        [, $warehouseB] = $this->tenant();

        $this->expectException(InvalidArgumentException::class);

        $this->service()->next($orgA->id, 'sale', $warehouseB->id, $this->at('2026-11-15 10:00:00'));
    }

    /**
     * Un échec après la prise du numéro annule tout (y compris la création de la série) : aucun trou.
     */
    public function test_un_echec_ne_laisse_aucun_trou(): void
    {
        [$org, $warehouse] = $this->tenant();
        $at = $this->at('2026-11-15 10:00:00');
        $service = $this->service();

        try {
            DB::transaction(function () use ($service, $org, $warehouse, $at) {
                $this->assertSame('FAC-2026-11-000001', $service->next($org->id, 'sale', $warehouse->id, $at));

                throw new RuntimeException('échec simulé après la prise du numéro');
            });
        } catch (RuntimeException) {
            // attendu : la transaction est annulée
        }

        $this->assertSame('FAC-2026-11-000001', $service->next($org->id, 'sale', $warehouse->id, $at));
    }

    /**
     * Le numéro est pris par un SELECT ... FOR UPDATE, dans une transaction (le verrou tient
     * jusqu'à la fin de la transaction du document). Le blocage réel entre deux connexions se
     * vérifie à la main (voir le handoff).
     */
    public function test_le_numero_est_pris_avec_un_verrou_dans_la_transaction(): void
    {
        [$org, $warehouse] = $this->tenant();
        $base = DB::transactionLevel();
        $levels = [];

        DB::listen(function ($query) use (&$levels) {
            if (str_contains(strtolower($query->sql), 'for update')) {
                $levels[] = DB::transactionLevel();
            }
        });

        $this->service()->next($org->id, 'sale', $warehouse->id, $this->at('2026-11-15 10:00:00'));

        $this->assertNotEmpty($levels);
        foreach ($levels as $level) {
            $this->assertGreaterThan($base, $level);
        }
    }

    public function test_affichage_sans_tirets(): void
    {
        $this->assertSame('FAC202611000001', DocumentNumberingService::display('FAC-2026-11-000001'));
        $this->assertSame('M2611000001', DocumentNumberingService::display('M-26-11-000001'));
    }
}
