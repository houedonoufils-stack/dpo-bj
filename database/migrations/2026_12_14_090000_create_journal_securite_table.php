<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le journal de sécurité de toute la plateforme (site, Sitael, back-office).
 * Des numéros et des codes seulement : jamais d'adresse e-mail, de mot de passe,
 * d'adresse IP en clair, ni de contenu d'une organisation.
 * Les lignes ne sont jamais modifiées ; elles sont effacées automatiquement après 12 mois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_securite', function (Blueprint $table) {
            $table->id();
            $table->string('evenement', 50)->index();
            $table->string('niveau', 20)->index();      // info, attention, alerte
            $table->string('espace', 20);               // site, sitael, back-office, systeme
            // Pas de clé étrangère : la ligne doit rester même si le compte est supprimé
            $table->unsignedBigInteger('compte_id')->nullable()->index();   // le compte concerné
            $table->unsignedBigInteger('auteur_id')->nullable()->index();   // qui a agi (s'il est connecté)
            $table->string('source', 16)->nullable()->index(); // empreinte de l'IP : on reconnaît une même source sans garder l'IP
            $table->json('details')->nullable();         // codes et numéros seulement
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_securite');
    }
};
