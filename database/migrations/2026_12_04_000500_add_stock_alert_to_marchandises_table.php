<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alerte de stock bas (MAR-07) : le marchand choisit le seuil.
        Schema::table('marchandises', function (Blueprint $table) {
            $table->decimal('seuil_alerte', 10, 2)->nullable();
            $table->timestamp('alerte_stock_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('marchandises', function (Blueprint $table) {
            $table->dropColumn(['seuil_alerte', 'alerte_stock_le']);
        });
    }
};
