<?php

namespace Tests\Feature\Modules\Core;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\Warehouse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NumberingSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Réglages de numérotation d'une organisation neuve (ADR-006).
     */
    public function test_valeurs_par_defaut_de_numerotation_de_l_organisation(): void
    {
        $org = Organisation::factory()->create()->fresh();

        $this->assertSame('yearly_reset', $org->numbering_strategy);
        $this->assertSame('BC', $org->doc_prefix_purchase);
        $this->assertSame(4, $org->doc_year_format);
        $this->assertSame(6, $org->doc_counter_width);
        $this->assertSame('0.00', $org->max_line_discount_percent);
    }

    /**
     * Les colonnes remplacées par l'ADR-006 n'existent plus ; les deux logos les remplacent.
     */
    public function test_les_anciennes_colonnes_sont_supprimees(): void
    {
        $removed = ['logo', 'doc_prefix_sale', 'doc_prefix_proforma', 'doc_prefix_delivery', 'sequence_padding', 'template_name'];

        foreach ($removed as $column) {
            $this->assertFalse(Schema::hasColumn('organisations', $column), $column);
        }

        $this->assertTrue(Schema::hasColumn('organisations', 'logo_header_path'));
        $this->assertTrue(Schema::hasColumn('organisations', 'logo_footer_path'));
    }

    /**
     * Les trois préfixes d'un entrepôt sont obligatoires : la base refuse un entrepôt sans préfixe.
     */
    public function test_les_prefixes_d_entrepot_sont_obligatoires(): void
    {
        $org = Organisation::factory()->create();

        $this->expectException(QueryException::class);

        Warehouse::create(['organisation_id' => $org->id, 'name' => 'Sans préfixe']);
    }

    /**
     * La factory fournit trois préfixes valides (lettres A–Z, 1 à 10 caractères).
     */
    public function test_la_factory_d_entrepot_fournit_trois_prefixes(): void
    {
        $warehouse = Warehouse::factory()->create()->fresh();

        $this->assertMatchesRegularExpression('/^[A-Z]{1,10}$/', $warehouse->prefix_sale);
        $this->assertMatchesRegularExpression('/^[A-Z]{1,10}$/', $warehouse->prefix_proforma);
        $this->assertMatchesRegularExpression('/^[A-Z]{1,10}$/', $warehouse->prefix_delivery);
    }

    /**
     * Une série est unique par (organisation, type, portée, année) ; une autre portée,
     * une autre année ou un autre type sont autorisés.
     */
    public function test_une_serie_est_unique_par_organisation_type_portee_annee(): void
    {
        $org = Organisation::factory()->create();
        $series = [
            'organisation_id' => $org->id,
            'document_type' => 'sale',
            'scope_id' => 1,
            'year' => 2026,
            'prefix' => 'FAC',
            'year_format' => 4,
            'counter_width' => 6,
            'last_value' => 0,
        ];

        DB::table('document_sequences')->insert($series);
        DB::table('document_sequences')->insert([...$series, 'scope_id' => 2]);
        DB::table('document_sequences')->insert([...$series, 'year' => 2027]);
        DB::table('document_sequences')->insert([...$series, 'document_type' => 'proforma']);

        $this->expectException(QueryException::class);

        DB::table('document_sequences')->insert($series);
    }
}
