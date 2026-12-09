<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le suivi des personnes sensibilisées à la protection des données (cahier §3.12 « Formation »).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensibilisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();

            // La personne : souvent un salarié qui n'a pas de compte Sitael, d'où un nom libre
            $table->string('personne', 150);
            $table->string('service', 150)->nullable();

            // La sensibilisation
            $table->string('theme');                                   // voir config/formation.php
            $table->string('mode');                                    // presentiel, en_ligne, academie
            $table->date('le');
            $table->decimal('duree_heures', 4, 1)->nullable();
            $table->string('preuve', 150)->nullable();                 // référence de l'attestation ou de la feuille de présence

            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'le']);
        });

        // Le nombre de personnes à sensibiliser dans l'organisation, pour calculer le pourcentage
        Schema::table('teams', function (Blueprint $table) {
            $table->unsignedInteger('effectif_a_sensibiliser')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('effectif_a_sensibiliser');
        });

        Schema::dropIfExists('sensibilisations');
    }
};