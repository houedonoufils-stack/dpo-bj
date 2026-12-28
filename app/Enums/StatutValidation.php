<?php

namespace App\Enums;

/**
 * La vérification d'une organisation par l'équipe dpo.bj (décision du boss, 22/12) :
 * une organisation créée dans Sitael attend l'accord d'un administrateur avant de pouvoir
 * s'abonner et travailler.
 */
enum StatutValidation: string
{
    case EnAttente = 'en_attente';
    case Acceptee = 'acceptee';
    case Refusee = 'refusee';

    public function label(): string
    {
        return match ($this) {
            self::EnAttente => 'À vérifier',
            self::Acceptee => 'Acceptée',
            self::Refusee => 'Refusée',
        };
    }

    /** La couleur du badge dans le back-office. */
    public function couleur(): string
    {
        return match ($this) {
            self::EnAttente => 'warning',
            self::Acceptee => 'success',
            self::Refusee => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $statut) {
            $options[$statut->value] = $statut->label();
        }

        return $options;
    }
}
