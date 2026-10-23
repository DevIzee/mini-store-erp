<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tax_type_id')->constrained('tax_types')->restrictOnDelete();
            $table->string('name', 100);          // 'TVA 18%', 'TVA 0% (exonéré)'
            $table->decimal('rate', 5, 2);        // 18.00
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organisation_id', 'name']);
            $table->index(['organisation_id', 'is_active']);
        });

        // Taxe par défaut de l'organisation. Ajoutée ici car `taxes` doit exister avant.
        // La règle « la taxe par défaut ne peut être ni supprimée ni désactivée »
        // est appliquée par l'application ; nullOnDelete n'est qu'un filet de sécurité.
        Schema::table('organisations', function (Blueprint $table) {
            $table->foreignId('default_tax_id')->nullable()
                ->constrained('taxes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_tax_id');
        });

        Schema::dropIfExists('taxes');
    }
};
