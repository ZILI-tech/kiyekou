<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dictionnaire de synonymes et de noms locaux tenu par la direction (REC-07, RG-18).
        Schema::create('synonymes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('terme');
            $table->string('equivalent');
            $table->string('terme_normalise');
            $table->string('equivalent_normalise');
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        // Recherches fréquentes (REC-08) : un compteur par terme normalisé.
        Schema::create('recherches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('terme');
            $table->string('libelle');
            $table->unsignedInteger('nombre')->default(0);
            $table->unsignedInteger('resultats')->default(0);
            $table->timestamp('derniere_le')->nullable();
            $table->timestamps();

            $table->unique(['marche_id', 'terme']);
        });

        // Visibilité du marchand (MAR-06) : vues de la vitrine et apparitions dans la recherche, par jour.
        Schema::create('visites_marchands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marchand_id')->constrained('marchands')->cascadeOnDelete();
            $table->date('jour');
            $table->unsignedInteger('vues')->default(0);
            $table->unsignedInteger('apparitions')->default(0);

            $table->unique(['marchand_id', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visites_marchands');
        Schema::dropIfExists('recherches');
        Schema::dropIfExists('synonymes');
    }
};
