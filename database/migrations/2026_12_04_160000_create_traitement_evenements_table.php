<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitement_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('traitement_id')->constrained('traitements')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('etape_avant')->nullable();
            $table->string('etape_apres');
            $table->text('commentaire')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['traitement_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitement_evenements');
    }
};