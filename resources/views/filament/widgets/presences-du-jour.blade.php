<x-filament-widgets::widget>
    <div class="dpo">
        <section class="dpo-carte">
            <div class="dpo-carte-tete">
                <div>
                    <h2 class="dpo-carte-titre">Présences du jour</h2>
                    <p class="dpo-mono dpo-mut">{{ $date }}</p>
                </div>
                @if ($session)
                    <div style="display:flex;gap:8px">
                        <span class="dpo-etiquette dpo-vert">{{ $presents }} présent(s)</span>
                        <span class="dpo-etiquette dpo-orange">{{ $enAttente }} en attente</span>
                    </div>
                @endif
            </div>

            @if (! $session)
                <div class="dpo-carte-corps" style="padding-top:16px">
                    <p class="dpo-mut">Aucune de vos sessions ne se déroule aujourd'hui.</p>
                </div>
            @elseif ($inscriptions->isEmpty())
                <div class="dpo-carte-corps" style="padding-top:16px">
                    <p class="dpo-mut">Aucun inscrit dans cette session.</p>
                </div>
            @else
                <div class="dpo-table-boite">
                    <table class="dpo-table">
                        <thead>
                            <tr>
                                <th scope="col">APPRENANT</th>
                                <th scope="col">STATUT</th>
                                <th scope="col">MÉTHODE</th>
                                <th scope="col">POINTAGE</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($inscriptions as $inscription)
                                @php($presence = $inscription->presences->first())
                                <tr wire:key="inscription-{{ $inscription->id }}">
                                    <td class="dpo-nom">{{ $inscription->nom }}</td>
                                    <td>
                                        @if (! $presence)
                                            <span class="dpo-etiquette dpo-orange">en attente</span>
                                        @elseif ($presence->statut === 'present')
                                            <span class="dpo-etiquette dpo-vert">présent</span>
                                        @else
                                            <span class="dpo-etiquette" style="background:#fee2e2;color:#b91c1c">absent</span>
                                        @endif
                                    </td>
                                    <td class="dpo-mono dpo-mut">
                                        @if (! $presence)
                                            —
                                        @elseif ($presence->methode === 'code')
                                            code · {{ $presence->updated_at->format('H:i') }}
                                        @else
                                            manuel · {{ $presence->validePar?->name ?? '—' }} · {{ $presence->updated_at->format('H:i') }}
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" wire:click="marquer({{ $inscription->id }}, 'present')"
                                            @class(['dpo-btn', 'dpo-btn-petit', 'dpo-btn-pri', 'dpo-btn-actif' => $presence?->statut === 'present'])>Présent</button>
                                        <button type="button" wire:click="marquer({{ $inscription->id }}, 'absent')"
                                            @class(['dpo-btn', 'dpo-btn-petit', 'dpo-btn-danger', 'dpo-btn-actif' => $presence?->statut === 'absent'])>Absent</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="dpo-carte-pied dpo-mono dpo-mut">{{ $inscriptions->count() }} apprenant(s) · {{ $session->formation->titre }}</div>
            @endif
        </section>
    </div>
</x-filament-widgets::widget>