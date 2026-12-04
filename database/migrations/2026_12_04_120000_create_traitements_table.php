<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registre des traitements (cahier des charges, section 3.1 ; art. 409 et 435).
 * Une ligne = une fiche de traitement d'une organisation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();

            // Identification
            $table->string('nom');
            $table->string('type_slug')->nullable();   // traitement type de l'onboarding (ex. dossier-patient)
            $table->string('service')->nullable();     // RH, Soins, Accueil…

            // 1. Finalité et base légale (art. 389)
            $table->text('finalite')->nullable();
            $table->string('base_legale')->nullable();

            // 2. Données et personnes
            $table->string('personnes_concernees')->nullable();
            $table->string('volume')->nullable();
            $table->text('categories_donnees')->nullable();
            $table->boolean('donnees_sensibles')->default(false);

            // 3. Destinataires, conservation, sécurité, transferts, droits
            $table->text('destinataires')->nullable();
            $table->text('sous_traitants')->nullable();
            $table->string('duree_conservation')->nullable();
            $table->text('mesures_securite')->nullable();
            $table->boolean('transfert_hors_benin')->default(false);
            $table->string('transfert_details')->nullable();
            $table->string('service_droits')->nullable();

            // Formalité probable et circuit de validation
            $table->string('formalite')->nullable();   // autorisation ou declaration
            $table->string('etape')->default('brouillon');
            $table->foreignId('confie_a')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
            $table->unsignedInteger('version')->default(1);

            $table->timestamps();

            $table->index(['team_id', 'etape']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitements');
    }
};