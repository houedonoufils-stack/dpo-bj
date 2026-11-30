<?php

namespace App\Filament\Widgets;

use App\Models\FormationSession;
use App\Models\Inscription;
use App\Models\Presence;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * Tableau de bord du formateur : présences du jour de sa session en cours,
 * avec le pointage manuel (présent ou absent), tracé : qui a pointé et quand.
 */
class PresencesDuJour extends Widget
{
    protected string $view = 'filament.widgets.presences-du-jour';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2];

    public static function canView(): bool
    {
        return User::connecteEstFormateur();
    }

    /** La session de ce formateur qui se déroule aujourd'hui. */
    protected function sessionDuJour(): ?FormationSession
    {
        return FormationSession::query()
            ->with('formation')
            ->where('formateur_id', Auth::id())
            ->where('statut', 'planifiee')
            ->where('debut', '<=', now())
            ->where('fin', '>=', now())
            ->orderBy('debut')
            ->first();
    }

    /** Boutons « Présent » / « Absent ». Une seule présence par inscrit et par jour. */
    public function marquer(int $inscriptionId, string $statut): void
    {
        abort_unless(array_key_exists($statut, Presence::STATUTS), 422);

        $session = $this->sessionDuJour();
        abort_unless($session !== null, 403);

        // L'inscrit doit appartenir à la session du formateur connecté
        /** @var Inscription $inscription */
        $inscription = $session->inscriptions()->whereKey($inscriptionId)->firstOrFail();

        $presence = $inscription->presences()->whereDate('jour', today())->first()
            ?? new Presence(['inscription_id' => $inscription->getKey(), 'jour' => today()]);

        $presence->fill([
            'statut' => $statut,
            'methode' => 'manuel',
            'valide_par' => Auth::id(),
        ])->save();
    }

    protected function getViewData(): array
    {
        $session = $this->sessionDuJour();

        $inscriptions = $session
            ? $session->inscriptions()
                ->where('statut', '!=', 'annule')
                ->with(['presences' => fn ($q) => $q->whereDate('jour', today())->with('validePar')])
                ->orderBy('nom')
                ->get()
            : collect();

        $presents = $inscriptions->filter(fn ($i) => $i->presences->first()?->statut === 'present')->count();
        $enAttente = $inscriptions->filter(fn ($i) => $i->presences->isEmpty())->count();

        return [
            'session' => $session,
            'inscriptions' => $inscriptions,
            'presents' => $presents,
            'enAttente' => $enAttente,
            'date' => now()->locale('fr')->translatedFormat('l d/m'),
        ];
    }
}