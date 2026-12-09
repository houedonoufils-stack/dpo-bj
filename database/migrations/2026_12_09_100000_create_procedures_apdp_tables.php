<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les procédures de l'APDP envers l'organisation (cahier §3.12, entité « Procédure APDP » du §3.13) :
 * contrôle, mise en demeure, injonction, procédure de sanction (observations), sanction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedures_apdp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();

            $table->string('type');                                  // controle, mise_en_demeure, injonction, procedure_sanction, sanction
            $table->string('objet', 200);                            // ce que demande l'APDP, en quelques mots
            $table->string('reference_apdp', 100)->nullable();       // la référence du courrier de l'APDP
            $table->date('recue_le');                                // date de réception (ou du contrôle) : départ du délai

            // Le délai fixé par l'APDP et l'échéance (calculée et gardée, pour les alertes)
            $table->unsignedSmallInteger('delai_jours')->nullable();
            $table->date('echeance')->nullable();

            // La réponse de l'organisation (mise en conformité, observations…)
            $table->date('repondue_le')->nullable();
            $table->text('reponse')->nullable();

            // L'issue : levée de la mise en demeure, décision de sanction…
            $table->text('issue')->nullable();

            $table->string('statut')->default('en_cours');           // en_cours, repondue, close
            $table->date('alerte_envoyee_le')->nullable();           // alerte avant l'échéance (une seule fois)
            $table->date('depassement_signale_le')->nullable();      // alerte échéance dépassée (une seule fois)
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });

        // La chronologie de chaque procédure
        Schema::create('procedure_apdp_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procedure_apdp_id')->constrained('procedures_apdp')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');                                  // recue, reponse, note, close
            $table->date('survenu_le');
            $table->text('texte')->nullable();
            $table->timestamps();
        });

        // La procédure interne d'accueil d'un contrôle de l'APDP (§3.12), propre à chaque organisation
        Schema::table('teams', function (Blueprint $table) {
            $table->text('procedure_accueil_controle')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('procedure_accueil_controle');
        });

        Schema::dropIfExists('procedure_apdp_evenements');
        Schema::dropIfExists('procedures_apdp');
    }
};