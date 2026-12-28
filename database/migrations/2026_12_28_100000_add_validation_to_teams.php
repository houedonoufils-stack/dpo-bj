<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vérification des organisations par l'équipe dpo.bj (décision du boss, 22/12) :
 * une nouvelle organisation est « en attente » jusqu'à l'accord (ou le refus motivé) d'un administrateur.
 *
 * Les organisations qui existent déjà sont marquées « acceptées » : elles continuent de fonctionner.
 * La colonne « essai_jusqu_au » est gardée (anciennes données), mais n'est plus remplie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('validation', 20)->default('en_attente')->after('is_personal');
            $table->timestamp('validee_le')->nullable()->after('validation');
            $table->foreignId('validee_par')->nullable()->after('validee_le')->constrained('users')->nullOnDelete();
            $table->string('motif_refus', 500)->nullable()->after('validee_par');
            $table->index('validation');
        });

        // Les organisations déjà créées restent ouvertes
        DB::table('teams')->update(['validation' => 'acceptee', 'validee_le' => now()]);
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex(['validation']);
            $table->dropConstrainedForeignId('validee_par');
            $table->dropColumn(['validation', 'validee_le', 'motif_refus']);
        });
    }
};
