<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des actions de la direction et des agents (DIR-09, RG-20).
        Schema::create('journal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('objet_type', 50)->nullable();
            $table->unsignedBigInteger('objet_id')->nullable();
            $table->string('description');
            $table->json('avant')->nullable();
            $table->json('apres')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['objet_type', 'objet_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('journal');
    }
};
