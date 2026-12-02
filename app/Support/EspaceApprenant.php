<?php

namespace App\Support;

use App\Models\CodePresence;
use App\Models\Inscription;
use App\Models\Presence;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Données du tableau de bord de l'apprenant dans Sitael.
 *
 * Un compte est relié aux inscriptions qui portent la même adresse e-mail,
 * seulement une fois cette adresse confirmée : personne ne peut voir la
 * formation d'un autre en créant un compte avec son adresse.
 */
class EspaceApprenant
{
    /** Relie au compte les inscriptions faites avec son adresse e-mail (si elle est confirmée). */
    public static function relierInscriptions(User $user): void
    {
        if (! $user->hasVerifiedEmail()) {
            return;
        }

        Inscription::query()
            ->whereNull('user_id')
            ->whereRaw('LOWER(email) = ?', [Str::lower($user->email)])
            ->update(['user_id' => $user->getKey()]);
    }

    /** L'inscription de l'apprenant dont la session se déroule maintenant. */
        /** L'inscription de l'apprenant dont la session se déroule maintenant. */
    public static function sessionEnCours(User $user): ?Inscription
    {
        // Relie d'abord le compte à ses inscriptions (utile si l'apprenant saisit le code avant d'ouvrir le tableau de bord)
        self::relierInscriptions($user);

        return Inscription::query()
            ->with('session.formation', 'session.formateur')
            ->where('user_id', $user->getKey())
            ->where('statut', '!=', 'annule')
            ->whereHas('session', fn ($q) => $q
                ->where('statut', 'planifiee')
                ->where('debut', '<=', now())
                ->where('fin', '>=', now()))
            ->first();
    }

    /** Tout ce qu'affiche le tableau de bord de l'apprenant. */
    public static function pour(User $user): array
    {
        self::relierInscriptions($user);

        $inscriptions = Inscription::query()
            ->with('session.formation')
            ->where('user_id', $user->getKey())
            ->where('statut', '!=', 'annule')
            ->get()
            ->filter(fn (Inscription $i) => $i->session !== null && $i->session->statut !== 'annulee')
            ->sortBy(fn (Inscription $i) => $i->session->debut)
            ->values();

        $formations = $inscriptions->map(fn (Inscription $i) => self::formation($i));

        $presences = Presence::query()->whereIn('inscription_id', $inscriptions->pluck('id'));
        $joursPointes = (clone $presences)->count();
        $joursPresent = (clone $presences)->where('statut', 'present')->count();

        $enCours = self::sessionEnCours($user);

        $prochaine = $inscriptions->first(fn (Inscription $i) => $i->session->debut->isFuture());

        return [
            'prenom' => Str::before(trim($user->name), ' ') ?: $user->name,
            'date' => now()->locale('fr')->translatedFormat('l j F Y'),
            'sessionEnCours' => $enCours ? self::sessionDuJour($enCours) : null,
            'prochaineSession' => $prochaine ? [
                'code' => strtoupper($prochaine->session->formation?->slug ?? ''),
                'titre' => $prochaine->session->formation?->titre,
                'dates' => self::dates($prochaine->session->debut, $prochaine->session->fin),
            ] : null,
            'stats' => [
                'formations' => $formations->count(),
                'enCours' => $formations->where('etat', 'en_cours')->count(),
                'terminees' => $formations->where('etat', 'terminee')->count(),
                'joursPresent' => $joursPresent,
                'joursPointes' => $joursPointes,
                'tauxPresence' => $joursPointes > 0 ? (int) round($joursPresent / $joursPointes * 100) : null,
            ],
            'formations' => $formations->all(),
        ];
    }

    /** Le bloc « Ma session en cours », avec l'état de la présence du jour. */
    private static function sessionDuJour(Inscription $inscription): array
    {
        $session = $inscription->session;
        [$jour, $total] = self::jours($session->debut, $session->fin);

        $presenceDuJour = $inscription->presences()
            ->whereDate('jour', today())
            ->where('statut', 'present')
            ->exists();

        $code = CodePresence::query()
            ->where('formation_session_id', $session->getKey())
            ->whereDate('jour', today())
            ->first();

        return [
            'code' => strtoupper($session->formation?->slug ?? ''),
            'titre' => $session->formation?->titre,
            'duree' => $session->formation?->duree,
            'dates' => self::dates($session->debut, $session->fin),
            'horaires' => $session->debut->format('H:i').' – '.$session->fin->format('H:i'),
            'formateur' => $session->formateur?->name,
            'jour' => $jour,
            'totalJours' => $total,
            'pourcentage' => (int) round($jour / $total * 100),
            'lienVisio' => $session->lien_visio,
            'presenceDuJour' => $presenceDuJour,
            'codeDisponible' => $code !== null && $code->estValide(),
        ];
    }

    /** Une ligne de « Mes formations ». */
    private static function formation(Inscription $inscription): array
    {
        $session = $inscription->session;

        if ($session->debut->isFuture()) {
            $etat = 'a_venir';
            $libelle = 'à venir · début le '.$session->debut->format('d/m/Y');
            $pourcentage = 0;
        } elseif ($session->fin->isPast() || $session->statut === 'terminee') {
            $etat = 'terminee';
            $libelle = 'terminée le '.$session->fin->format('d/m/Y');
            $pourcentage = 100;
        } else {
            [$jour, $total] = self::jours($session->debut, $session->fin);
            $etat = 'en_cours';
            $libelle = 'en cours · jour '.$jour.' sur '.$total;
            $pourcentage = (int) round($jour / $total * 100);
        }

        return [
            'id' => $inscription->getKey(),
            'code' => strtoupper($session->formation?->slug ?? ''),
            'titre' => $session->formation?->titre,
            'duree' => $session->formation?->duree,
            'etat' => $etat,
            'libelle' => $libelle,
            'pourcentage' => $pourcentage,
        ];
    }

    /** [jour actuel, nombre de jours] d'une session, en comptant le premier et le dernier jour. */
        private static function jours(CarbonInterface $debut, CarbonInterface $fin): array
    {
        $total = (int) $debut->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay()) + 1;
        $jour = (int) $debut->copy()->startOfDay()->diffInDays(today()) + 1;

        return [max(1, min($jour, $total)), max(1, $total)];
    }

        private static function dates(CarbonInterface $debut, CarbonInterface $fin): string
    {
        return $debut->isSameDay($fin)
            ? 'le '.$debut->format('d/m/Y')
            : 'du '.$debut->format('d/m').' au '.$fin->format('d/m/Y');
    }
}