<?php

namespace App\Console\Commands;

use App\Models\Formalite;
use App\Notifications\AlerteSitael;
use App\Support\Formalites;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Chaque jour : surveille les délais de réponse de l'APDP (art. 412) et prévient
 * le DPO et le responsable une fois à J+45, puis une fois quand le délai est dépassé.
 */
class SurveillerDelaisFormalites extends Command
{
    protected $signature = 'formalites:delais';

    protected $description = "Alerte le DPO et le responsable quand le délai de réponse de l'APDP approche ou est dépassé (art. 412)";

    public function handle(): int
    {
        $alertes = 0;
        $depassements = 0;

        Formalite::with('team')
            ->whereIn('statut', ['accuse', 'proroge'])
            ->chunkById(100, function ($dossiers) use (&$alertes, &$depassements) {
                foreach ($dossiers as $dossier) {
                    $delai = Formalites::etatDelai($dossier);

                    if ($delai === null) {
                        continue;
                    }

                    if ($delai['etat'] === 'depasse' && $dossier->depassement_signale_le === null) {
                        $this->prevenir(
                            $dossier,
                            'Délai APDP dépassé',
                            "Le dossier APDP n° {$dossier->id} de {$dossier->team->name} attendait une décision avant le {$delai['echeance']}. Le silence de l'APDP ne vaut pas accord : relancez l'APDP.",
                        );
                        $dossier->update(['depassement_signale_le' => now()->toDateString()]);
                        $depassements++;
                    } elseif ($delai['etat'] === 'alerte' && $dossier->alerte_envoyee_le === null) {
                        $this->prevenir(
                            $dossier,
                            'Délai APDP bientôt atteint',
                            "Le dossier APDP n° {$dossier->id} de {$dossier->team->name} attend une décision avant le {$delai['echeance']} ({$delai['jours']} jours).",
                        );
                        $dossier->update(['alerte_envoyee_le' => now()->toDateString()]);
                        $alertes++;
                    }
                }
            });

        $this->info("{$alertes} alerte(s) J+45, {$depassements} dépassement(s) signalé(s).");

        return self::SUCCESS;
    }

    /** Envoie l'alerte aux membres qui gèrent les dossiers : le DPO et le responsable. */
    private function prevenir(Formalite $dossier, string $titre, string $texte): void
    {
        $team = $dossier->team;
        $destinataires = $team->members()->get()->filter(fn ($membre) => Formalites::peutGerer($membre, $team));

        if ($destinataires->isNotEmpty()) {
            Notification::send($destinataires, new AlerteSitael($titre, $texte, "/{$team->slug}/formalites/{$dossier->id}"));
        }
    }
}