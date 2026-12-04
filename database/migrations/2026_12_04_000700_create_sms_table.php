<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chaque SMS préparé ou envoyé, pour suivre les envois et leur coût.
        Schema::create('sms', function (Blueprint $table) {
            $table->id();
            $table->string('telephone', 20)->index();
            $table->text('message');
            $table->string('evenement', 40)->index();
            // simule (pilote « journal »), envoye, echec
            $table->string('statut', 20)->index();
            $table->unsignedTinyInteger('segments')->default(1);
            $table->string('pilote', 20);
            $table->text('reponse')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms');
    }
};
