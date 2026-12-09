<?php

namespace App\Http\Controllers;

use App\Enums\BaseLegale;
use App\Enums\EtapeFiche;
use App\Enums\PermissionConformite;
use App\Enums\RoleConformite;
use App\Models\EngagementConformite;
use App\Models\Tache;
use App\Models\Team;
use App\Models\Traitement;
use App\Support\AnalysesImpact;
use App\Support\CircuitValidation;
use App\Support\ExportRegistre;
use App\Support\Formalites;
use App\Support\Registre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registre des traitements (cahier des charges, section 3.1).
 * Consulter : tous les rôles de conformité. Créer : DPO et responsable.
 * Modifier : voir Registre::peutModifier().
 */
class RegistreController extends Controller
{
    /** Les filtres de la liste (les onglets de la maquette). */
    private const FILTRES = ['toutes', 'a_valider', 'a_verifier', 'chez_referent', 'mes_fiches'];

    /** La liste des fiches. */
    public function index(Request $request, Team $current_team): Response
    {
        $team = $this->organisation($request, $current_team);
        $user = $request->user();

        $filtre = in_array($request->query('filtre'), self::FILTRES, true) ? $request->query('filtre') : 'toutes';
        $toutes = $team->traitements()->with('referent')->get();

        $fiches = $toutes->filter(fn (Traitement $fiche) => match ($filtre) {
            'a_valider' => $fiche->etape === EtapeFiche::AValider,
            'a_verifier' => $fiche->etape === EtapeFiche::AVerifier,
            'chez_referent' => $fiche->confie_a !== null && $fiche->etape->chezLeReferent(),
            'mes_fiches' => $fiche->confie_a === $user->id && $fiche->etape->chezLeReferent(),
            default => true,
        });

        $petiteStructure = in_array($team->taille, ['1-10', '11-50'], true);

        return Inertia::render('registre/index', [
            'team' => ['name' => $team->name, 'slug' => $team->slug],
            'filtre' => $filtre,
            'peutCreer' => Registre::peutCreer($user, $team),
            'peutExporter' => ExportRegistre::peutExporter($user, $team),
            'compteurs' => [
                'total' => $toutes->count(),
                'validees' => $toutes->where('etape', EtapeFiche::Validee)->count(),
                'aValider' => $toutes->where('etape', EtapeFiche::AValider)->count(),
                'aVerifier' => $toutes->where('etape', EtapeFiche::AVerifier)->count(),
                'chezReferent' => $toutes->filter(fn (Traitement $f) => $f->confie_a !== null && $f->etape->chezLeReferent())->count(),
                'mesFiches' => $toutes->filter(fn (Traitement $f) => $f->confie_a === $user->id && $f->etape->chezLeReferent())->count(),
                'completude' => $toutes->isEmpty() ? 0 : (int) round($toutes->avg(fn (Traitement $f) => Registre::completude($f))),
            ],
            // Dispense du registre pour les petites structures, sauf données sensibles (art. 435)
            'dispense' => $petiteStructure
                ? ($toutes->contains('donnees_sensibles', true) ? 'sauf_sensibles' : 'possible')
                : null,
            'fiches' => $fiches->values()->map(fn (Traitement $fiche) => [
                'id' => $fiche->id,
                'nom' => $fiche->nom,
                'service' => $fiche->service,
                'referent' => $fiche->referent?->name,
                'formalite' => $fiche->formalite,
                'etape' => $fiche->etape->value,
                'etapeLabel' => $fiche->etape->label(),
                'completude' => Registre::completude($fiche),
            ])->all(),
        ]);
    }

    /** « + Nouvelle fiche » : une fiche vide, en brouillon. */
    public function store(Request $request, Team $current_team): RedirectResponse
    {
        $team = $this->organisation($request, $current_team);
        abort_unless(Registre::peutCreer($request->user(), $team), 403);

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
        ], ['nom.required' => 'Donnez un nom au traitement.']);

        $fiche = $team->traitements()->create([
            'nom' => $valide['nom'],
            'etape' => EtapeFiche::Brouillon,
            'cree_par' => $request->user()->id,
        ]);

        return to_route('registre.fiche', ['current_team' => $team->slug, 'traitement' => $fiche->id]);
    }

    /** Une fiche. */
    public function show(Request $request, Team $current_team, Traitement $traitement): Response
    {
        $team = $this->organisation($request, $current_team);
        $fiche = $this->ficheDe($team, $traitement);
        $user = $request->user();

        // L'état de la fiche face à l'APDP (cahier §3.2)
        $dossier = $fiche->formalites()->where('statut', '!=', 'refuse')->first();
        $etatApdp = Formalites::statutFiche($fiche);

        return Inertia::render('registre/fiche', [
            'team' => ['name' => $team->name, 'slug' => $team->slug],
            'fiche' => [
                ...$fiche->only([
                    'id', 'nom', 'service', 'finalite', 'personnes_concernees', 'volume',
                    'categories_donnees', 'donnees_sensibles', 'destinataires', 'sous_traitants',
                    'duree_conservation', 'mesures_securite', 'transfert_hors_benin',
                    'transfert_details', 'service_droits', 'formalite', 'confie_a', 'version',
                ]),
                'base_legale' => $fiche->base_legale?->value,
                'etape' => $fiche->etape->value,
                'etapeLabel' => $fiche->etape->label(),
                'referent' => $fiche->referent?->name,
            ],
            'completude' => Registre::completude($fiche),
            'controles' => Registre::controles($fiche),
            'peutModifier' => Registre::peutModifier($user, $fiche),
            'peutConfier' => Registre::peutCreer($user, $team),
            'basesLegales' => BaseLegale::options(),

            // Les référents de l'organisation, pour « Confier à »
            'referents' => $team->members()
                ->wherePivot('role_conformite', RoleConformite::Referent->value)
                ->get()
                ->map(fn ($membre) => ['id' => $membre->id, 'name' => $membre->name])
                ->all(),

            // Le circuit de validation (cahier §3.1)
            'circuit' => [
                'actions' => collect(CircuitValidation::actionsPossibles($user, $fiche))
                    ->map(fn ($cle) => ['cle' => $cle, 'titre' => CircuitValidation::BOUTONS[$cle]])
                    ->values(),
                'champsManquants' => CircuitValidation::champsManquants($fiche),
                'aUnDpo' => CircuitValidation::aUnDpo($team),
                'typesModification' => collect(EngagementConformite::TYPES)
                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                    ->values(),
                'historique' => $fiche->evenements()->with('auteur:id,name')->get()->map(fn ($e) => [
                    'id' => $e->id,
                    'libelle' => $e->libelle(),
                    'auteur' => $e->auteur?->name ?? 'Compte supprimé',
                    'date' => $e->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i'),
                    'commentaire' => $e->commentaire,
                    'version' => $e->version,
                ]),
            ],

            // Les engagements après une modification substantielle
            'engagements' => $fiche->engagements()->get()->map(function ($e) {
                $tache = Tache::where('engagement_id', $e->id)->with('responsable:id,name')->first();

                return [
                    'id' => $e->id,
                    'type' => $e->libelleType(),
                    'motif' => $e->motif,
                    'versions' => "v{$e->version_avant} → v{$e->version_apres}",
                    'statut' => $e->libelleStatut(),
                    'brouillon' => $e->statut === 'brouillon',
                    'changements' => $e->changements,
                    'tache' => $tache ? [
                        'responsable' => $tache->responsable?->name ?? 'Personne',
                        'echeance' => $tache->echeance?->format('d/m/Y'),
                        'enRetard' => $tache->estEnRetard(),
                        'terminee' => $tache->statut === 'terminee',
                    ] : null,
                ];
            }),

            // L'état face à l'APDP : en règle, non autorisé ou en attente de récépissé
            'formalite' => $etatApdp === null ? null : [
                ...$etatApdp,
                'dossier' => $dossier ? [
                    'id' => $dossier->id,
                    'statut' => Formalites::ETAPES[$dossier->statut],
                    'lien' => "/{$team->slug}/formalites/{$dossier->id}",
                ] : null,
            ],

            // L'analyse d'impact de la fiche (cahier §3.8), si l'offre comprend le module
            'analyseImpact' => $this->analyseImpact($team, $fiche),
        ]);
    }

    /** Enregistrer la fiche. */
    public function update(Request $request, Team $current_team, Traitement $traitement): RedirectResponse
    {
        $team = $this->organisation($request, $current_team);
        $fiche = $this->ficheDe($team, $traitement);
        $user = $request->user();

        abort_unless(Registre::peutModifier($user, $fiche), 403);
        abort_if(
            in_array($fiche->etape, [EtapeFiche::AValider, EtapeFiche::Validee], true),
            422,
            'Cette fiche est en validation ou déjà validée. Utilisez « Modifier (nouvelle version) » ou demandez qu\'elle vous soit renvoyée.'
        );

        $texte = ['nullable', 'string', 'max:2000'];

        $valide = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'service' => ['nullable', 'string', 'max:255'],
            'finalite' => $texte,
            'base_legale' => ['nullable', Rule::enum(BaseLegale::class)],
            'personnes_concernees' => ['nullable', 'string', 'max:255'],
            'volume' => ['nullable', 'string', 'max:255'],
            'categories_donnees' => $texte,
            'donnees_sensibles' => ['boolean'],
            'destinataires' => $texte,
            'sous_traitants' => $texte,
            'duree_conservation' => ['nullable', 'string', 'max:255'],
            'mesures_securite' => $texte,
            'transfert_hors_benin' => ['boolean'],
            'transfert_details' => ['nullable', 'string', 'max:255'],
            'service_droits' => ['nullable', 'string', 'max:255'],
        ]);

        // Confier la fiche : DPO et responsable seulement, et seulement à un référent de l'organisation
        if (Registre::peutCreer($user, $team) && $request->has('confie_a')) {
            $referents = $team->members()
                ->wherePivot('role_conformite', RoleConformite::Referent->value)
                ->pluck('users.id')
                ->all();

            $request->validate(['confie_a' => ['nullable', Rule::in($referents)]], [
                'confie_a.in' => 'Choisissez un référent de l\'organisation.',
            ]);

            $valide['confie_a'] = $request->input('confie_a') ?: null;
        }

        $fiche->update($valide);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fiche enregistrée.']);

        return to_route('registre.fiche', ['current_team' => $team->slug, 'traitement' => $fiche->id]);
    }

    /**
     * L'état de l'analyse d'impact d'une fiche (cahier §3.8 et §3.1 « AIPD requise mais absente »).
     * Null si l'offre ne comprend pas le module « Audit et analyse d'impact ».
     *
     * @return array{manquante: bool, statut: ?string, aReexaminer: bool, lien: string}|null
     */
    private function analyseImpact(Team $team, Traitement $fiche): ?array
    {
        if (! AnalysesImpact::moduleActif($team)) {
            return null;
        }

        $derniere = $fiche->aipds()->first();

        return [
            'manquante' => AnalysesImpact::manquantePour($fiche),
            'statut' => $derniere?->statut,
            'aReexaminer' => $derniere ? AnalysesImpact::aReexaminer($derniere->setRelation('traitement', $fiche)) : false,
            'lien' => $derniere ? "/{$team->slug}/analyses-impact/{$derniere->id}" : "/{$team->slug}/analyses-impact",
        ];
    }

    /** Une vraie organisation, et un membre qui a le droit de consulter. */
    private function organisation(Request $request, Team $team): Team
    {
        abort_if($team->is_personal, 404);
        abort_unless($request->user()->aPermissionConformite($team, PermissionConformite::Consulter), 403);

        return $team;
    }

    /** La fiche doit appartenir à cette organisation. */
    private function ficheDe(Team $team, Traitement $fiche): Traitement
    {
        abort_unless($fiche->team_id === $team->id, 404);

        return $fiche;
    }
}