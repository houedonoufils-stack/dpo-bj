<?php

namespace App\Enums;

/** Les événements notés dans le journal de sécurité. */
enum EvenementSecurite: string
{
    // Connexions
    case ConnexionReussie = 'connexion_reussie';
    case ConnexionEchouee = 'connexion_echouee';
    case DeuxFacteursEchec = 'deux_facteurs_echec';
    case CodeSecoursUtilise = 'code_secours_utilise';

    // Protections déclenchées
    case LimiteAtteinte = 'limite_atteinte';
    case RobotBloque = 'robot_bloque';
    case InscriptionAdresseExistante = 'inscription_adresse_existante';
    case AccesRefuse = 'acces_refuse';
    case FormulaireExpire = 'formulaire_expire';

    // Le compte
    case MotDePasseModifie = 'mot_de_passe_modifie';
    case EmailModifie = 'email_modifie';
    case DeconnexionInactivite = 'deconnexion_inactivite';
    case DeuxFacteursActivee = 'deux_facteurs_activee';
    case DeuxFacteursDesactivee = 'deux_facteurs_desactivee';
    case CompteDesactive = 'compte_desactive';
    case CompteReactive = 'compte_reactive';
    case CompteSupprime = 'compte_supprime';

    // Le back-office
    case CompteBackOfficeCree = 'compte_back_office_cree';
    case RoleModifie = 'role_modifie';
    case AccesModifies = 'acces_modifies';
    case PrincipalTransmis = 'principal_transmis';
    case ReglagesModifies = 'reglages_modifies';
    case ExportComptable = 'export_comptable';
    case OrganisationAcceptee = 'organisation_acceptee';
    case OrganisationRefusee = 'organisation_refusee';

    // Sitael
    case ExportRegistre = 'export_registre';

    public function label(): string
    {
        return match ($this) {
            self::ConnexionReussie => 'Connexion réussie',
            self::ConnexionEchouee => 'Connexion échouée',
            self::DeuxFacteursEchec => 'Code de double authentification faux',
            self::CodeSecoursUtilise => 'Code de secours utilisé',
            self::LimiteAtteinte => 'Trop de tentatives (bloqué)',
            self::RobotBloque => 'Robot bloqué (champ piège rempli)',
            self::InscriptionAdresseExistante => 'Inscription tentée avec une adresse déjà inscrite',
            self::AccesRefuse => 'Accès refusé (403)',
            self::FormulaireExpire => 'Formulaire expiré ou falsifié (419)',
            self::MotDePasseModifie => 'Mot de passe modifié',
            self::EmailModifie => 'Adresse e-mail modifiée',
            self::DeconnexionInactivite => 'Déconnecté après inactivité',
            self::DeuxFacteursActivee => 'Double authentification activée',
            self::DeuxFacteursDesactivee => 'Double authentification désactivée',
            self::CompteDesactive => 'Compte désactivé',
            self::CompteReactive => 'Compte réactivé',
            self::CompteSupprime => 'Compte supprimé',
            self::CompteBackOfficeCree => 'Compte du back-office créé',
            self::RoleModifie => 'Rôle plateforme modifié',
            self::AccesModifies => 'Accès administrateur modifiés',
            self::PrincipalTransmis => 'Rôle d\'administrateur principal transmis',
            self::ReglagesModifies => 'Réglages modifiés',
            self::ExportComptable => 'Export comptable téléchargé',
            self::OrganisationAcceptee => 'Organisation acceptée',
            self::OrganisationRefusee => 'Organisation refusée',
            self::ExportRegistre => 'Registre exporté',
        };
    }

    /** info : normal. attention : à surveiller. alerte : à vérifier. */
    public function niveau(): string
    {
        return match ($this) {
            self::ConnexionReussie, self::FormulaireExpire, self::DeuxFacteursActivee, self::DeconnexionInactivite,
            self::ExportRegistre => 'info',

            self::ConnexionEchouee, self::DeuxFacteursEchec, self::CodeSecoursUtilise,
            self::AccesRefuse, self::MotDePasseModifie, self::RobotBloque, self::InscriptionAdresseExistante, self::EmailModifie,
            self::CompteDesactive, self::CompteReactive, self::ReglagesModifies,
            self::ExportComptable, self::OrganisationAcceptee, self::OrganisationRefusee => 'attention',

            self::LimiteAtteinte, self::DeuxFacteursDesactivee, self::CompteSupprime,
            self::CompteBackOfficeCree, self::RoleModifie, self::AccesModifies,
            self::PrincipalTransmis => 'alerte',
        };
    }

    public static function couleurNiveau(string $niveau): string
    {
        return match ($niveau) {
            'alerte' => 'danger',
            'attention' => 'warning',
            default => 'gray',
        };
    }

    public static function labelNiveau(string $niveau): string
    {
        return match ($niveau) {
            'alerte' => 'Alerte',
            'attention' => 'À surveiller',
            default => 'Info',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $evenement) {
            $options[$evenement->value] = $evenement->label();
        }

        return $options;
    }
}
