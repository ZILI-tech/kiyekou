<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Produits de première nécessité dont la direction suit le prix (DIR-12).
        Schema::create('produits_suivis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('nom');
            // Mot cherché dans les marchandises, synonymes compris (« riz », « huile »).
            $table->string('mot_cle');
            // Prix comparés au kilo (kg), au litre (l), ou dans une unité de vente précise.
            $table->string('base', 2)->nullable();
            $table->foreignId('unite_id')->nullable()->constrained('unites')->nullOnDelete();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Un relevé par produit et par jour : moyenne, minimum et maximum des prix à jour.
        Schema::create('releves_prix', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_suivi_id')->constrained('produits_suivis')->cascadeOnDelete();
            $table->date('jour');
            $table->unsignedInteger('prix_moyen');
            $table->unsignedInteger('prix_min');
            $table->unsignedInteger('prix_max');
            $table->unsignedSmallInteger('offres');
            $table->unique(['produit_suivi_id', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releves_prix');
        Schema::dropIfExists('produits_suivis');
    }
};
