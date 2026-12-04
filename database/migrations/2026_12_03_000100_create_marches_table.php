<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Le marché est une entité à part entière : la V1 en ouvre un seul,
        // le modèle en accepte plusieurs (point 12 du cahier des charges).
        Schema::create('marches', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('ville')->nullable();
            $table->text('presentation')->nullable();
            $table->string('photo')->nullable();
            $table->string('jours_ouverture')->nullable();
            $table->string('horaires')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedTinyInteger('zoom')->default(17);
            $table->string('telephone_contact', 20)->nullable();
            $table->string('email_contact')->nullable();
            $table->unsignedSmallInteger('delai_expiration_heures')->default(48);
            $table->unsignedTinyInteger('max_commandes_ouvertes')->default(3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marches');
    }
};
