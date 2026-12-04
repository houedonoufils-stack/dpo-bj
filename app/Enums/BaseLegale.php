<?php

namespace App\Enums;

/**
 * Base légale d'un traitement, obligatoire pour chaque finalité (art. 389),
 * et l'intérêt légitime proposé par le formulaire unique de l'APDP.
 */
enum BaseLegale: string
{
    case Consentement = 'consentement';
    case ObligationLegale = 'obligation_legale';
    case MissionInteretPublic = 'mission_interet_public';
    case Contrat = 'contrat';
    case InteretsVitaux = 'interets_vitaux';
    case InteretLegitime = 'interet_legitime';

    public function label(): string
    {
        return match ($this) {
            self::Consentement => 'Consentement de la personne',
            self::ObligationLegale => 'Obligation légale',
            self::MissionInteretPublic => "Mission d'intérêt public",
            self::Contrat => 'Exécution d\'un contrat',
            self::InteretsVitaux => 'Intérêts vitaux de la personne',
            self::InteretLegitime => 'Intérêt légitime',
        };
    }

    /**
     * Liste pour le menu déroulant de la fiche : [{ value, label }].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $base) => ['value' => $base->value, 'label' => $base->label()],
            self::cases(),
        );
    }
}