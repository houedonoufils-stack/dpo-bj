<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formalites', function (Blueprint $table) {
            $table->date('alerte_envoyee_le')->nullable()->after('numero_decision');
            $table->date('depassement_signale_le')->nullable()->after('alerte_envoyee_le');
        });
    }

    public function down(): void
    {
        Schema::table('formalites', function (Blueprint $table) {
            $table->dropColumn(['alerte_envoyee_le', 'depassement_signale_le']);
        });
    }
};