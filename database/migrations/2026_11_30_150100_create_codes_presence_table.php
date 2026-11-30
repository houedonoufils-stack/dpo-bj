<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Code de présence du jour, écrit par le formateur dans la discussion de la visio.
     * Valable quelques minutes (config/academie.php, presence.saisie_code_minutes).
     */
    public function up(): void
    {
        Schema::create('codes_presence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_session_id')->constrained()->cascadeOnDelete();
            $table->date('jour');
            $table->string('code', 6);
            $table->dateTime('expire_le');
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Un code par session et par jour ; le régénérer remplace l'ancien
            $table->unique(['formation_session_id', 'jour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codes_presence');
    }
};