<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Présence d'un inscrit, une fois par journée de formation (décision du 30/11).
     * methode : « code » (saisi par l'apprenant) ou « manuel » (pointé par le formateur).
     */
    public function up(): void
    {
        Schema::create('presences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->date('jour');
            $table->string('statut', 20);   // present | absent
            $table->string('methode', 20);  // code | manuel
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Une seule présence par inscrit et par jour
            $table->unique(['inscription_id', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presences');
    }
};