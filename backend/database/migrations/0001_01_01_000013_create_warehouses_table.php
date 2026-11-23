<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);

            // Préfixes de numérotation (ADR-006) : lettres A–Z, 1 à 10 caractères (validés à la saisie).
            $table->string('prefix_sale', 10);
            $table->string('prefix_proforma', 10);
            $table->string('prefix_delivery', 10);

            $table->timestamps();
            $table->softDeletes();

            $table->index('organisation_id');
            $table->unique(['organisation_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
