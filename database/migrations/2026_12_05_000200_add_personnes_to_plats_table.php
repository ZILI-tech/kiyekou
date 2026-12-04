<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nombre de personnes pour lequel les quantités minimales de la fiche plat sont prévues (BUD-08).
        Schema::table('plats', function (Blueprint $table) {
            $table->unsignedTinyInteger('personnes')->default(4);
        });
    }

    public function down(): void
    {
        Schema::table('plats', function (Blueprint $table) {
            $table->dropColumn('personnes');
        });
    }
};
