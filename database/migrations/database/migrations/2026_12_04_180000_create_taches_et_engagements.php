<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sur la fiche : le type et le motif de la modification en cours.
        Schema::table('traitements', function (Blueprint $table) {
            $table->string('type_modification')->nullable()->after('version');
            $table->text('motif_modification')->nullable()->after('type_modification');
        });

        // 2. Les brouillons d'engagement de conformité (cahier §3.1).
        Schema::create('engagements_conformite', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('traitement_id')->constrained('traitements')->cascadeOnDelete();
            $table->string('type');
            $table->text('motif')->nullable();
            $table->unsignedInteger('version_avant');
            $table->unsignedInteger('version_apres');
            $table->json('changements');
            $table->string('statut')->default('brouillon');
            $table->date('depose_le')->nullable();
            $table->timestamps();

            $table->unique(['traitement_id', 'version_apres']);
        });

        // 3. Les tâches (début du cahier §3.12 : affectation, échéance).
        Schema::create('taches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('traitement_id')->nullable()->constrained('traitements')->cascadeOnDelete();
            $table->foreignId('engagement_id')->nullable()->constrained('engagements_conformite')->cascadeOnDelete();
            $table->string('type');
            $table->string('titre');
            $table->text('description')->nullable();
            $table->foreignId('assigne_a')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->date('echeance')->nullable();
            $table->string('statut')->default('a_faire');
            $table->timestamp('terminee_le')->nullable();
            $table->foreignId('terminee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
            $table->index(['assigne_a', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches');
        Schema::dropIfExists('engagements_conformite');

        Schema::table('traitements', function (Blueprint $table) {
            $table->dropColumn(['type_modification', 'motif_modification']);
        });
    }
};