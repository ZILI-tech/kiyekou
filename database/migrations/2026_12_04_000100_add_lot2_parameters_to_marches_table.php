<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marches', function (Blueprint $table) {
            // Un prix inchangé depuis ce nombre de jours s'affiche « à confirmer » (RG-19)
            // et sort de l'assistant budget (RG-17).
            $table->unsignedSmallInteger('delai_prix_jours')->default(14);
            // Alerte au marchand et au client avant l'expiration d'une commande.
            $table->unsignedSmallInteger('alerte_expiration_heures')->default(6);
            // Événements pour lesquels un SMS part ; vide = tous.
            $table->json('sms_evenements')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('marches', function (Blueprint $table) {
            $table->dropColumn(['delai_prix_jours', 'alerte_expiration_heures', 'sms_evenements']);
        });
    }
};
