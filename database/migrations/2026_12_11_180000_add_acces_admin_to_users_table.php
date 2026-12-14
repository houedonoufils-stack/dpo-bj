<?php

use App\Enums\AccesAdmin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Un seul administrateur principal : il a tous les accès, toujours
            $table->boolean('admin_principal')->default(false);
            // Les accès d'un co-administrateur (liste de valeurs de AccesAdmin)
            $table->json('acces_admin')->nullable();
        });

        // Historique des changements d'accès : qui, quand, avant → après. Jamais modifié.
        Schema::create('acces_historique', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->json('ajoutes')->nullable();
            $table->json('retires')->nullable();
            $table->string('detail', 190)->nullable();
            $table->foreignId('modifie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        // Les administrateurs déjà en place : le plus ancien devient l'administrateur principal,
        // les autres reçoivent les accès de départ.
        $premier = DB::table('users')->where('role_plateforme', 'admin')->orderBy('id')->value('id');

        if ($premier !== null) {
            DB::table('users')->where('id', $premier)->update(['admin_principal' => true]);

            DB::table('users')
                ->where('role_plateforme', 'admin')
                ->where('id', '!=', $premier)
                ->update(['acces_admin' => json_encode(array_map(fn (AccesAdmin $a) => $a->value, AccesAdmin::parDefaut()))]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acces_historique');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['admin_principal', 'acces_admin']);
        });
    }
}; 