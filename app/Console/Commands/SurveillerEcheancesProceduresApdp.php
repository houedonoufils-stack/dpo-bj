<?php

namespace App\Console\Commands;

use App\Models\ProcedureApdp;
use App\Notifications\AlerteSitael;
use App\Support\ProceduresApdp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Chaque jour : prévient le DPO et le responsable avant l'échéance d'une mise en demeure,
 * d'une injonction ou d'un dépôt d'observations (cahier §3.12), puis quand elle est dépassée.
 */
class SurveillerEcheancesProceduresApdp extends Command
{
    protected $signature = 'procedures-apdp:echeances';

    protected $description = "Alerte avant l'échéance des mises en demeure, injonctions et observations de l'APDP";

    public function handle(): int
    {
        $alertes = 0;
        $depassements = 0;

        ProcedureApdp::with('team')
            ->where('statut', 'en_cours')
            ->whereNotNull('echeance')
            ->chunkById(100, function ($procedures) use (&$alertes, &$depassements) {
                foreach ($procedures as $procedure) {
                    // Seulement si l'offre comprend encore le module
                    if (! ProceduresApdp::moduleActif($procedure->team)) {
                        continue;
                    }

                    $c = ProceduresApdp::compteARebours($procedure);

                    if ($c === null) {
                        continue;
                    }

                    if ($c['etat'] === 'depasse' && $procedure->depassement_signale_le === null) {
                        $this->prevenir($procedure, 'Échéance APDP dépassée', "{$procedure->libelle()} n° {$procedure->id} de {$procedure->team->name} : l'échéance du {$c['echeance']} est dépassée. Répondez à l'APDP sans attendre.");
                        $procedure->update(['depassement_signale_le' => today()]);
                        $depassements++;
                    } elseif ($c['etat'] === 'alerte' && $procedure->alerte_envoyee_le === null) {
                        $this->prevenir($procedure, 'Échéance APDP proche', "{$procedure->libelle()} n° {$procedure->id} de {$procedure->team->name} : réponse attendue avant le {$c['echeance']}.");
                        $procedure->update(['alerte_envoyee_le' => today()]);
                        $alertes++;
                    }
                }
            });

        $this->info("{$alertes} alerte(s) avant l'échéance, {$depassements} dépassement(s) signalé(s).");

        return self::SUCCESS;
    }

    /** Le DPO et le responsable. Le message ne contient que le type, le numéro, l'organisation et la date. */
    private function prevenir(ProcedureApdp $procedure, string $titre, string $texte): void
    {
        $team = $procedure->team;
        $destinataires = $team->members()->get()->filter(fn ($membre) => ProceduresApdp::peutGerer($membre, $team));

        if ($destinataires->isNotEmpty()) {
            Notification::send($destinataires, new AlerteSitael($titre, $texte, "/{$team->slug}/controles-apdp/{$procedure->id}"));
        }
    }
}