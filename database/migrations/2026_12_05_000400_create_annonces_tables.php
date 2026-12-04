<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Annonces de la direction aux marchands : fermeture, réunion, information (DIR-13).
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('type', 20)->default('information');
            $table->string('titre', 120);
            $table->text('texte');
            $table->date('debut_le');
            $table->date('fin_le')->nullable();
            // Marchands visés : tous, ou ceux d'une zone.
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            // Annonce aussi montrée aux clients sur l'accueil (fermeture du marché, par exemple).
            $table->boolean('publique')->default(false);
            $table->boolean('par_sms')->default(false);
            // Notification et SMS envoyés le jour où l'annonce commence.
            $table->timestamp('diffusee_le')->nullable();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('annonce_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained('annonces')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('lu_le');
            $table->unique(['annonce_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonce_lectures');
        Schema::dropIfExists('annonces');
    }
};
