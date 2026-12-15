@extends('layouts.site')

@section('title', 'Conformité au Livre V du Code du numérique')

@push('head')
    {{-- La 1re photo du diaporama est chargée tout de suite (meilleure note Performance) --}}
    <link rel="preload" as="image" fetchpriority="high"
          imagesrcset="{{ asset('images/accueil/diapo-1-700.webp') }} 700w, {{ asset('images/accueil/diapo-1.webp') }} 1200w"
          imagesizes="(max-width: 900px) 92vw, 580px">
@endpush

@section('content')

    {{-- 1. Accroche : texte court + diaporama de 5 photos (bleu ciel avec quadrillage) --}}
    <section class="band hero hero-accueil">
        <div class="wrap grid g2" style="align-items:center">
            <div>
                <span class="tag t-warn">Livre V du Code du numérique du Bénin</span>
                <h1 style="margin-top:14px">Votre conformité aux données personnelles, <span class="accent">de bout en bout</span></h1>
                <p class="lead">Un outil, des experts et des formations pour respecter le Livre V et vos formalités APDP.</p>
                <div class="row">
                    <a class="btn hot" href="{{ route('site.diagnostic') }}">Faire le diagnostic gratuit</a>
                    <a class="btn" href="{{ route('site.contact') }}">Demander une démo</a>
                </div>
                <ul class="atouts">
                    <li>10 questions, 5 minutes</li>
                    <li>Essai gratuit de {{ config('tarifs.essai_jours') }} jours</li>
                    <li>Paiement Mobile Money</li>
                </ul>
            </div>

            <div class="diapo-zone">
                <div class="deco deco-or" aria-hidden="true"></div>
                <div class="deco deco-bleu" aria-hidden="true"></div>

                {{-- Défilement en CSS seul (pas de JavaScript) ; il s'arrête au survol
                     et ne tourne pas si le visiteur a désactivé les animations --}}
                <div class="diapo" role="img" aria-label="Photos d'équipes au travail, en réunion et en formation">
                    @foreach ($diaporama as $photo)
                        <img src="{{ asset('images/accueil/'.$photo.'.webp') }}"
                             srcset="{{ asset('images/accueil/'.$photo.'-700.webp') }} 700w, {{ asset('images/accueil/'.$photo.'.webp') }} 1200w"
                             sizes="(max-width: 900px) 92vw, 580px"
                             width="1200" height="960" alt=""
                             @if ($loop->first) fetchpriority="high" @else loading="lazy" fetchpriority="low" decoding="async" @endif>
                    @endforeach
                    <div class="points" aria-hidden="true">
                        @foreach ($diaporama as $photo)<i></i>@endforeach
                    </div>
                </div>

                <div class="badge-registre">
                    <span class="badge-picto" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <span><b>Registre à jour</b><br><span class="small mut">Formalités APDP suivies</span></span>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Nos trois réponses, en photos --}}
    <section class="band">
        <div class="wrap">
            <p class="surtitre">Nos trois réponses</p>
            <h2>Un outil, des experts, des formations</h2>
            <div class="grid g3" style="margin-top:28px">
                @foreach ($reponses as $reponse)
                    <a class="card carte-photo" href="{{ route($reponse['route']) }}">
                        <div class="carte-image">
                            <img src="{{ asset('images/accueil/'.$reponse['image'].'.webp') }}" alt="{{ $reponse['alt'] }}"
                                 width="800" height="500" loading="lazy" @if ($reponse['image'] === 'sitael') class="haut-gauche" @endif>
                        </div>
                        <div class="carte-texte">
                            <h3>{{ $reponse['titre'] }}</h3>
                            <p class="mut">{{ $reponse['texte'] }}</p>
                            <span class="lien">{{ $reponse['lien'] }} →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Qui est concerné ? Un pictogramme et une ligne par public --}}
    <section class="band fond-ciel">
        <div class="wrap">
            <h2 style="text-align:center">Qui est concerné ?</h2>
            <div class="grid g4 concernes" style="margin-top:28px">
                @foreach ($concernes as $concerne)
                    <div>
                        <span class="picto" aria-hidden="true">
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                @switch($concerne['picto'])
                                    @case('entreprise')<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/>@break
                                    @case('association')<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M15 15c2.8 0 5 2.2 5 5"/>@break
                                    @case('public')<path d="M3 10h18"/><path d="m12 3 9 5H3z"/><path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/><path d="M3 21h18"/>@break
                                    @default<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>
                                @endswitch
                            </svg>
                        </span>
                        <h3>{{ $concerne['titre'] }}</h3>
                        <p class="mut small">{{ $concerne['texte'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Cas fréquent : la vidéosurveillance (photo + 2 lignes) --}}
    <section class="band">
        <div class="wrap grid g2" style="align-items:center;gap:48px">
            <img class="photo-ombre" src="{{ asset('images/accueil/camera.webp') }}" alt="Deux caméras de surveillance fixées sur un poteau"
                 width="1000" height="750" loading="lazy">
            <div>
                <p class="surtitre" style="color:var(--ort)">Cas fréquent</p>
                <h2>Vous avez des caméras de surveillance ?</h2>
                <p class="mut" style="font-size:17px">
                    Une formalité auprès de l'APDP est obligatoire avant la mise en service (décret n° 2017-077).
                </p>
                <a class="btn pri" href="{{ route('site.diagnostic') }}">Vérifier ma situation</a>
            </div>
        </div>
    </section>

    {{-- 5. Les sanctions : 3 chiffres sur fond bleu nuit --}}
    <section class="band bande-sanctions">
        <div class="wrap">
            <h2>Ce que prévoit le Code en cas de manquement</h2>
            <div class="grid g3" style="margin-top:22px">
                @foreach ($sanctions as $sanction)
                    <div class="sanction">
                        <div class="montant">{{ $sanction['montant'] }}</div>
                        <p>{{ $sanction['texte'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Tarifs (annuel uniquement, décision du boss) et diagnostic --}}
    <section class="band">
        <div class="wrap grid g2">
            <div class="card bandeau-tarifs">
                <div>
                    <span class="tag t-warn">Annuel · {{ config('tarifs.remise_annuelle_mois') }} mois offerts</span>
                    <h2 class="h3" style="margin-top:12px">
                        Sitael à partir de {{ number_format($prixMinimum, 0, ',', ' ') }} FCFA HT par an
                    </h2>
                    <p class="mut">Essai gratuit de {{ config('tarifs.essai_jours') }} jours, sans moyen de paiement.</p>
                </div>
                <a class="btn pri" href="{{ route('site.tarifs') }}">Voir les tarifs</a>
            </div>
            <div class="card carte-diagnostic">
                <div>
                    <h2 class="h3">Où en êtes-vous ?</h2>
                    <p>10 questions pour connaître vos formalités et savoir si un DPO est obligatoire.</p>
                </div>
                <a class="btn hot" href="{{ route('site.diagnostic') }}">Commencer le diagnostic</a>
            </div>
        </div>
    </section>

    {{-- 7. « Ils nous font confiance » : masqué jusqu'aux premières références réelles --}}

    {{-- 8. FAQ (repliée : on ne voit que les questions) --}}
    <section class="band fond-ciel">
        <div class="wrap faq">
            <div>
                <h2>Questions fréquentes</h2>
                <p class="mut">
                    Les réponses s'appuient sur la loi n° 2017-20 du 20 avril 2018 portant Code du numérique,
                    modifiée par la loi n° 2020-35. Elles ne remplacent pas un avis juridique.
                </p>
            </div>
            <div>
                @foreach ($faq as $item)
                    <details>
                        <summary>{{ $item['question'] }}</summary>
                        <p>{{ $item['reponse'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

@endsection
