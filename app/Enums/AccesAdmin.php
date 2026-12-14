<?php

namespace App\Enums;

/** Ce qu'un co-administrateur peut voir ou faire. L'administrateur principal a tout, toujours. */
enum AccesAdmin: string
{
    case TableauDeBord = 'tableau_de_bord';
    case Organisations = 'organisations';
    case Paiements = 'paiements';
    case ExportComptable = 'export_comptable';
    case Academie = 'academie';
    case Demandes = 'demandes_contact';
    case ComptesVoir = 'comptes_voir';
    case ComptesGerer = 'comptes_gerer';
    case Reglages = 'reglages';
    case JournalSecurite = 'journal_securite';

    public function label(): string
    {
        return match ($this) {
            self::TableauDeBord => 'Tableau de bord',
            self::Organisations => 'Organisations',
            self::Paiements => 'Paiements',
            self::ExportComptable => 'Export comptable',
            self::Academie => 'Académie',
            self::Demandes => 'Demandes de contact',
            self::ComptesVoir => 'Comptes (voir)',
            self::ComptesGerer => 'Comptes (désactiver, réactiver, supprimer)',
            self::Reglages => 'Réglages',
            self::JournalSecurite => 'Journal de sécurité',
        };
    }

    /** Le titre court, pour les colonnes du tableau des accès. */
    public function labelCourt(): string
    {
        return match ($this) {
            self::TableauDeBord => 'Tableau de bord',
            self::Organisations => 'Organisations',
            self::Paiements => 'Paiements',
            self::ExportComptable => 'Export comptable',
            self::Academie => 'Académie',
            self::Demandes => 'Demandes',
            self::ComptesVoir => 'Comptes (voir)',
            self::ComptesGerer => 'Comptes (gérer)',
            self::Reglages => 'Réglages',
            self::JournalSecurite => 'Sécurité',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TableauDeBord => 'Objectifs, encaissé, essais à relancer',
            self::Organisations => 'Liste et fiches (chiffres seulement)',
            self::Paiements => 'Liste, reçus, « Vérifier »',
            self::ExportComptable => 'Télécharger l\'Excel des paiements',
            self::Academie => 'Sessions, formations, formateurs',
            self::Demandes => 'Lire et changer le statut',
            self::ComptesVoir => 'Liste et fiches des comptes',
            self::ComptesGerer => 'Exige aussi « Comptes (voir) »',
            self::Reglages => 'Objectifs, seuils, adresse des demandes',
            self::JournalSecurite => 'Connexions, blocages, actions sensibles (lecture seule)',
        };
    }

    /**
     * Les accès d'un nouveau co-administrateur (proposition validée) : rien de sensible.
     *
     * @return list<self>
     */
    public static function parDefaut(): array
    {
        return [self::TableauDeBord, self::Organisations, self::Demandes];
    }

    /** @return array<string, string> ['tableau_de_bord' => 'Tableau de bord', …] */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $acces) {
            $options[$acces->value] = $acces->label();
        }

        return $options;
    }
}