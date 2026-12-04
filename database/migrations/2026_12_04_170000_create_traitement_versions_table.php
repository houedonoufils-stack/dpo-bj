<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitement_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('traitement_id')->constrained('traitements')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('contenu');
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le');
            $table->timestamps();

            $table->unique(['traitement_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitement_versions');
    }
};