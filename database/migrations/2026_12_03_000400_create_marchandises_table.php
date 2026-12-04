<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marchandises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marchand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('unite_id')->constrained('unites')->restrictOnDelete();
            $table->string('designation');
            $table->text('description')->nullable();
            $table->unsignedInteger('prix');
            $table->timestamp('prix_maj_le')->nullable();
            $table->decimal('quantite', 10, 2)->nullable();
            $table->boolean('disponible')->default(true);
            $table->boolean('visible')->default(true);
            $table->boolean('premiere_necessite')->default(false);
            $table->string('photo')->nullable();
            $table->text('recherche')->nullable();
            $table->timestamps();

            $table->index(['marchand_id', 'disponible', 'visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marchandises');
    }
};
