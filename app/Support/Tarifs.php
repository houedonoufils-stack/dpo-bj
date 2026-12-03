<?php

namespace App\Support;

/**
 * Calcul des prix des offres de Sitael, à partir de config/tarifs.php.
 * Vente à l'année : 12 mois facturés 10 (2 mois offerts). Montants en FCFA, sans décimales.
 */
class Tarifs
{
    /**
     * Toutes les offres, dans l'ordre de config/tarifs.php.
     *
     * @return list<array<string, mixed>>
     */
    public static function offres(): array
    {
        return array_values(config('tarifs.offres', []));
    }

    /**
     * Une offre d'après son slug (« essentiel »), ou null si elle n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public static function offre(string $slug): ?array
    {
        return collect(self::offres())->firstWhere('slug', $slug);
    }

    /**
     * Prix d'une année d'abonnement : HT, TVA et TTC.
     *
     * @return array{ht: int, tva: int, ttc: int}
     */
    public static function prixAnnuel(array $offre): array
    {
        $moisPayes = 12 - (int) config('tarifs.remise_annuelle_mois', 0);
        $ht = (int) $offre['prix_mensuel'] * $moisPayes;
        $tva = (int) round($ht * (float) config('tarifs.tva', 0));

        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ht + $tva];
    }

    /** Montant affiché à la béninoise : « 118 000 FCFA ». */
    public static function format(int $montant): string
    {
        return number_format($montant, 0, ',', ' ').' FCFA';
    }
}