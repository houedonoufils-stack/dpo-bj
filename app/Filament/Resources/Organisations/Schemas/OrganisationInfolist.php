<?php

namespace App\Filament\Resources\Organisations\Schemas;

use App\Enums\StatutPaiement;
use App\Enums\StatutValidation;
use App\Models\User;
use App\Models\Team;
use App\Support\IndicateursPlateforme;
use App\Support\Tarifs;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * La fiche d'une organisation dans le back-office.
 * Informations de compte et NOMBRES : jamais le contenu des fiches, dossiers, violations ou AIPD.
 */
class OrganisationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Décision du boss (22/12) : chaque nouvelle organisation est vérifiée par l'équipe dpo.bj
                Section::make('Vérification par l\'équipe dpo.bj')
                    ->description('Acceptée, l\'organisation peut choisir son offre et la payer. Boutons en haut à droite.')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('validation')
                            ->label('Vérification')
                            ->badge()
                            ->formatStateUsing(fn (StatutValidation $state) => $state->label())
                            ->color(fn (StatutValidation $state) => $state->couleur()),
                        TextEntry::make('validee_le')
                            ->label('Décision le')
                            ->dateTime('d/m/Y à H:i')
                            ->placeholder('Pas encore de décision'),
                        TextEntry::make('validee_par')
                            ->label('Par')
                            ->formatStateUsing(fn (?int $state) => $state ? User::find($state)?->name : null)
                            ->placeholder('—'),
                        TextEntry::make('motif_refus')
                            ->label('Raison du refus')
                            ->visible(fn (Team $record) => $record->validation === StatutValidation::Refusee)
                            ->columnSpanFull(),
                    ]),

                Section::make('Situation')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('situation')
                            ->label('Situation')
                            ->state(fn (Team $record) => IndicateursPlateforme::situation($record)['libelle'])
                            ->badge()
                            ->color(fn (Team $record) => IndicateursPlateforme::situation($record)['couleur']),
                        TextEntry::make('offre')
                            ->label('Offre')
                            ->state(fn (Team $record) => $record->abonnementActif()?->nomOffre())
                            ->placeholder('Aucune offre payée'),
                        TextEntry::make('jusquau')
                            ->label('Jusqu\'au')
                            ->state(fn (Team $record) => IndicateursPlateforme::situation($record)['jusquau']?->format('d/m/Y'))
                            ->placeholder('—'),
                    ]),

                Section::make('Le compte')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Nom'),
                        TextEntry::make('secteur')
                            ->label('Secteur')
                            ->formatStateUsing(fn (?string $state) => config("onboarding.secteurs.{$state}", $state))
                            ->placeholder('Non renseigné'),
                        TextEntry::make('taille')
                            ->label('Taille')
                            ->formatStateUsing(fn (?string $state) => config("onboarding.tailles.{$state}", $state))
                            ->placeholder('Non renseignée'),
                        TextEntry::make('statut')
                            ->label('Statut')
                            ->formatStateUsing(fn (?string $state) => config("onboarding.statuts.{$state}", $state))
                            ->placeholder('Non renseigné'),
                        TextEntry::make('implantation')
                            ->label('Établie au Bénin')
                            ->formatStateUsing(fn (?string $state) => config("onboarding.implantations.{$state}", $state))
                            ->placeholder('Non renseigné'),
                        TextEntry::make('dpo_designe')
                            ->label('DPO désigné')
                            ->formatStateUsing(fn (?string $state) => config("onboarding.dpo.{$state}", $state))
                            ->placeholder('Non renseigné'),
                        TextEntry::make('created_at')->label('Créée le')->date('d/m/Y'),
                        TextEntry::make('essai_jusqu_au')->label('Fin de l\'essai')->date('d/m/Y')->placeholder('—'),
                        TextEntry::make('onboarding_termine_le')
                            ->label('Onboarding terminé le')
                            ->date('d/m/Y')
                            ->placeholder('Pas encore terminé'),
                    ]),

                Section::make('Le titulaire du compte')
                    ->description('Pour contacter l\'organisation (support, relance, facturation).')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('titulaire_nom')
                            ->label('Nom')
                            ->state(fn (Team $record) => $record->owner()?->name)
                            ->placeholder('—'),
                        TextEntry::make('titulaire_email')
                            ->label('E-mail')
                            ->state(fn (Team $record) => $record->owner()?->email)
                            ->copyable()
                            ->placeholder('—'),
                    ]),

                Section::make('Abonnement et limites')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('utilisateurs')
                            ->label('Utilisateurs')
                            ->state(fn (Team $record) => $record->utilisateursComptes().' / '.$record->maxUtilisateurs().' (le DPO n\'est pas compté)'),
                        TextEntry::make('formulaires')
                            ->label('Formulaires APDP cette année')
                            ->state(fn (Team $record) => $record->formulairesUtilises().' / '.($record->maxFormulaires() ?? 'sans limite')),
                        TextEntry::make('paiements')
                            ->label('Paiements réussis')
                            ->state(function (Team $record) {
                                $payes = $record->paiements()->where('statut', StatutPaiement::Paye->value);
                                $nombre = (clone $payes)->count();

                                return $nombre.' · '.Tarifs::format((int) (clone $payes)->sum('montant_ttc'));
                            }),
                    ]),

                Section::make('L\'activité, en nombres')
                    ->description('Nombres seulement : le contenu reste dans l\'espace du client.')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('nb_membres')
                            ->label('Membres')
                            ->state(fn (Team $record) => $record->members()->count()),
                        TextEntry::make('nb_fiches')
                            ->label('Fiches du registre')
                            ->state(fn (Team $record) => $record->traitements()->count()),
                        TextEntry::make('nb_dossiers')
                            ->label('Dossiers APDP')
                            ->state(fn (Team $record) => sprintf(
                                '%d créés · %d déposés · %d avec décision',
                                $record->formalites()->count(),
                                $record->formalites()->whereNotNull('depose_le')->count(),
                                $record->formalites()->whereNotNull('decision_le')->count(),
                            )),
                        TextEntry::make('nb_violations')
                            ->label('Violations en cours')
                            ->state(fn (Team $record) => $record->violations()->whereNull('cloturee_le')->count())
                            ->badge()
                            ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                        TextEntry::make('nb_formes')
                            ->label('Personnes formées (lignes)')
                            ->state(fn (Team $record) => $record->sensibilisations()->count()),
                    ]),
            ]);
    }
}