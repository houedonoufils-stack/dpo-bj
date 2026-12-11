<?php

namespace App\Filament\Widgets;

use App\Enums\AccesAdmin;
use App\Enums\StatutDemande;
use App\Filament\Resources\DemandesContact\DemandeContactResource;
use App\Models\DemandeContact;
use App\Models\Formation;
use App\Models\FormationSession;
use App\Models\Inscription;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsAcademie extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    // Affiché tout de suite, sans chargement différé
    protected static bool $isLazy = false;

    protected ?string $heading = 'Académie';

    // Chiffres de l'entreprise (dont les demandes de contact) : réservés à l'admin
    public static function canView(): bool
    {
        return User::connecteA(AccesAdmin::Academie);
    }

    protected function getStats(): array
    {
        // Une session compte tant qu'elle n'est pas terminée (en cours ou à venir)
        $sessionsAVenir = FormationSession::query()
            ->where('statut', 'planifiee')
            ->where('fin', '>=', now());

        $inscrits = Inscription::query()
            ->where('statut', '!=', 'annule')
            ->whereHas('session', fn ($q) => $q->where('statut', 'planifiee')->where('fin', '>=', now()))
            ->count();

        $demandes = DemandeContact::where('created_at', '>=', now()->subDays(30))->count();
        $nouvelles = DemandeContact::where('statut', StatutDemande::Nouvelle->value)->count();

        return [
            Stat::make('Formations proposées', Formation::where('active', true)->count())
                ->description('Au catalogue de l\'Académie')
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('primary'),

            Stat::make('Sessions à venir', $sessionsAVenir->count())
                ->description('En cours ou pas encore commencées')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),

            Stat::make('Inscrits', $inscrits)
                ->description('Aux sessions à venir')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->color('success'),

            Stat::make('Demandes de contact', $demandes)
                ->description($nouvelles > 0
                    ? 'Ces 30 derniers jours · '.$nouvelles.' à traiter'
                    : 'Ces 30 derniers jours · tout est traité')
                ->descriptionIcon(Heroicon::OutlinedEnvelope)
                ->color($nouvelles > 0 ? 'warning' : 'gray')
                ->url(User::connecteA(AccesAdmin::Demandes) ? DemandeContactResource::getUrl('index') : null),
        ];
    }
}