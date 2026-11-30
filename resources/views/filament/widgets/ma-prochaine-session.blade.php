<x-filament-widgets::widget>
    <div class="dpo">
        <div class="dpo-entete">
            <div>
                <p class="dpo-mono dpo-bleu">{{ $date }}</p>
                <h2 class="dpo-titre-page">Bonjour, {{ $prenom }}</h2>
            </div>
            @if ($enCours)
                <span class="dpo-pastille dpo-vert">● session en cours</span>
            @endif
        </div>

        @if ($session)
            <section class="dpo-hero">
                <div class="dpo-hero-infos">
                    <div class="dpo-tags">
                        <span class="dpo-tag">{{ $codeFormation }}</span>
                        @if ($session->formation->duree)
                            <span class="dpo-tag dpo-tag-gris">{{ $session->formation->duree }}</span>
                        @endif
                    </div>

                    <p class="dpo-hero-surtitre">{{ $enCours ? 'Ma session en cours' : 'Ma prochaine session' }}</p>
                    <h3 class="dpo-hero-titre">{{ $session->formation->titre }}</h3>
                    <p class="dpo-mut">
                        Du {{ $session->debut->format('d/m/Y à H:i') }} au {{ $session->fin->format('d/m/Y à H:i') }}
                        · {{ $session->inscriptions_count }} inscrit(s)
                    </p>

                    @if ($enCours)
                        <div>
                            <div class="dpo-progression-texte dpo-mono">
                                <span>jour {{ $jour }} sur {{ $totalJours }}</span>
                                <span>{{ $pourcent }} %</span>
                            </div>
                           <div class="dpo-barre"><div @style(['width: '.$pourcent.'%'])></div></div>
                        </div>
                    @endif

                    <div class="dpo-boutons">
                        @if ($session->lien_visio)
                            <a class="dpo-btn dpo-btn-pri" href="{{ $session->lien_visio }}" target="_blank" rel="noopener">Ouvrir la visio</a>
                        @endif
                        <a class="dpo-btn" href="{{ $lienFiche }}">Voir les inscrits</a>
                    </div>
                </div>

                <div class="dpo-code">
                    <p class="dpo-code-titre">Code de présence du jour</p>

                    @if (! $enCours)
                        <p class="dpo-mut dpo-petit">Le code sera disponible dès le premier jour de la session.</p>
                    @elseif ($codeDuJour && $codeDuJour->estValide())
                        <div class="dpo-code-valeur">{{ $codeAffiche }}</div>
                        <p class="dpo-mono dpo-code-expire">valable jusqu'à {{ $codeDuJour->expire_le->format('H:i') }}</p>
                        <p class="dpo-mut dpo-petit">Écrivez ce code dans la discussion de la visio. Les apprenants le saisissent dans leur espace Sitael.</p>
                    @else
                        <p class="dpo-mut dpo-petit">{{ $codeDuJour ? 'Le code du jour a expiré.' : 'Aucun code généré aujourd’hui.' }}</p>
                    @endif

                    @if ($enCours)
                        <div class="dpo-code-pied">
                            <span class="dpo-mono dpo-mut">{{ $saisis }} / {{ $session->inscriptions_count }} l'ont saisi</span>
                            <button type="button" class="dpo-btn dpo-btn-clair" wire:click="genererCode">
                                {{ $codeDuJour ? 'Nouveau code' : 'Générer le code' }}
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @else
            <section class="dpo-carte" style="padding: 20px">
                <p class="dpo-mut">Aucune session ne vous est attribuée pour le moment.</p>
            </section>
        @endif
    </div>
</x-filament-widgets::widget>