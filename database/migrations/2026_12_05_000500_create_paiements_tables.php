<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paiement en ligne (lot 3) : activé par la direction, avec une part retenue facultative.
        Schema::table('marches', function (Blueprint $table) {
            $table->boolean('paiement_en_ligne')->default(false);
            $table->decimal('commission_paiement', 5, 2)->default(0);
        });

        // Numéro Mixx by Yas ou Flooz où la direction reverse au marchand ses ventes payées en ligne.
        Schema::table('marchands', function (Blueprint $table) {
            $table->string('reseau_paiement', 10)->nullable();
            $table->string('numero_paiement', 8)->nullable();
        });

        // Un paiement par demande du client : une commande, ou toutes les commandes ouvertes d'un panier.
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
            $table->foreignId('panier_id')->nullable()->constrained('paniers')->nullOnDelete();
            $table->unsignedInteger('montant');
            $table->string('reseau', 10);
            $table->string('telephone', 8);
            $table->string('statut', 12)->default('en_attente')->index();
            // Agrégateur utilisé : « simulation » tant qu'aucun contrat n'est signé.
            $table->string('pilote', 20);
            $table->string('reference_operateur', 80)->nullable();
            $table->string('message')->nullable();
            $table->timestamp('verifie_le')->nullable();
            $table->timestamp('confirme_le')->nullable();
            $table->timestamps();
        });

        // Part de chaque commande dans un paiement, figée au moment où le client paie.
        Schema::create('paiement_commande', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paiement_id')->constrained('paiements')->cascadeOnDelete();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->unsignedInteger('montant');
        });

        Schema::table('commandes', function (Blueprint $table) {
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->unsignedInteger('montant_paye')->nullable();
            $table->timestamp('payee_le')->nullable();
        });

        // Argent rendu au client : commande annulée ou expirée, article indisponible.
        Schema::create('remboursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paiement_id')->constrained('paiements')->cascadeOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
            $table->unsignedInteger('montant');
            $table->string('reseau', 10);
            $table->string('telephone', 8);
            $table->string('motif', 20);
            $table->string('statut', 12)->default('a_faire')->index();
            $table->string('reference', 80)->nullable();
            $table->foreignId('effectue_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effectue_le')->nullable();
            $table->timestamps();
        });

        // Argent reversé par la direction au marchand.
        Schema::create('reversements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marchand_id')->constrained('marchands')->cascadeOnDelete();
            $table->unsignedInteger('montant');
            $table->string('reseau', 10);
            $table->string('telephone', 8)->nullable();
            $table->string('reference', 80)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('effectue_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effectue_le');
            $table->timestamps();
        });

        // Compte de chaque marchand : ventes payées en ligne (en plus), reversements (en moins).
        Schema::create('mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marchand_id')->constrained('marchands')->cascadeOnDelete();
            $table->string('type', 20);
            $table->integer('montant');
            $table->foreignId('commande_id')->nullable()->constrained('commandes')->nullOnDelete();
            $table->foreignId('reversement_id')->nullable()->constrained('reversements')->nullOnDelete();
            $table->string('libelle');
            $table->timestamps();
            $table->index(['marchand_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements');
        Schema::dropIfExists('reversements');
        Schema::dropIfExists('remboursements');
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paiement_id');
            $table->dropColumn(['montant_paye', 'payee_le']);
        });
        Schema::dropIfExists('paiement_commande');
        Schema::dropIfExists('paiements');
        Schema::table('marchands', function (Blueprint $table) {
            $table->dropColumn(['reseau_paiement', 'numero_paiement']);
        });
        Schema::table('marches', function (Blueprint $table) {
            $table->dropColumn(['paiement_en_ligne', 'commission_paiement']);
        });
    }
};
