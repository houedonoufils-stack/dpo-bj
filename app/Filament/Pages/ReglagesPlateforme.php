<?php

namespace App\Filament\Pages;

use App\Enums\AccesAdmin;
use App\Filament\Pages\Widgets\HistoriqueReglages;
use App\Models\Reglage;
use App\Models\User;
use App\Support\Reglages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Back-office › Paramètres › Réglages : ce qui peut changer sans toucher au code.
 * Jamais de secret ici (clés, mots de passe, mode recette : .env).
 */
class ReglagesPlateforme extends Page
{
    protected string $view = 'filament.pages.reglages-plateforme';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Réglages';

    protected static ?string $title = 'Réglages de la plateforme';

    protected static ?string $slug = 'reglages';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Les titres et explications des 3 parties de la page. */
    private const GROUPES = [
        'objectifs' => ['1. Objectifs du tableau de bord', 'Les cibles du cahier des charges. Elles servent seulement à colorer les barres du tableau de bord.', 3],
        'alertes' => ['2. Seuils d\'alerte du back-office', 'Quand une ligne passe en orange.', 3],
        'emails' => ['3. Adresse qui reçoit les nouvelles demandes de contact', 'Seulement l\'alerte interne « nouvelle demande n° … ». Les adresses affichées sur le site public ne changent pas ici.', 1],
    ];

    public static function canAccess(): bool
    {
        return User::connecteA(AccesAdmin::Reglages);
    }

    public function getSubheading(): ?string
    {
        return 'Chaque changement garde qui l\'a fait, quand, l\'ancienne et la nouvelle valeur.';
    }

    public function mount(): void
    {
        $this->form->fill(self::valeursActuelles());
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (self::GROUPES as $groupe => [$titre, $explication, $colonnes]) {
            $champs = [];

            foreach (Reglages::definitions() as $cle => $definition) {
                if ($definition['groupe'] !== $groupe) {
                    continue;
                }

                $champ = TextInput::make($cle)
                    ->label($definition['libelle'])
                    ->required()
                    ->helperText(self::aide($cle, $definition));

                if ($definition['type'] === 'email') {
                    $champ->email()->maxLength(190);
                } else {
                    $champ->integer()->minValue($definition['min'])->maxValue($definition['max']);
                }

                if (Reglages::estModifie($cle)) {
                    $champ->hint('modifié')->hintColor('warning');
                }

                $champs[] = $champ;
            }

            $sections[] = Section::make($titre)->description($explication)->columns($colonnes)->schema($champs);
        }

        return $schema->components($sections)->statePath('data');
    }

    /** Bouton « Enregistrer les réglages » (dans la vue). */
    public function enregistrer(): void
    {
        $changements = Reglages::enregistrer(Arr::dot($this->form->getState()), Auth::user());

        Notification::make()
            ->title($changements === 0 ? 'Aucun changement' : $changements.' réglage(s) enregistré(s)')
            ->success()
            ->send();

        // On recharge la page : les marques « modifié » et l'historique se mettent à jour
        $this->redirect(static::getUrl());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('defauts')
                ->label('Remettre les valeurs par défaut')
                ->color('gray')
                ->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn () => Reglage::query()->exists())
                ->requiresConfirmation()
                ->modalHeading('Remettre toutes les valeurs par défaut ?')
                ->modalDescription('Chaque réglage modifié reprend sa valeur d\'origine. Le changement est noté dans l\'historique.')
                ->action(function (): void {
                    $n = Reglages::remettreParDefaut(Auth::user());

                    Notification::make()->title($n.' réglage(s) remis par défaut')->success()->send();

                    $this->redirect(static::getUrl());
                }),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [HistoriqueReglages::class];
    } 

    /** Les valeurs utilisées aujourd'hui, pour remplir le formulaire. */
    private static function valeursActuelles(): array
    {
        $valeurs = [];

        foreach (array_keys(Reglages::definitions()) as $cle) {
            $valeurs[$cle] = Reglages::get($cle);
        }

        return Arr::undot($valeurs);
    }

    /** « Par défaut : 80 · entre 0 et 100 · … » */
    private static function aide(string $cle, array $definition): string
    {
        $morceaux = ['Par défaut : '.Reglages::defaut($cle)];

        if (isset($definition['min'], $definition['max'])) {
            $morceaux[] = 'entre '.$definition['min'].' et '.$definition['max'];
        }

        if (isset($definition['aide'])) {
            $morceaux[] = $definition['aide'];
        }

        return implode(' · ', $morceaux);
    }
}