<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Accès exclusif via DocumentNumberingService::next() avec lockForUpdate().
        // Jamais lu/écrit directement depuis un controller ou un model Eloquent.
        // Une ligne = une série (organisation, type, portée, année civile) ; le format est figé à sa création.
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 50);   // 'sale' | 'proforma' | 'delivery_note' | 'purchase_order'
            // id de l'entrepôt ; 0 = niveau organisation (bon de commande). Pas de clé étrangère : une
            // colonne nullable casserait l'unicité (MySQL accepte plusieurs NULL).
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->unsignedSmallInteger('year');  // année civile, fuseau de l'organisation
            $table->string('prefix', 10);          // copie figée à la création de la série
            $table->unsignedTinyInteger('year_format');   // 2 | 4, copie figée
            $table->unsignedTinyInteger('counter_width'); // 4 à 8, copie figée
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamp('created_at')->useCurrent();

            // Nom explicite : le nom généré par Laravel dépasse les 64 caractères autorisés par MySQL.
            $table->unique(
                [
                    'organisation_id', 'document_type', 'scope_id', 'year'],
                'doc_seq_org_type_scope_year_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
