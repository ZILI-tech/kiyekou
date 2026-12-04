<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prix ramenés au kilo ou au litre (REC-09) : une unité peut valoir une quantité fixe
        // (kilogramme = 1 kg, sac de 50 kg = 50 kg)…
        Schema::table('unites', function (Blueprint $table) {
            $table->string('base', 2)->nullable();
            $table->decimal('quantite_base', 10, 3)->nullable();
        });
        DB::table('unites')->whereIn('nom', ['kilogramme', 'kg'])->update(['base' => 'kg', 'quantite_base' => 1]);
        DB::table('unites')->whereIn('nom', ['litre', 'l'])->update(['base' => 'l', 'quantite_base' => 1]);

        // … et une marchandise peut préciser le poids ou le volume de son unité (un bol de riz ≈ 2,5 kg).
        Schema::table('marchandises', function (Blueprint $table) {
            $table->decimal('contenance', 10, 3)->nullable();
            $table->string('contenance_unite', 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('marchandises', function (Blueprint $table) {
            $table->dropColumn(['contenance', 'contenance_unite']);
        });
        Schema::table('unites', function (Blueprint $table) {
            $table->dropColumn(['base', 'quantite_base']);
        });
    }
};
