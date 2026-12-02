<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organisations de Sitael (cahier des charges, section 2.3) :
 * - rôle de conformité de chaque membre (responsable, DPO, référent, lecteur) ;
 * - fonction du membre, pour signaler les cumuls à risque d'un DPO ;
 * - date de fin de l'essai gratuit de l'organisation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->string('role_conformite')->nullable()->after('role');
            $table->string('fonction')->nullable()->after('role_conformite');
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->string('role_conformite')->nullable()->after('role');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->timestamp('essai_jusqu_au')->nullable()->after('is_personal');
        });

        // Organisations déjà créées : le titulaire devient responsable du traitement, les autres lecteurs.
        $organisations = DB::table('teams')->where('is_personal', false)->pluck('id');

        DB::table('team_members')
            ->whereIn('team_id', $organisations)
            ->where('role', 'owner')
            ->update(['role_conformite' => 'responsable']);

        DB::table('team_members')
            ->whereIn('team_id', $organisations)
            ->whereNull('role_conformite')
            ->update(['role_conformite' => 'lecteur']);
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('essai_jusqu_au');
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropColumn('role_conformite');
        });

        Schema::table('team_members', function (Blueprint $table) {
            $table->dropColumn(['role_conformite', 'fonction']);
        });
    }
};
