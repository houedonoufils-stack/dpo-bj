<?php

namespace App\Enums;

/** Le suivi d'une demande de contact dans le back-office. */
enum StatutDemande: string
{
    case Nouvelle = 'nouvelle';
    case EnCours = 'en_cours';
    case Traitee = 'traitee';
    case SansSuite = 'sans_suite';

    public function label(): string
    {
        return match ($this) {
            self::Nouvelle => 'Nouvelle',
            self::EnCours => 'En cours',
            self::Traitee => 'Traitée',
            self::SansSuite => 'Sans suite',
        };
    }

    /** Couleur Filament du badge. */
    public function couleur(): string
    {
        return match ($this) {
            self::Nouvelle => 'info',
            self::EnCours => 'warning',
            self::Traitee => 'success',
            self::SansSuite => 'gray',
        };
    }

    /** Traitée ou sans suite : la demande est close. */
    public function estClose(): bool
    {
        return in_array($this, [self::Traitee, self::SansSuite], true);
    }

    /** Pour les listes déroulantes et les filtres : ['nouvelle' => 'Nouvelle', …]. */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $statut) {
            $options[$statut->value] = $statut->label();
        }

        return $options;
    }
}