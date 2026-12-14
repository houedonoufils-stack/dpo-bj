<?php

namespace App\Support;

use App\Enums\EvenementSecurite;
use App\Models\JournalSecurite as Ligne;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Écrit dans le journal de sécurité. Une seule porte d'entrée pour toute la plateforme.
 *
 * Règles :
 * - jamais d'adresse e-mail, de mot de passe, de motif écrit à la main, ni de contenu d'organisation ;
 * - l'adresse IP n'est pas gardée : seulement une empreinte (même IP = même empreinte) ;
 * - si l'écriture échoue, la plateforme continue de fonctionner (on le note dans le log).
 */
class JournalSecurite
{
    /** Échecs de connexion sur un compte du back-office avant d'alerter l'administrateur principal. */
    public const SEUIL_ALERTE_ECHECS = 5;

    public const FENETRE_ALERTE_MINUTES = 15;

    /** Les refus répétés (403, 419, 429) ne sont notés qu'une fois par minute et par source. */
    public const EVENEMENTS_REGROUPES = [
        EvenementSecurite::LimiteAtteinte,
        EvenementSecurite::AccesRefuse,
        EvenementSecurite::FormulaireExpire,
    ];

    /**
     * @param  array<string, scalar|list<scalar>|null>  $details  codes et numéros seulement
     */
    public static function noter(
        EvenementSecurite $evenement,
        ?int $compteId = null,
        array $details = [],
        ?int $auteurId = null,
    ): void {
        try {
            $source = self::source();

            // Un robot qui insiste ne remplit pas le journal : une ligne par minute et par source
            if (in_array($evenement, self::EVENEMENTS_REGROUPES, true)) {
                $cle = 'journal-securite|'.$evenement->value.'|'.$source.'|'.($details['route'] ?? '');

                if (! Cache::add($cle, true, 60)) {
                    return;
                }
            }

            $ligne = new Ligne;
            $ligne->forceFill([
                'evenement' => $evenement,
                'niveau' => $evenement->niveau(),
                'espace' => self::espace(),
                'compte_id' => $compteId,
                'auteur_id' => $auteurId ?? Auth::id(),
                'source' => $source,
                'details' => $details === [] ? null : $details,
                'created_at' => now(),
            ])->save();

            self::alerterSiBesoin($evenement, $compteId);
        } catch (Throwable $e) {
            Log::warning('Journal de sécurité : écriture impossible ('.$evenement->value.').');
        }
    }

    /** D'où vient la demande : le site public, Sitael, le back-office, ou une tâche automatique. */
    public static function espace(): string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return 'systeme';
        }

        $requete = request();

        if ($requete->routeIs('filament.*', 'backoffice.*') || $requete->is('admin', 'admin/*', 'livewire*')) {
            return 'back-office';
        }

        if ($requete->routeIs('home', 'site.*')) {
            return 'site';
        }

        return 'sitael';
    }

    /** L'empreinte de l'adresse IP : 16 caractères, impossible de retrouver l'IP sans la clé du site. */
    public static function source(): ?string
    {
        $ip = request()->ip();

        if ($ip === null) {
            return null;
        }

        return substr(hash_hmac('sha256', $ip, (string) config('app.key')), 0, 16);
    }

    /** Prévient l'administrateur principal (cloche du back-office) quand un compte de l'équipe est visé. */
    private static function alerterSiBesoin(EvenementSecurite $evenement, ?int $compteId): void
    {
        $peutAlerter = in_array($evenement, [EvenementSecurite::ConnexionEchouee, EvenementSecurite::DeuxFacteursDesactivee], true);

        if ($compteId === null || ! $peutAlerter) {
            return;
        }

        $compte = User::query()->find($compteId);

        if (! $compte?->estDuBackOffice()) {
            return;
        }

        $message = match ($evenement) {
            EvenementSecurite::ConnexionEchouee => self::nombreEchecsRecents($compteId) === self::SEUIL_ALERTE_ECHECS
                ? self::SEUIL_ALERTE_ECHECS.' connexions échouées en moins de '.self::FENETRE_ALERTE_MINUTES.' minutes sur le compte n° '.$compteId.'.'
                : null,
            EvenementSecurite::DeuxFacteursDesactivee => 'La double authentification du compte n° '.$compteId.' a été désactivée.',
            default => null,
        };

        if ($message === null) {
            return;
        }

        $destinataires = User::query()
            ->where('role_plateforme', 'admin')
            ->where('admin_principal', true)
            ->whereNull('desactive_le')
            ->get();

        if ($destinataires->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Alerte de sécurité')
            ->body($message.' Voir Paramètres › Journal de sécurité.')
            ->danger()
            ->sendToDatabase($destinataires);
    }

    private static function nombreEchecsRecents(int $compteId): int
    {
        return Ligne::query()
            ->where('evenement', EvenementSecurite::ConnexionEchouee->value)
            ->where('compte_id', $compteId)
            ->where('created_at', '>=', now()->subMinutes(self::FENETRE_ALERTE_MINUTES))
            ->count();
    }
}
