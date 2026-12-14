<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Les valeurs changées par l'admin. Un réglage absent = valeur par défaut (dans le code).
        Schema::create('reglages', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 100)->unique();
            $table->text('valeur')->nullable();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        }); 

        // L'historique : qui a changé quoi, quand, avant → après. Jamais modifié.
        Schema::create('reglages_historique', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 100)->index();
            $table->text('avant')->nullable();
            $table->text('apres')->nullable();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglages_historique');
        Schema::dropIfExists('reglages');
    }
};