<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le registre des violations de données (cahier §3.9, entité « Violation » du §3.13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();

            // Ce qui s'est passé
            $table->string('titre', 200);
            $table->text('description')->nullable();
            $table->dateTime('survenue_le')->nullable();      // quand l'incident a eu lieu (si on le sait)
            $table->dateTime('decouverte_le');                // départ du compte à rebours de 72 h

            // La qualification (§3.9)
            $table->string('nature')->nullable();             // confidentialite, integrite, disponibilite
            $table->string('niveau_risque')->nullable();      // aucun, risque, risque_eleve
            $table->text('categories_donnees')->nullable();   // données touchées
            $table->boolean('donnees_sensibles')->default(false);
            $table->text('categories_personnes')->nullable(); // personnes touchées
            $table->unsignedInteger('nb_personnes')->nullable();
            $table->text('consequences')->nullable();

            // Les mesures et le retour d'expérience (§3.9)
            $table->text('mesures_correctives')->nullable();
            $table->text('retour_experience')->nullable();

            // Les notifications (art. 427)
            $table->dateTime('notifiee_apdp_le')->nullable();
            $table->string('reference_apdp', 100)->nullable();
            $table->dateTime('notifiee_personnes_le')->nullable();
            $table->string('dispense_personnes')->nullable();  // donnees_chiffrees, risque_ecarte, communication_publique
            $table->text('justification_dispense')->nullable();

            $table->string('statut')->default('ouverte');      // ouverte, cloturee
            $table->dateTime('cloturee_le')->nullable();
            $table->foreignId('declaree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });

        // Les traitements touchés (§3.13 : « traitements touchés »)
        Schema::create('traitement_violation', function (Blueprint $table) {
            $table->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('traitement_id')->constrained()->cascadeOnDelete();
            $table->primary(['violation_id', 'traitement_id']);
        });

        // La chronologie horodatée (§3.9)
        Schema::create('violation_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('violation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');                // decouverte, qualification, mesure, notification_apdp, notification_personnes, dispense, cloture, note
            $table->dateTime('survenu_le');
            $table->text('texte')->nullable();
            $table->timestamps();

            $table->index(['violation_id', 'survenu_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violation_evenements');
        Schema::dropIfExists('traitement_violation');
        Schema::dropIfExists('violations');
    }
};