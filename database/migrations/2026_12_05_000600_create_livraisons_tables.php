<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marches', function (Blueprint $table) {
            $table->boolean('livraison_active')->default(false);
        });

        // Quartiers desservis et frais de livraison, fixés par la direction.
        Schema::create('quartiers_livraison', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('nom');
            $table->unsignedInteger('frais');
            $table->string('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Une livraison porte une commande, ou toutes les commandes d'un panier.
        Schema::create('livraisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->foreignId('quartier_id')->nullable()->constrained('quartiers_livraison')->nullOnDelete();
            $table->string('adresse');
            $table->string('client_nom', 80);
            $table->string('client_telephone', 8);
            $table->unsignedInteger('frais');
            // Code que le client donne au livreur à la réception : preuve de la livraison.
            $table->string('code_remise', 4);
            $table->string('statut', 12)->default('a_prendre')->index();
            $table->foreignId('livreur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attribuee_le')->nullable();
            $table->timestamp('en_route_le')->nullable();
            $table->timestamp('livree_le')->nullable();
            $table->timestamp('annulee_le')->nullable();
            $table->string('motif_annulation')->nullable();
            $table->string('note_livreur')->nullable();
            $table->timestamps();
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('livraison_id')->nullable()->constrained('livraisons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('livraison_id');
        });
        Schema::dropIfExists('livraisons');
        Schema::dropIfExists('quartiers_livraison');
        Schema::table('marches', function (Blueprint $table) {
            $table->dropColumn('livraison_active');
        });
    }
};
