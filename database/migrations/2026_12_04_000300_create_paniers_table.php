<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un panier regroupe les commandes passées en une fois chez plusieurs marchands,
        // sous un seul QR code (RG-07, CMD-14).
        Schema::create('paniers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('marche_id')->nullable()->constrained('marches')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_nom');
            $table->string('client_telephone', 20)->index();
            $table->string('client_whatsapp', 20)->nullable();
            $table->string('client_quartier')->nullable();
            $table->string('heure_passage', 60)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('total_estime')->default(0);
            // « panier » ou « assistant », avec le budget et le plat de l'assistant.
            $table->string('origine', 20)->default('panier');
            $table->unsignedInteger('budget')->nullable();
            $table->foreignId('plat_id')->nullable()->constrained('plats')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('panier_id')->nullable()->constrained('paniers')->nullOnDelete();
            $table->timestamp('alerte_expiration_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('panier_id');
            $table->dropColumn('alerte_expiration_le');
        });
        Schema::dropIfExists('paniers');
    }
};
