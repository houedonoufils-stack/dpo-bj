<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Onboarding d'une organisation (cahier des charges, section 4.3) :
 * les 5 réponses, les traitements types cochés et la date de fin de l'onboarding.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('secteur')->nullable()->after('essai_jusqu_au');
            $table->string('taille')->nullable()->after('secteur');
            $table->string('statut')->nullable()->after('taille');
            $table->string('implantation')->nullable()->after('statut');
            $table->string('dpo_designe')->nullable()->after('implantation');
            $table->json('traitements_types')->nullable()->after('dpo_designe');
            $table->timestamp('onboarding_termine_le')->nullable()->after('traitements_types');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn([
                'secteur', 'taille', 'statut', 'implantation', 'dpo_designe',
                'traitements_types', 'onboarding_termine_le',
            ]);
        });
    }
};