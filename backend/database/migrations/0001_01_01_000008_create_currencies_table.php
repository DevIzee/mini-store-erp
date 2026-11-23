<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catalogue global des devises, géré par le SuperAdmin : pas d'organisation_id (ADR-006).
        Schema::create('currencies', function (Blueprint $table) {
            $table->string('code', 3)->primary();           // 'XOF'
            $table->string('name', 100);
            $table->string('symbol', 10);                   // 'F CFA'
            $table->unsignedTinyInteger('decimals')->default(0); // décimales d'affichage et d'arrondi
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Donnée de référence dont dépend le schéma (organisations.currency_code) :
        // insérée ici et non dans un seeder, pour que les tests l'aient aussi.
        DB::table('currencies')->insert([
            'code' => 'XOF',
            'name' => 'Franc CFA (UEMOA)',
            'symbol' => 'F CFA',
            'decimals' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
