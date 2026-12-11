<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demande_contacts', function (Blueprint $table) {
            // Le suivi dans le back-office. Le contenu écrit par la personne ne change jamais.
            $table->string('statut', 20)->default('nouvelle')->index();
            $table->timestamp('traitee_le')->nullable();
            $table->foreignId('traitee_par')->nullable()->constrained('users')->nullOnDelete();

            // Si la personne retire son accord : on garde la preuve de l'accord ET la date du retrait.
            $table->timestamp('prospection_retiree_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demande_contacts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('traitee_par');
            $table->dropIndex(['statut']);
            $table->dropColumn(['statut', 'traitee_le', 'prospection_retiree_le']);
        });
    }
};