<?php

namespace App\Enums;

/**
 * Fonction d'un membre dans son organisation.
 * Sert à signaler les cumuls à risque de conflit d'intérêts pour un DPO (art. 431).
 */
enum FonctionMembre: string
{
    case DirectionGenerale = 'direction_generale';
    case Informatique = 'informatique';
    case RessourcesHumaines = 'ressources_humaines';
    case Juridique = 'juridique';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::DirectionGenerale => 'Direction générale',
            self::Informatique => 'Direction informatique',
            self::RessourcesHumaines => 'Ressources humaines',
            self::Juridique => 'Juridique',
            self::Autre => 'Autre',
        };
    }

    /** Cumul à risque de conflit d'intérêts si cette personne est DPO (cahier, section 2.3). */
    public function estARisquePourUnDpo(): bool
    {
        return in_array($this, [self::DirectionGenerale, self::Informatique, self::RessourcesHumaines], true);
    }

    /**
     * @return array<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $f) => ['value' => $f->value, 'label' => $f->label()], self::cases());
    }

    /** Message d'alerte affiché quand un DPO occupe une fonction à risque, sinon null. */
    public static function alerte(?RoleConformite $role, ?self $fonction): ?string
    {
        if ($role !== RoleConformite::Dpo || ! $fonction?->estARisquePourUnDpo()) {
            return null;
        }

        return 'Cumul à risque : un DPO qui exerce aussi la fonction « '.$fonction->label()
            .' » peut se trouver en conflit d\'intérêts (art. 431). Vérifiez son indépendance.';
    }
}
