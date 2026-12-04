<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marche_id')->constrained('marches')->cascadeOnDelete();
            $table->string('nom');
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('secteurs', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        // Deux familles : mode de vente (détail, gros…) et statut (formel, informel…).
        Schema::create('types_commerce', function (Blueprint $table) {
            $table->id();
            $table->string('famille', 10)->index();
            $table->string('nom');
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->string('pictogramme', 16)->nullable();
            $table->string('description')->nullable();
            $table->boolean('premiere_necessite')->default(false);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('unites', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('abreviation', 20);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unites');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('types_commerce');
        Schema::dropIfExists('secteurs');
        Schema::dropIfExists('zones');
    }
};
