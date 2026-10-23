<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();

            // Copie figée du plan au moment de l'attribution :
            // modifier un plan ne change jamais les abonnements existants.
            $table->string('plan_name', 100);
            $table->string('billing_period', 10);                  // monthly | yearly
            $table->decimal('price', 15, 4)->default(0);           // prix de la période, figé
            $table->string('currency_code', 3)->default('XOF');
            $table->json('limits')->nullable();
            $table->json('features')->nullable();

            $table->string('status', 20);            // active | expired | suspended | replaced
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->text('notes')->nullable();       // ex. numéro de reçu
            $table->timestamps();

            $table->index(['organisation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
