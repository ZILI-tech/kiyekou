<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('marchand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_nom');
            $table->string('client_telephone', 20)->index();
            $table->string('client_whatsapp', 20)->nullable();
            $table->string('client_quartier')->nullable();
            $table->string('heure_passage', 60)->nullable();
            $table->text('note')->nullable();
            $table->string('statut', 20)->default('nouvelle')->index();
            $table->unsignedInteger('total_estime')->default(0);
            $table->unsignedInteger('total_final')->nullable();
            $table->timestamp('limite_retrait')->nullable()->index();
            $table->timestamp('acceptee_le')->nullable();
            $table->timestamp('prete_le')->nullable();
            $table->timestamp('livree_le')->nullable();
            $table->timestamp('annulee_le')->nullable();
            $table->timestamp('expiree_le')->nullable();
            $table->string('annulee_par', 10)->nullable();
            $table->string('motif_annulation')->nullable();
            $table->timestamps();
        });

        Schema::create('commande_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marchandise_id')->nullable()->constrained('marchandises')->nullOnDelete();
            $table->string('designation');
            $table->decimal('quantite', 10, 2);
            $table->string('unite', 40)->nullable();
            // Vide pour une ligne libre tant que le marchand n'a pas fixé le prix (RG-11).
            $table->unsignedInteger('prix_unitaire')->nullable();
            $table->unsignedInteger('montant')->nullable();
            $table->boolean('indisponible')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_lignes');
        Schema::dropIfExists('commandes');
    }
};
