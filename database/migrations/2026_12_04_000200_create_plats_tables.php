<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fiches « plat » de l'assistant budget, tenues par la direction (BUD-02, DIR-10).
        Schema::create('plats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->string('pictogramme', 16)->nullable();
            $table->string('description')->nullable();
            // Mots qui mènent à ce plat (« riz », « akoumé »…), séparés par des virgules.
            $table->string('mots_cles')->nullable();
            $table->text('recherche')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('plat_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plat_id')->constrained('plats')->cascadeOnDelete();
            $table->string('libelle');
            // Mot-clé cherché dans les marchandises du marché (synonymes compris).
            $table->string('mot_cle');
            $table->boolean('essentiel')->default(true);
            // Part indicative du budget, en pourcentage.
            $table->unsignedTinyInteger('part')->default(10);
            // Quantité minimale, dans l'unité de la marchandise retenue.
            $table->decimal('quantite_min', 8, 2)->default(1);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plat_ingredients');
        Schema::dropIfExists('plats');
    }
};
