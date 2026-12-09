<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les rapports annuels à l'APDP (cahier §3.10, art. 387) : un par organisation et par année.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapports_annuels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('annee');                     // l'année couverte par le rapport

            // Ce que l'organisation saisit elle-même
            $table->json('securite')->nullable();                      // la check-list de sécurité (art. 387 et 426)
            $table->json('demandes')->nullable();                      // les demandes de droits, saisies tant que le module §3.5 n'existe pas
            $table->text('commentaire')->nullable();                   // le mot du responsable : bilan, actions prévues

            // La copie figée au moment de la finalisation : le rapport ne change plus ensuite
            $table->json('contenu_fige')->nullable();

            $table->string('statut')->default('brouillon');            // brouillon, finalise
            $table->dateTime('finalise_le')->nullable();
            $table->foreignId('finalise_par')->nullable()->constrained('users')->nullOnDelete();
            $table->date('transmis_le')->nullable();                   // date d'envoi à l'APDP
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['team_id', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapports_annuels');
    }
};