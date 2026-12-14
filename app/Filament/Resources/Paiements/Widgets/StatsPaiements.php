<?php

namespace App\Filament\Resources\Paiements\Widgets;

use App\Enums\StatutPaiement;
use App\Models\Paiement;
use App\Support\Tarifs;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Support\Reglages;

/** En haut de la page Paiements : le mois en cours, et les paiements bloqués à vérifier. */
class StatsPaiements extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $mois = Paiement::query()->where('created_at', '>=', now()->startOfMonth());

        $payes = (clone $mois)->where('statut', StatutPaiement::Paye->value);
        $echecs = (clone $mois)->whereIn('statut', [StatutPaiement::Refuse->value, StatutPaiement::Annule->value])->count();
        $nbPayes = (clone $payes)->count();
        $termines = $nbPayes + $echecs;

        $bloques = Paiement::query()
            ->where('statut', StatutPaiement::EnAttente->value)
            ->where('created_at', '<', now()->subHours(Reglages::get('alertes.paiement_bloque_heures')))
            ->count();

        return [
            Stat::make('Encaissé ce mois (TTC)', Tarifs::format((int) (clone $payes)->sum('montant_ttc')))
                ->description('HT '.Tarifs::format((int) (clone $payes)->sum('montant_ht')).' · TVA '.Tarifs::format((int) (clone $payes)->sum('tva')))
                ->color('gray'),

            Stat::make('Paiements réussis ce mois', $nbPayes)
                ->description('Avec un reçu numéroté')
                ->color('gray'),

            Stat::make('Échoués ou annulés ce mois', $echecs)
                ->description($termines > 0 ? 'Taux de réussite : '.round($nbPayes * 100 / $termines).' %' : 'Pas encore de paiement terminé')
                ->color('gray'),

            Stat::make('En attente depuis plus de '.Reglages::get('alertes.paiement_bloque_heures').' h', $bloques)
                ->description($bloques > 0 ? 'Cliquez sur « Vérifier » dans le tableau' : 'Aucun paiement bloqué')
                ->color($bloques > 0 ? 'warning' : 'gray'),
        ];
    } 
}