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

        public function verifierWebhook(string $contenu, string $signature): array
    {
        $refuse = ['valide' => false, 'transaction' => null];
        $secret = config('services.fedapay.secret_webhook');

        if (blank($secret) || $signature === '') {
            return $refuse;
        }

        // 1. La signature : si elle est fausse, la bibliothèque lève une exception
        try {
            Webhook::constructEvent($contenu, $signature, $secret);
        } catch (Throwable) {
            return $refuse;
        }

        // 2. La signature est bonne : on lit nous-mêmes le message (JSON)
        $evenement = json_decode($contenu, true);
        $id = is_array($evenement) && str_starts_with((string) ($evenement['name'] ?? ''), 'transaction.')
            ? ($evenement['entity']['id'] ?? null)
            : null;

        return ['valide' => true, 'transaction' => is_numeric($id) ? (int) $id : null];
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