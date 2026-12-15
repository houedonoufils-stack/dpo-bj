<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AccueilController extends Controller
{
    /**
     * Page d'accueil du site dpo.bj.
     * Décision du boss : le site présente dpo.bj (outil, accompagnement, formation) ;
     * le détail de Sitael est sur la page Outil.
     */
    public function __invoke(): View
    {
        return view('site.accueil', [
            // Haut de page : 5 photos qui défilent seules (décision du boss, 15/12)
            'diaporama' => ['diapo-1', 'diapo-2', 'diapo-3', 'diapo-4', 'diapo-5'],

            // Une ligne par public, avec un pictogramme (moins de texte, demande du boss)
            'concernes' => [
                ['titre' => 'Entreprises', 'picto' => 'entreprise', 'texte' => 'Commerces, cliniques, hôtels, banques'],
                ['titre' => 'Associations', 'picto' => 'association', 'texte' => 'Adhérents, donateurs, bénéficiaires'],
                ['titre' => 'Organismes publics', 'picto' => 'public', 'texte' => 'DPO obligatoire (art. 430)'],
                ['titre' => 'Hors du Bénin', 'picto' => 'monde', 'texte' => "Dès qu'elles visent le Bénin (art. 381)"],
            ],

            'reponses' => [
                ['titre' => "L'outil Sitael", 'route' => 'site.outil', 'lien' => "Découvrir l'outil",
                 'image' => 'sitael', 'alt' => "Tableau de bord de Sitael pour une organisation de test",
                 'texte' => 'Registre, formalités, violations : tout au même endroit.'],
                ['titre' => "L'accompagnement", 'route' => 'site.services', 'lien' => 'Voir les services',
                 'image' => 'accompagnement', 'alt' => "Un conseiller montre un écran d'ordinateur à une cliente",
                 'texte' => "Déclarations, analyses d'impact, DPO externe."],
                ['titre' => 'La formation', 'route' => 'site.academie', 'lien' => 'Voir les formations',
                 'image' => 'formation', 'alt' => "Des collègues en réunion autour d'une table",
                 'texte' => 'Six formations, avec des exercices sur Sitael.'],
            ],

            'sanctions' => [
                ['montant' => '50 M FCFA', 'texte' => 'Sanction administrative maximale (art. 455)'],
                ['montant' => '100 M FCFA', 'texte' => "En récidive dans les 5 ans, ou 5 % du chiffre d'affaires HT plafonné à 100 M FCFA (art. 455)"],
                ['montant' => '6 mois à 10 ans', 'texte' => "Peines pénales, avec 10 à 50 M FCFA d'amende (art. 461)"],
            ],

            'prixMinimum' => $this->prixMinimumAnnuel(),

            'faq' => [
                ['question' => "Qu'est-ce qu'un DPO, et dois-je en désigner un ?",
                 'reponse' => "Le délégué à la protection des données (DPO) veille à la conformité de l'organisme et sert d'interlocuteur à l'APDP (art. 431 et 432). Sa désignation est obligatoire pour les autorités et organismes publics, et pour les organismes qui suivent des personnes à grande échelle ou traitent à grande échelle des données sensibles (art. 430). Sinon, elle peut dispenser de déclaration (art. 408)."],
                ['question' => 'Dois-je déclarer ou demander une autorisation ?',
                 'reponse' => "La plupart des traitements relèvent de la déclaration préalable (art. 405). L'autorisation est requise pour 8 catégories (art. 407) : données sensibles, numéro d'identification national, biométrie, intérêt public, interconnexions, transferts hors du pays, exclusion d'un droit par traitement automatisé, évaluation des difficultés sociales."],
                ['question' => "Dans quel délai l'APDP répond-elle ?",
                 'reponse' => '60 jours, prorogeables une fois de 30 jours (art. 412). Le silence de l\'APDP ne vaut pas accord.'],
                ['question' => 'Mon entreprise est établie hors du Bénin. Suis-je concernée ?',
                 'reponse' => 'Oui si vous ciblez ou suivez des personnes au Bénin (art. 381).'],
                ['question' => 'Où sont hébergées mes données ?',
                 'reponse' => "Le site et Sitael sont hébergés chez Hostinger, hors du Bénin. Ce transfert est décrit dans notre politique de confidentialité, conformément aux articles 391 et suivants du Code du numérique.",],
                ['question' => 'Déposez-vous les dossiers à ma place ?',
                 'reponse' => "Il n'existe pas de dépôt en ligne auprès de l'APDP. Sitael prépare un dossier complet, vous le déposez, puis il suit l'accusé de réception et les délais. Notre service d'accompagnement peut vous aider au dépôt."],
                ['question' => "dpo.bj est-il lié à l'APDP ?",
                 'reponse' => "Non. dpo.bj est un service privé, sans lien avec l'Autorité de protection des données personnelles. Les formulaires de l'APDP sont reproduits sans modification, avec leur source."],
            ],
        ]);
    }

    /** Prix annuel HT de l'offre la moins chère (12 mois moins les mois offerts). */
    private function prixMinimumAnnuel(): int
    {
        $moisPayes = 12 - config('tarifs.remise_annuelle_mois');

        return collect(config('tarifs.offres'))
            ->whereNotNull('prix_mensuel')
            ->min(fn (array $offre) => $offre['prix_mensuel'] * $moisPayes);
    }
}