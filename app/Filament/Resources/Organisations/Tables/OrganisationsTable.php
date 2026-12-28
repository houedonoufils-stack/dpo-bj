<?php

namespace App\Filament\Resources\Organisations\Tables;

use App\Enums\StatutValidation;
use App\Models\Team;
use App\Support\IndicateursPlateforme;
use App\Support\Tarifs;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Le tableau des organisations clientes : informations de compte et NOMBRES seulement.
 */
class OrganisationsTable
{
    /** La situation de chaque organisation, calculée une seule fois par affichage. */
    private static array $situations = [];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['traitements', 'formalites']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Organisation')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->description(fn (Team $record) => 'créée le '.$record->created_at?->format('d/m/Y')),

                TextColumn::make('validation')
                    ->label('Vérification')
                    ->badge()
                    ->formatStateUsing(fn (StatutValidation $state) => $state->label())
                    ->color(fn (StatutValidation $state) => $state->couleur())
                    ->sortable(),

                TextColumn::make('secteur')
                    ->label('Secteur')
                    ->formatStateUsing(fn (?string $state) => config("onboarding.secteurs.{$state}", $state))
                    ->placeholder('—'),

                TextColumn::make('taille')
                    ->label('Taille')
                    ->formatStateUsing(fn (?string $state) => config("onboarding.tailles.{$state}", $state))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('offre')
                    ->label('Offre')
                    ->state(fn (Team $record) => $record->abonnementActif()?->nomOffre())
                    ->placeholder('—'),

                TextColumn::make('situation')
                    ->label('Situation')
                    ->state(fn (Team $record) => self::situation($record)['libelle'])
                    ->badge()
                    ->color(fn (Team $record) => self::situation($record)['couleur']),

                TextColumn::make('jusquau')
                    ->label('Jusqu\'au')
                    ->state(fn (Team $record) => self::situation($record)['jusquau']?->format('d/m/Y'))
                    ->placeholder('—'),

                TextColumn::make('utilisateurs')
                    ->label('Utilisateurs')
                    ->state(fn (Team $record) => $record->utilisateursComptes().' / '.$record->maxUtilisateurs()),

                TextColumn::make('traitements_count')
                    ->label('Fiches')
                    ->sortable(),

                TextColumn::make('formalites_count')
                    ->label('Dossiers APDP')
                    ->sortable(),
            ])
            ->filters([
                // Les organisations créées dans Sitael attendent l'accord de l'équipe dpo.bj (décision du boss, 22/12)
                SelectFilter::make('validation')
                    ->label('Vérification')
                    ->options(StatutValidation::options()),

                SelectFilter::make('situation')
                    ->label('Situation')
                    ->options([
                        'actif' => 'Abonnement actif',
                        'essai' => 'En essai (anciennes organisations)',
                        'sans_offre' => 'Sans offre ou expiré',
                    ])
                    ->query(fn (Builder $query, array $data) => self::filtrerSituation($query, $data['value'] ?? null)),

                SelectFilter::make('offre')
                    ->label('Offre')
                    ->options(collect(Tarifs::offres())->pluck('nom', 'slug')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('abonnements', fn ($q) => IndicateursPlateforme::actifs($q, now())->where('offre', $data['value']))
                        : $query),

                SelectFilter::make('secteur')
                    ->label('Secteur')
                    ->options(config('onboarding.secteurs')),

                SelectFilter::make('taille')
                    ->label('Taille')
                    ->options(config('onboarding.tailles')),
            ])
            ->recordActions([
                ViewAction::make()->label('Voir'),
            ])
            ->emptyStateHeading('Aucune organisation')
            ->emptyStateDescription('Les organisations créées dans Sitael apparaîtront ici.');
    }

    /** @return array{libelle: string, couleur: string, jusquau: \Carbon\CarbonInterface|null} */
    private static function situation(Team $team): array
    {
        return self::$situations[$team->id] ??= IndicateursPlateforme::situation($team);
    }

    private static function filtrerSituation(Builder $query, ?string $valeur): Builder
    {
        $actifs = fn ($q) => IndicateursPlateforme::actifs($q, now());

        return match ($valeur) {
            'actif' => $query->whereHas('abonnements', $actifs),
            'essai' => $query->where('essai_jusqu_au', '>=', now())->whereDoesntHave('abonnements', $actifs),
            'sans_offre' => $query
                ->where(fn ($q) => $q->whereNull('essai_jusqu_au')->orWhere('essai_jusqu_au', '<', now()))
                ->whereDoesntHave('abonnements', $actifs),
            default => $query,
        };
    }
}