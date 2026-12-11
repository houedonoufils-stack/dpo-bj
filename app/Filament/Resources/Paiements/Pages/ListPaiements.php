<?php

namespace App\Filament\Resources\Paiements\Pages;

use App\Models\User;
use App\Enums\AccesAdmin;
use App\Filament\Resources\Paiements\PaiementResource;
use App\Filament\Resources\Paiements\Widgets\StatsPaiements;
use App\Support\ExportPaiements;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

/** Back-office › Clients Sitael › Paiements : la liste. */
class ListPaiements extends ListRecords
{
    protected static string $resource = PaiementResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Paiements FedaPay. Un paiement n\'est jamais modifié à la main : seul FedaPay le confirme.';
    }

    protected function getHeaderWidgets(): array
    {
        return [StatsPaiements::class];
    }

    /** Pas de bouton « Nouveau paiement » : seulement l'export pour le comptable. */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exporter')
                ->label('Exporter pour le comptable')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn () => User::connecteA(AccesAdmin::ExportComptable))
                ->modalHeading('Exporter les paiements (Excel)')
                ->modalSubmitActionLabel('Télécharger')
                ->schema([
                    DatePicker::make('du')
                        ->label('Du')
                        ->default(now()->startOfMonth())
                        ->required(),
                    DatePicker::make('au')
                        ->label('Au')
                        ->default(now())
                        ->afterOrEqual('du')
                        ->required(),
                    Toggle::make('payes_seulement')
                        ->label('Seulement les paiements réussis')
                        ->helperText('Décochez pour avoir aussi les paiements échoués, annulés ou en attente.')
                        ->default(true),
                ])
                ->action(fn (array $data) => ExportPaiements::telecharger(
                    Carbon::parse($data['du']),
                    Carbon::parse($data['au']),
                    (bool) $data['payes_seulement'],
                )),
        ];
    }
}