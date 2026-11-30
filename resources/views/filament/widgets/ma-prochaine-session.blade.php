<x-filament-widgets::widget>
    <x-filament::section :heading="$enCours ? 'Ma session en cours' : 'Ma prochaine session'" icon="heroicon-o-calendar-days">
        @if ($session)
            <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:center;justify-content:space-between">
                <div>
                    <p style="font-size:1.125rem;font-weight:700;margin:0">{{ $session->formation->titre }}</p>
                    <p style="margin:4px 0 0;opacity:.75">
                        Du {{ $session->debut->format('d/m/Y à H:i') }} au {{ $session->fin->format('d/m/Y à H:i') }}
                        · {{ $session->inscriptions_count }} inscrit(s)
                    </p>
                </div>

                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    @if ($session->lien_visio)
                        <x-filament::button tag="a" :href="$session->lien_visio" target="_blank" rel="noopener" icon="heroicon-o-video-camera">
                            Ouvrir la visio
                        </x-filament::button>
                    @endif

                    <x-filament::button tag="a" :href="$lienFiche" color="gray" icon="heroicon-o-users">
                        Voir les inscrits
                    </x-filament::button>
                </div>
            </div>
        @else
            <p style="margin:0;opacity:.75">Aucune session ne vous est attribuée pour le moment.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>