<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 4);
            $table->string('currency_code', 3)->default('XOF');
            $table->string('method', 30);                           // cash | mobile_money | bank_transfer | other
            $table->string('reference', 100)->nullable();           // n° de reçu ou de transaction
            $table->string('status', 20)->default('paid');          // pending | paid | failed | refunded
            $table->string('provider', 30)->default('manual');      // manual en v1 ; prestataire en ligne en v2
            $table->string('provider_reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organisation_id', 'paid_at']);
            $table->index('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
