<x-filament-widgets::widget>
    <div class="dpo dpo-colonne">
        {{-- Notifications --}}
        <section class="dpo-carte">
            <div class="dpo-carte-tete">
                <h2 class="dpo-carte-titre">
                    Notifications
                    @if ($nonLues > 0)
                        <span class="dpo-etiquette dpo-orange" style="vertical-align:middle">{{ $nonLues }} non lue(s)</span>
                    @endif
                </h2>
                @if ($nonLues > 0)
                    <button type="button" class="dpo-lien" wire:click="toutMarquerCommeLu">Tout marquer comme lu</button>
                @endif
            </div>
            <div class="dpo-carte-corps">
                @forelse ($notifications as $notification)
                    <div wire:key="notif-{{ $notification->id }}" @class(['dpo-liste-item', 'dpo-lu' => $notification->read_at])>
                        <span @class(['dpo-point', 'dpo-point-non-lu' => ! $notification->read_at])></span>
                        <div style="min-width:0">
                            <p class="dpo-liste-titre">{{ $notification->data['title'] ?? 'Notification' }}</p>
                            @if (! empty($notification->data['body']))
                                <p class="dpo-mut dpo-petit">{{ $notification->data['body'] }}</p>
                            @endif
                            <p class="dpo-mono dpo-mut" style="font-size:11px;margin-top:2px">{{ $notification->created_at->locale('fr')->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="dpo-mut" style="padding-top:10px">Aucune notification pour le moment.</p>
                @endforelse
            </div>
        </section>

        {{-- Prochaines sessions --}}
        <section class="dpo-carte">
            <div class="dpo-carte-tete">
                <h2 class="dpo-carte-titre">Mes prochaines sessions</h2>
            </div>
            <div class="dpo-carte-corps">
                @forelse ($prochaines as $session)
                    <div class="dpo-liste-item" wire:key="prochaine-{{ $session->id }}">
                        <div class="dpo-date-tuile">
                            <b>{{ $session->debut->format('d') }}</b>
                            <span>{{ $session->debut->locale('fr')->translatedFormat('M') }}</span>
                        </div>
                        <div style="min-width:0">
                            <p class="dpo-liste-titre">{{ $session->formation->titre }}</p>
                            <p class="dpo-mut dpo-petit">{{ strtoupper($session->formation->slug) }} · {{ $session->inscriptions_count }} inscrit(s)</p>
                        </div>
                    </div>
                @empty
                    <p class="dpo-mut" style="padding-top:10px">Aucune autre session programmée.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-filament-widgets::widget>