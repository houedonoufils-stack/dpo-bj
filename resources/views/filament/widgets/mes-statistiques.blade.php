<x-filament-widgets::widget>
    <div class="dpo">
        <section class="dpo-stats" aria-label="Mes statistiques">
            <div class="dpo-stat">
                <p class="dpo-stat-libelle">Sessions animées</p>
                <p class="dpo-stat-valeur">{{ $animees }}</p>
                <p class="dpo-stat-note">terminées</p>
            </div>
            <div class="dpo-stat">
                <p class="dpo-stat-libelle">Mes sessions à venir</p>
                <p class="dpo-stat-valeur">{{ $aVenir }}</p>
                <p class="dpo-stat-note">dont {{ $enCours }} en cours</p>
            </div>
            <div class="dpo-stat">
                <p class="dpo-stat-libelle">Mes inscrits</p>
                <p class="dpo-stat-valeur">{{ $inscrits }}</p>
                <p class="dpo-stat-note">toutes sessions</p>
            </div>
            <div class="dpo-stat">
                <p class="dpo-stat-libelle">Taux de présence</p>
                <p class="dpo-stat-valeur">{{ $taux === null ? '—' : $taux.' %' }}</p>
                @if ($taux !== null)
                <div class="dpo-barre" style="background:#e0f2fe;height:6px;margin-top:8px"><div @style(['width: '.$taux.'%', 'height: 6px'])></div></div>
                @else
                    <p class="dpo-stat-note">aucun pointage</p>
                @endif
            </div>
        </section>
    </div>
</x-filament-widgets::widget>