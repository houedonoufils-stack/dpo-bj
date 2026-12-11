<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Pour le back-office : comptes inactifs depuis longtemps
            $table->timestamp('derniere_connexion_le')->nullable();

            // Désactivation par l'admin : quand, pourquoi, par qui. Rien n'est effacé.
            $table->timestamp('desactive_le')->nullable();
            $table->string('desactive_motif', 255)->nullable();
            $table->foreignId('desactive_par')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('desactive_par');
            $table->dropColumn(['derniere_connexion_le', 'desactive_le', 'desactive_motif']);
        });
    }
};