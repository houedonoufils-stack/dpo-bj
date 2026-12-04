<?php

namespace App\Models;

use App\Enums\BaseLegale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

/**
 * Une copie figée d'une fiche du registre, prise au moment de sa signature.
 */
class TraitementVersion extends Model
{
    /** Les champs copiés à chaque signature, avec leur nom en français. */
    public const CHAMPS = [
        'nom' => 'Nom du traitement',
        'service' => 'Service',
        'finalite' => 'Finalité',
        'base_legale' => 'Base légale',
        'personnes_concernees' => 'Personnes concernées',
        'volume' => 'Nombre approximatif',
        'categories_donnees' => 'Catégories de données',
        'donnees_sensibles' => 'Données sensibles',
        'destinataires' => 'Destinataires',
        'sous_traitants' => 'Sous-traitants',
        'duree_conservation' => 'Durée de conservation',
        'mesures_securite' => 'Mesures de sécurité',
        'transfert_hors_benin' => 'Transfert hors du Bénin',
        'transfert_details' => 'Pays et destinataire du transfert',
        'service_droits' => "Service où s'exercent les droits",
        'formalite' => 'Formalité APDP',
    ];

    protected $fillable = ['version', 'contenu', 'valide_par', 'valide_le'];

    protected function casts(): array
    {
        return [
            'contenu' => 'array',
            'version' => 'integer',
            'valide_le' => 'datetime',
        ];
    }

    public function traitement(): BelongsTo
    {
        return $this->belongsTo(Traitement::class);
    }

    public function signataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /** Le contenu actuel d'une fiche, sous la même forme qu'une version. */
    public static function contenuDe(Traitement $fiche): array
    {
        return Arr::only($fiche->attributesToArray(), array_keys(self::CHAMPS));
    }

    /**
     * Les champs qui ont changé entre deux contenus.
     *
     * @return list<array{champ: string, libelle: string, avant: string, apres: string}>
     */
    public static function differences(array $avant, array $apres): array
    {
        $changements = [];

        foreach (self::CHAMPS as $champ => $libelle) {
            $ancien = self::afficher($champ, $avant[$champ] ?? null);
            $nouveau = self::afficher($champ, $apres[$champ] ?? null);

            if ($ancien !== $nouveau) {
                $changements[] = ['champ' => $champ, 'libelle' => $libelle, 'avant' => $ancien, 'apres' => $nouveau];
            }
        }

        return $changements;
    }

    /** Une valeur rendue lisible : Oui/Non, nom de la base légale, « — » si vide. */
    public static function afficher(string $champ, mixed $valeur): string
    {
        if (is_bool($valeur) || in_array($champ, ['donnees_sensibles', 'transfert_hors_benin'], true)) {
            return $valeur ? 'Oui' : 'Non';
        }

        if ($champ === 'base_legale' && $valeur !== null && $valeur !== '') {
            $base = BaseLegale::tryFrom((string) $valeur);

            return $base && method_exists($base, 'label') ? $base->label() : (string) $valeur;
        }

        $texte = trim((string) $valeur);

        return $texte === '' ? '—' : $texte;
    }
}