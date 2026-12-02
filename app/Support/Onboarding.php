<?php

namespace App\Support;

/**
 * Onboarding d'une organisation (cahier des charges, section 4.3).
 *
 * Ce que Sitael déduit des 5 réponses, et les traitements types proposés selon le secteur.
 * Les déductions sont INDICATIVES : à faire valider par un juriste avant la mise en service.
 */
class Onboarding
{
    /** Secteurs où des données sensibles ou le NPI rendent l'autorisation probable (art. 407). */
    private const SECTEURS_AUTORISATION = ['sante', 'assurance', 'microfinance', 'telecoms', 'public'];

    /** Secteurs où le DPO est obligatoire ou fortement recommandé (art. 430). */
    private const SECTEURS_DPO = ['sante', 'telecoms', 'public', 'banque', 'assurance'];

    /**
     * @param  array{secteur?: ?string, taille?: ?string, statut?: ?string, implantation?: ?string, dpo?: ?string}  $reponses
     * @return list<array{niveau: 'info'|'attention'|'ok', texte: string}>
     */
    public static function deductions(array $reponses): array
    {
        $secteur = $reponses['secteur'] ?? null;
        $taille = $reponses['taille'] ?? null;
        $statut = $reponses['statut'] ?? null;
        $implantation = $reponses['implantation'] ?? null;
        $dpo = $reponses['dpo'] ?? null;

        $deductions = [];

        if ($implantation === 'benin') {
            $deductions[] = ['niveau' => 'info', 'texte' => 'Vous êtes concerné par le Livre V du Code du numérique.'];
        } elseif ($implantation === 'hors_benin') {
            $deductions[] = ['niveau' => 'info', 'texte' => 'Vos traitements visant des personnes au Bénin restent soumis au Livre V.'];
        }

        if ($statut === 'public') {
            $deductions[] = ['niveau' => 'attention', 'texte' => "Organisme public : acte réglementaire après avis de l'APDP (art. 411)."];
        } elseif (in_array($secteur, self::SECTEURS_AUTORISATION, true)) {
            $deductions[] = ['niveau' => 'attention', 'texte' => "Autorisation de l'APDP probablement requise pour une partie de vos traitements (art. 407)."];
        } elseif ($secteur !== null) {
            $deductions[] = ['niveau' => 'info', 'texte' => 'La plupart de vos traitements relèvent de la déclaration préalable (art. 405).'];
        }

        $dpoConseille = $statut === 'public'
            || in_array($secteur, self::SECTEURS_DPO, true)
            || $taille === '250+';

        if ($dpo === 'oui') {
            $deductions[] = $statut === 'public'
                ? ['niveau' => 'ok', 'texte' => 'DPO désigné. Pour un organisme public, il ne dispense pas des formalités (art. 408).']
                : ['niveau' => 'ok', 'texte' => 'DPO désigné : il peut vous dispenser de certaines déclarations (art. 408).'];
        } elseif ($dpo !== null && $dpoConseille) {
            $deductions[] = ['niveau' => 'attention', 'texte' => 'Désignation d\'un DPO obligatoire ou fortement recommandée dans votre cas (art. 430).'];
        } elseif ($dpo !== null) {
            $deductions[] = ['niveau' => 'info', 'texte' => 'Un DPO n\'est pas obligatoire dans votre cas, mais il simplifie vos formalités (art. 408).'];
        }

        return $deductions;
    }

    /**
     * Traitements types proposés : ceux du secteur, puis ceux de toute organisation.
     *
     * @return list<array{slug: string, nom: string, formalite: string}>
     */
    public static function traitementsProposes(?string $secteur): array
    {
        $propres = $secteur ? config("onboarding.traitements_par_secteur.{$secteur}", []) : [];

        return array_values([...$propres, ...config('onboarding.traitements_communs', [])]);
    }

    /**
     * Liste de choix pour le front : [{ value, label }].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(string $cle): array
    {
        return collect(config("onboarding.{$cle}", []))
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }
}