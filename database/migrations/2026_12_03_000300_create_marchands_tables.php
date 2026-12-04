<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marchands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->nullOnDelete();
            $table->string('nom_commercial');
            $table->char('sexe', 1);
            $table->text('description')->nullable();
            $table->text('je_vends_aussi')->nullable();
            $table->string('installation', 20);
            $table->string('allee', 60)->nullable();
            $table->string('numero_emplacement', 60)->nullable();
            $table->string('repere')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('precision_gps')->nullable();
            $table->string('photo')->nullable();
            $table->string('photo_emplacement')->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('telephone2', 20)->nullable();
            $table->boolean('contact_public')->default(true);
            $table->json('jours_presence')->nullable();
            $table->string('horaires', 60)->nullable();
            $table->string('nif', 50)->nullable();
            $table->string('numero_attribue', 50)->nullable();
            $table->string('statut', 20)->default('en_attente')->index();
            $table->string('motif_statut')->nullable();
            $table->boolean('emplacement_a_valider')->default(false);
            $table->foreignId('inscrit_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
            $table->text('recherche')->nullable();
            $table->timestamps();
        });

        Schema::create('marchand_secteur', function (Blueprint $table) {
            $table->foreignId('marchand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('secteur_id')->constrained('secteurs')->cascadeOnDelete();
            $table->primary(['marchand_id', 'secteur_id']);
        });

        Schema::create('marchand_type_commerce', function (Blueprint $table) {
            $table->foreignId('marchand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('type_commerce_id')->constrained('types_commerce')->cascadeOnDelete();
            $table->primary(['marchand_id', 'type_commerce_id']);
        });

        Schema::create('categorie_marchand', function (Blueprint $table) {
            $table->foreignId('categorie_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('marchand_id')->constrained()->cascadeOnDelete();
            $table->primary(['categorie_id', 'marchand_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorie_marchand');
        Schema::dropIfExists('marchand_type_commerce');
        Schema::dropIfExists('marchand_secteur');
        Schema::dropIfExists('marchands');
    }
};
