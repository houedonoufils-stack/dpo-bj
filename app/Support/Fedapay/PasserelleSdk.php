<?php

namespace App\Support\Fedapay;

use FedaPay\FedaPay;
use FedaPay\Transaction;
use FedaPay\Webhook;
use RuntimeException;
use Throwable;

/**
 * La passerelle réelle, avec la bibliothèque officielle fedapay/fedapay-php.
 * Les clés viennent du .env (config/services.php), jamais du code.
 */
class PasserelleSdk implements Passerelle
{
    public function creerTransaction(int $montant, string $description, string $adresseRetour): array
    {
        $this->configurer();

        // Aucune donnée personnelle envoyée : ni nom, ni e-mail, ni téléphone.
        // Le client saisit lui-même son numéro sur la page FedaPay.
        $transaction = Transaction::create([
            'description' => $description,
            'amount' => $montant,
            'currency' => ['iso' => 'XOF'],
            'callback_url' => $adresseRetour,
        ]);

        $jeton = $transaction->generateToken();

        return ['id' => (int) $transaction->id, 'url' => (string) $jeton->url];
    }

    public function transaction(int $id): array
    {
        $this->configurer();

        $transaction = Transaction::retrieve($id);

        return [
            'id' => (int) $transaction->id,
            'statut' => (string) $transaction->status,
            'montant' => (int) $transaction->amount,
            'moyen' => isset($transaction->mode) ? (string) $transaction->mode : null,
        ];
    }

        public function transactionDuWebhook(string $contenu, string $signature): ?int
    {
        $secret = config('services.fedapay.secret_webhook');

        if (blank($secret) || $signature === '') {
            return null;
        }

        // 1. La signature : si elle est fausse, la bibliothèque lève une exception
        try {
            Webhook::constructEvent($contenu, $signature, $secret);
        } catch (Throwable) {
            return null;
        }

        // 2. La signature est bonne : on lit nous-mêmes le message (JSON)
        $evenement = json_decode($contenu, true);

        if (! is_array($evenement) || ! str_starts_with((string) ($evenement['name'] ?? ''), 'transaction.')) {
            return null;
        }

        $id = $evenement['entity']['id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }
 
    private function configurer(): void
    {
        $cle = config('services.fedapay.cle_secrete');

        if (blank($cle)) {
            throw new RuntimeException('FEDAPAY_CLE_SECRETE est vide dans le .env.');
        }

        FedaPay::setApiKey($cle);
        FedaPay::setEnvironment(config('services.fedapay.environnement') === 'live' ? 'live' : 'sandbox');
    }
}