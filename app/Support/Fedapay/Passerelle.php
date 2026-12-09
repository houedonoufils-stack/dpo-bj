<?php

namespace App\Support\Fedapay;

/**
 * Ce que Sitael demande à FedaPay. La vraie version est PasserelleSdk ;
 * les tests utilisent une fausse version, sans appel à FedaPay.
 */
interface Passerelle
{
    /**
     * Crée la transaction et renvoie son numéro et l'adresse de la page de paiement FedaPay.
     *
     * @return array{id: int, url: string}
     */
    public function creerTransaction(int $montant, string $description, string $adresseRetour): array;

    /**
     * Redemande à FedaPay l'état réel d'une transaction.
     *
     * @return array{id: int, statut: string, montant: int, moyen: string|null}
     */
    public function transaction(int $id): array;

    /**
     * Vérifie la signature d'un webhook. Renvoie le numéro de la transaction concernée,
     * ou null si la signature est fausse ou si l'événement ne concerne pas une transaction.
     */
        /**
     * Vérifie un webhook.
     * valide : la signature est-elle bonne ?
     * transaction : le numéro de la transaction concernée, ou null si l'événement ne concerne pas une transaction.
     *
     * @return array{valide: bool, transaction: int|null}
     */
    public function verifierWebhook(string $contenu, string $signature): array;
}