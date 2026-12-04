<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Langues locales (lot 3) : la direction ajoute une langue, saisit ou importe ses traductions,
 * puis l'active. Les textes de l'interface sont les clés : le français sert de texte source.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('langues', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('nom', 60);
            $table->boolean('actif')->default(false);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('traductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('langue_id')->constrained('langues')->cascadeOnDelete();
            // Empreinte du texte français : MariaDB ne sait pas rendre unique une colonne TEXT entière.
            $table->char('empreinte', 40);
            $table->text('cle');
            $table->text('texte');
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['langue_id', 'empreinte']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('langue', 12)->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('langue');
        });
        Schema::dropIfExists('traductions');
        Schema::dropIfExists('langues');
    }
};
