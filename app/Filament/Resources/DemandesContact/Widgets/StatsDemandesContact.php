<?php

namespace App\Filament\Resources\DemandesContact\Widgets;

use App\Enums\StatutDemande;
use App\Filament\Resources\DemandesContact\Tables\DemandesContactTable;
use App\Models\DemandeContact;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** En haut de la page : ce qui attend une réponse, et le mois en cours. */
class StatsDemandesContact extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $nouvelles = DemandeContact::query()->where('statut', StatutDemande::Nouvelle->value);
        $enCours = DemandeContact::query()->where('statut', StatutDemande::EnCours->value)->count();
        $plusAncienne = (clone $nouvelles)->oldest()->first();

        $mois = DemandeContact::query()->where('created_at', '>=', now()->startOfMonth());
        $recues = (clone $mois)->count();
        $demos = (clone $mois)->where('objet', 'demo')->count();
        $prospection = (clone $mois)->where('consentement_prospection', true)->count();

        $enRetard = $plusAncienne && DemandesContactTable::enRetard($plusAncienne);

        return [
            Stat::make('Nouvelles, à traiter', (clone $nouvelles)->count())
                ->description($enCours > 0 ? '+ '.$enCours.' en cours' : 'Aucune en cours')
                ->color('gray'),

            Stat::make('La plus ancienne sans réponse', $plusAncienne ? self::anciennete($plusAncienne) : 'Aucune')
                ->description($enRetard ? 'Réponse promise sous 48 h : à traiter' : 'Réponse promise sous 48 h')
                ->color($enRetard ? 'warning' : 'gray'),

            Stat::make('Reçues en '.now()->translatedFormat('F'), $recues)
                ->description('Dont '.$demos.' '.($demos > 1 ? 'demandes' : 'demande').' de démo')
                ->color('gray'),

            Stat::make('Acceptent la prospection', $prospection.' sur '.$recues)
                ->description('Seules elles peuvent recevoir nos offres')
                ->color('gray'),
        ];
    }

    /** « Moins d'un jour », « 1 jour », « 4 jours ». */
    private static function anciennete(DemandeContact $demande): string
    {
        $jours = (int) floor($demande->created_at->diffInDays(now()));

        return match (true) {
            $jours < 1 => 'Moins d\'un jour',
            $jours === 1 => '1 jour',
            default => $jours.' jours',
        };
    }
}