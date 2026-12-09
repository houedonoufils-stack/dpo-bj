<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les analyses d'impact (AIPD) : cahier §3.8, entité « AIPD » du §3.13
 * (traitement, risques, mesures, avis du DPO, consultation préalable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aipds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('traitement_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_fiche')->default(1);   // la version de la fiche analysée

            // Pourquoi une AIPD (art. 428) et la conception (art. 424)
            $table->json('declencheurs')->nullable();               // les déclencheurs cochés
            $table->json('conception')->nullable();                 // la check-list de protection dès la conception

            // Le contenu exigé (§3.8)
            $table->text('description')->nullable();                // description du traitement
            $table->text('necessite')->nullable();                  // nécessité et proportionnalité
            $table->text('consultation_personnes')->nullable();     // consultation des personnes (si faite)

            // L'avis du DPO (§3.8)
            $table->text('avis_dpo')->nullable();
            $table->dateTime('avis_dpo_le')->nullable();
            $table->foreignId('avis_dpo_par')->nullable()->constrained('users')->nullOnDelete();

            // La consultation préalable de l'APDP (art. 429)
            $table->date('consultation_deposee_le')->nullable();
            $table->boolean('consultation_prorogee')->default(false);
            $table->date('consultation_reponse_le')->nullable();
            $table->text('consultation_reponse')->nullable();

            // Le suivi
            $table->string('statut')->default('en_cours');          // en_cours, terminee, a_reexaminer
            $table->date('reexamen_le')->nullable();                // prochain réexamen prévu
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });

        // Les risques : grille gravité × vraisemblance, avant et après les mesures (§3.8)
        Schema::create('aipd_risques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aipd_id')->constrained()->cascadeOnDelete();
            $table->string('libelle', 300);                         // le risque, par exemple « accès illégitime aux dossiers »
            $table->unsignedTinyInteger('gravite');                 // 1 à 4
            $table->unsignedTinyInteger('vraisemblance');           // 1 à 4
            $table->text('mesures')->nullable();                    // les mesures qui le réduisent
            $table->unsignedTinyInteger('gravite_residuelle')->nullable();
            $table->unsignedTinyInteger('vraisemblance_residuelle')->nullable();
            $table->timestamps();
        });

        // Le plan d'action lié à la fiche de traitement (§3.8)
        Schema::create('aipd_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aipd_id')->constrained()->cascadeOnDelete();
            $table->string('libelle', 300);
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('echeance')->nullable();
            $table->date('faite_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aipd_actions');
        Schema::dropIfExists('aipd_risques');
        Schema::dropIfExists('aipds');
    }
};