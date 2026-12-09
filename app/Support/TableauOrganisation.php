<?php

namespace App\Support;

use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Enums\TeamPermission;
use App\Models\Team;
use App\Models\Traitement;
use App\Models\User;

/**
 * Les données du tableau de bord d'une organisation, selon le rôle de la personne.
 */
class TableauOrganisation
{
    /** @return array<string, mixed> */
    public static function pour(User $user, Team $team): array
    {
        $fiches = $team->traitements()->get();
        $peut = fn (PermissionConformite $permission) => $user->aPermissionConformite($team, $permission);
        $registre = "/{$team->slug}/registre";

        $compte = fn (callable $filtre) => $fiches->filter($filtre)->count();
        $aValider = $compte(fn (Traitement $f) => $f->etape === EtapeFiche::AValider);
        $aVerifier = $compte(fn (Traitement $f) => $f->etape === EtapeFiche::AVerifier);
        $mesFiches = $compte(fn (Traitement $f) => $f->confie_a === $user->id && $f->etape->chezLeReferent());

        // « Mes actions » : des cartes cliquables, selon le rôle
        $actions = [];

        if ($peut(PermissionConformite::PresenterOrganisation) && ! $team->onboardingTermine()) {
            $actions[] = ['titre' => "Présenter l'organisation", 'texte' => '5 questions pour créer votre registre.', 'lien' => "/{$team->slug}/demarrage"];
        }

        if ($peut(PermissionConformite::ValiderDossiers) && $aValider > 0) {
            $actions[] = ['titre' => "{$aValider} fiche(s) à valider", 'texte' => 'Vérifiées par le DPO, elles attendent votre validation.', 'lien' => "{$registre}?filtre=a_valider"];
        }

        if ($peut(PermissionConformite::GererConformite) && $aVerifier > 0) {
            $actions[] = ['titre' => "{$aVerifier} fiche(s) à vérifier", 'texte' => 'Envoyées par les référents.', 'lien' => "{$registre}?filtre=a_verifier"];
        }

        if ($mesFiches > 0) {
            $actions[] = ['titre' => "{$mesFiches} fiche(s) à remplir", 'texte' => 'Elles vous ont été confiées.', 'lien' => "{$registre}?filtre=mes_fiches"];
        }

        $mesTaches = \App\Models\Tache::where('team_id', $team->id)->where('assigne_a', $user->id)->aFaire()->count();

        if ($mesTaches > 0) {
            $actions[] = [
                'titre' => $mesTaches === 1 ? '1 tâche à faire' : "{$mesTaches} tâches à faire",
                'texte' => 'Engagements de conformité et autres tâches qui vous sont affectées.',
                'lien' => "/{$team->slug}/taches",
            ];
        }

                // Les procédures de l'APDP en attente de réponse (cahier §3.12) : délais légaux courts (8 ou 15 jours).
        // Offres Avancé et Pro, pour le DPO et le responsable.
        if (ProceduresApdp::moduleActif($team) && ProceduresApdp::peutGerer($user, $team)) {
            $enAttente = $team->proceduresApdp()->where('statut', 'en_cours')->whereNotNull('echeance')->orderBy('echeance')->get();

            if ($enAttente->isNotEmpty()) {
                $premiere = $enAttente->first();
                $c = ProceduresApdp::compteARebours($premiere);
                $nombre = $enAttente->count();

                array_unshift($actions, [
                    'titre' => $nombre === 1 ? "1 demande de l'APDP en attente de réponse" : "{$nombre} demandes de l'APDP en attente de réponse",
                    'texte' => $c && $c['etat'] === 'depasse'
                        ? "{$premiere->libelle()} : échéance du {$c['echeance']} dépassée. Répondez sans attendre."
                        : "{$premiere->libelle()} : répondre avant le {$premiere->echeance->format('d/m/Y')}.",
                    'lien' => "/{$team->slug}/controles-apdp/{$premiere->id}",
                ]);
            }
        }

                // Les violations en cours (cahier §3.9 et §3.12) : en tête, c'est le plus urgent.
        // Seulement si l'offre comprend le module (Pro), pour le DPO et le responsable.
        if (Violations::moduleActif($team) && Violations::peutGerer($user, $team)) {
            $ouvertes = $team->violations()->where('statut', 'ouverte')->get();

            if ($ouvertes->isNotEmpty()) {
                $nombre = $ouvertes->count();
                $depassees = $ouvertes->filter(fn ($v) => Violations::compteARebours($v)['etat'] === 'depasse')->count();
                $aNotifier = $ouvertes->whereNull('notifiee_apdp_le')->count();

                array_unshift($actions, [
                    'titre' => $nombre === 1 ? '1 violation de données en cours' : "{$nombre} violations de données en cours",
                    'texte' => match (true) {
                        $depassees > 0 => "Dont {$depassees} sans notification à l'APDP après 72 h : notifiez sans délai.",
                        $aNotifier > 0 => "{$aNotifier} à notifier à l'APDP (cible de 72 h).",
                        default => "L'APDP est notifiée. À suivre jusqu'à la clôture.",
                    },
                    'lien' => "/{$team->slug}/violations",
                ]);
            }
        }

                // Les analyses d'impact (cahier §3.8 et §3.12 « AIPD manquantes ») : offre Pro, DPO et responsable
        if (AnalysesImpact::moduleActif($team) && AnalysesImpact::peutGerer($user, $team)) {
            $manquantes = $fiches->filter(fn (Traitement $f) => AnalysesImpact::manquantePour($f))->count();
            $aReexaminer = $team->aipds()->with('traitement')->where('statut', 'terminee')->get()
                ->filter(fn ($a) => AnalysesImpact::aReexaminer($a))->count();

            if ($manquantes > 0 || $aReexaminer > 0) {
                $actions[] = [
                    'titre' => $manquantes > 0
                        ? ($manquantes === 1 ? '1 analyse d\'impact manquante' : "{$manquantes} analyses d'impact manquantes")
                        : ($aReexaminer === 1 ? '1 analyse d\'impact à réexaminer' : "{$aReexaminer} analyses d'impact à réexaminer"),
                    'texte' => $manquantes > 0 && $aReexaminer > 0
                        ? "Et {$aReexaminer} à réexaminer. Données sensibles ou vidéosurveillance sans AIPD terminée."
                        : ($manquantes > 0
                            ? 'Des fiches avec données sensibles ou vidéosurveillance, sans AIPD terminée (art. 428).'
                            : 'La fiche a changé ou la date de réexamen est passée (§3.8).'),
                    'lien' => "/{$team->slug}/analyses-impact",
                ];
            }
        }

                // Le rapport annuel de l'année passée à préparer (cahier §3.10) : offres Avancé et Pro
        if (RapportsAnnuels::moduleActif($team) && RapportsAnnuels::peutGerer($user, $team)) {
            $rapport = RapportsAnnuels::aPreparer($team);

            if ($rapport !== null) {
                $actions[] = [
                    'titre' => "Rapport annuel {$rapport['annee']} à l'APDP",
                    'texte' => ($rapport['existe'] ? 'À finaliser' : 'À préparer')." et transmettre avant le {$rapport['echeance']}.",
                    'lien' => "/{$team->slug}/rapports-annuels",
                ];
            }
        }

        $gereLeCompte = $user->hasTeamPermission($team, TeamPermission::UpdateTeam);
        $actif = $gereLeCompte ? $team->abonnementActif() : null;

        return [
            'nom' => $team->name,
            'slug' => $team->slug,
            'acces' => $user->teamRole($team)?->label(),
            'role' => $user->roleConformite($team)?->label(),
            'registre' => $peut(PermissionConformite::Consulter) ? [
                'total' => $fiches->count(),
                'validees' => $compte(fn (Traitement $f) => $f->etape === EtapeFiche::Validee),
                'completude' => $fiches->isEmpty() ? 0 : (int) round($fiches->avg(fn (Traitement $f) => Registre::completude($f))),
            ] : null,
            'actions' => $actions,
            // Seulement pour ceux qui gèrent le compte : essai, abonnement, utilisateurs
            'compte' => $gereLeCompte ? [
                'abonnement' => $actif ? "Offre {$actif->nomOffre()}, jusqu'au {$actif->fin_le->format('d/m/Y')}" : null,
                'essaiJusquAu' => $team->estEnEssai() ? $team->essai_jusqu_au->format('d/m/Y') : null,
                'utilisateurs' => $team->utilisateursComptes(),
                'maxUtilisateurs' => $team->maxUtilisateurs(),
            ] : null,
        ];
    }
}