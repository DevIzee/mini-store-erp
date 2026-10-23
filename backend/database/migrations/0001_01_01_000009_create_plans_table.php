<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catalogue global de la plateforme : pas d'organisation_id (géré par le SuperAdmin).
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 15, 4)->nullable();    // null = non proposé en mensuel
            $table->decimal('price_yearly', 15, 4)->nullable();     // null = non proposé en annuel
            $table->string('currency_code', 3)->default('XOF');
            $table->json('limits')->nullable();                     // { "max_users": 5, "max_warehouses": 2 } — absent = illimité
            $table->json('features')->nullable();                   // { "print_formats": ["thermal","standard","double"] }
            $table->boolean('is_active')->default(true);            // inactif = plus attribuable
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
