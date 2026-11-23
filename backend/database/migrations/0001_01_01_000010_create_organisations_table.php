<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_status', 50)->nullable();   // SARL, SUARL, SA…
            $table->string('ifu', 50)->nullable();            // Identifiant Fiscal Unique
            $table->string('rccm', 100)->nullable();          // Registre du Commerce
            $table->text('address')->nullable();
            $table->string('po_box', 50)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();

            $table->string('logo_header_path', 500)->nullable();  // logo d'en-tête (envoi de fichier, stockage privé)
            $table->string('logo_footer_path', 500)->nullable();  // logo de pied de page

            // Localisation
            $table->string('currency_code', 3)->default('XOF');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();

            $table->string('timezone', 100)->default('Africa/Lomé');
            $table->string('language', 10)->default('fr');

            // Exercice fiscal
            $table->date('fiscal_year_start')->default('2025-01-01');
            $table->string('fiscal_year_mode', 10)->default('simple'); // simple | managed

            // Numérotation des documents (ADR-006) : les préfixes de vente, proforma et bon de livraison
            // sont par entrepôt (warehouses.prefix_*) ; seul le bon de commande est par organisation.
            $table->string('numbering_strategy', 20)->default('yearly_reset'); // yearly_reset | continuous (non codé en v1)
            $table->string('doc_prefix_purchase', 10)->default('BC');
            $table->unsignedTinyInteger('doc_year_format')->default(4);     // année dans le numéro : 2 | 4
            $table->unsignedTinyInteger('doc_counter_width')->default(6);   // largeur du compteur : 4 à 8

            // Stock
            $table->string('low_stock_threshold_mode', 10)->default('global'); // global | per_item
            $table->decimal('low_stock_threshold', 15, 4)->nullable();

            // Ventes : plafond de remise par ligne, en % du brut (0 = remises désactivées)
            $table->decimal('max_line_discount_percent', 5, 2)->default(0);

            // Fonctionnalités
            $table->boolean('barcode_scanner_enabled')->default(true);
            $table->boolean('thermal_print_logo')->default(true);
            $table->boolean('import_export_enabled')->default(true);

            // Impression
            $table->json('document_header')->nullable(); // logo, adresse, identité
            $table->json('document_footer')->nullable(); // mentions légales, RIB, slogan

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisations');
    }
};
