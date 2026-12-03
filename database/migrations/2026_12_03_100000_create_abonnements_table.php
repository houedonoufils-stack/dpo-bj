<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnements des organisations à une offre de Sitael (cahier des charges, section 4.2).
 * Montants en FCFA, sans décimales. Une ligne par offre choisie : on garde l'historique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('offre');
            $table->unsignedInteger('prix_ht');
            $table->unsignedInteger('tva');
            $table->unsignedInteger('prix_ttc');
            $table->string('statut')->default('en_attente');
            $table->date('debut_le')->nullable();
            $table->date('fin_le')->nullable();
            $table->foreignId('choisi_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnements');
    }
};