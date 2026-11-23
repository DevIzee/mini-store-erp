<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Currency;
use App\Modules\Core\Models\Organisation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * XOF est une donnée de référence insérée par la migration : les tests ne lancent pas les seeders.
     */
    public function test_xof_est_fourni_par_la_migration(): void
    {
        $xof = Currency::find('XOF');

        $this->assertNotNull($xof);
        $this->assertSame(0, $xof->decimals);
        $this->assertTrue($xof->is_active);
    }

    /**
     * Une organisation est en XOF et arrondit selon les décimales de sa devise (0,5 vers le haut).
     */
    public function test_une_organisation_arrondit_selon_les_decimales_de_sa_devise(): void
    {
        $org = Organisation::factory()->create();

        $this->assertSame('XOF', $org->currency->code);
        $this->assertSame('3', $org->currency->money()->round('2.5'));
    }

    /**
     * Une devise inconnue est refusée par la base (clé étrangère).
     */
    public function test_une_devise_inconnue_est_refusee_par_la_base(): void
    {
        $this->expectException(QueryException::class);

        Organisation::factory()->create(['currency_code' => 'ZZZ']);
    }
}
