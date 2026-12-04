<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Signalement d'un client par un marchand, traité par la direction (DIR-11).
        Schema::create('signalements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marchand_id')->constrained('marchands')->cascadeOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
            $table->string('telephone', 20)->index();
            $table->string('motif', 30);
            $table->text('details')->nullable();
            // ouvert, bloque (numéro bloqué), classe (sans suite)
            $table->string('statut', 20)->default('ouvert')->index();
            $table->string('decision')->nullable();
            $table->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('traite_le')->nullable();
            $table->timestamps();
        });

        Schema::create('numeros_bloques', function (Blueprint $table) {
            $table->id();
            $table->string('telephone', 20)->unique();
            $table->string('motif');
            $table->foreignId('bloque_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('signalement_id')->nullable()->constrained('signalements')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('numeros_bloques');
        Schema::dropIfExists('signalements');
    }
};
