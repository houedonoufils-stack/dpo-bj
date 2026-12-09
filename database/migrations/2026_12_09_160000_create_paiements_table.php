<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les paiements des abonnements par FedaPay (cahier des charges, section 4.2).
 * Une ligne par tentative de paiement : on garde aussi les échecs, pour le suivi et le support.
 * Montants en FCFA, sans décimales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('abonnement_id')->constrained()->cascadeOnDelete();

            // Le numéro du reçu (SIT-2026-0001), donné seulement quand le paiement est confirmé
            $table->string('numero', 20)->nullable()->unique();

            // Copie des montants au moment du paiement : le reçu ne change jamais, même si les tarifs changent
            $table->unsignedInteger('montant_ht');
            $table->unsignedInteger('tva');
            $table->unsignedInteger('montant_ttc');

            $table->string('statut')->default('en_attente');

            // La transaction chez FedaPay
            $table->unsignedBigInteger('fedapay_id')->nullable()->unique();
            $table->string('moyen', 50)->nullable();        // mtn_open, moov, carte… (renvoyé par FedaPay)

            // Rempli à la confirmation
            $table->dateTime('paye_le')->nullable();
            $table->date('periode_debut')->nullable();
            $table->date('periode_fin')->nullable();

            $table->foreignId('initie_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};