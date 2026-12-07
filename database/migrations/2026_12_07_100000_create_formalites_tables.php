<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Le dossier de formalité (cahier §3.2).
        Schema::create('formalites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('objet');
            $table->string('regime');
            $table->string('categorie');
            $table->string('statut')->default('en_preparation');

            // Le dépôt (art. 413).
            $table->string('mode_depot')->nullable();
            $table->date('depose_le')->nullable();

            // L'accusé de réception : point de départ des délais de l'art. 412.
            $table->date('accuse_le')->nullable();
            $table->string('reference_apdp')->nullable();

            // La prorogation unique de 30 jours.
            $table->date('proroge_le')->nullable();

            // La décision de l'APDP.
            $table->string('decision')->nullable();
            $table->date('decision_le')->nullable();
            $table->string('numero_decision')->nullable();

            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });

        // 2. Les fiches du registre couvertes par le dossier (décision unique, art. 407).
        Schema::create('formalite_traitement', function (Blueprint $table) {
            $table->foreignId('formalite_id')->constrained('formalites')->cascadeOnDelete();
            $table->foreignId('traitement_id')->constrained('traitements')->cascadeOnDelete();
            $table->unsignedInteger('version');

            $table->primary(['formalite_id', 'traitement_id']);
        });

        // 3. Le journal du dossier : chaque étape datée (le « suivi façon colis »).
        Schema::create('formalite_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formalite_id')->constrained('formalites')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('etape');
            $table->date('date_etape');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['formalite_id', 'date_etape']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formalite_evenements');
        Schema::dropIfExists('formalite_traitement');
        Schema::dropIfExists('formalites');
    }
};