<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Conformité au Livre V') · dpo.bj</title>
    <meta name="description" content="@yield('description', 'Déclarez, faites autoriser et prouvez votre conformité au Livre V du Code du numérique du Bénin.')">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    @stack('head')
</head>
<body>

    {{-- Bandeau obligatoire (section 4.5 du cahier des charges), remis à la demande du boss (28/12) --}}
    <div class="notice">
        dpo.bj est un service privé, sans lien avec l'Autorité de protection des données personnelles (APDP).
    </div>

    {{-- En-tête et menu --}}
    <header class="top">
        <div class="wrap">
            <a class="logo" href="{{ route('home') }}" aria-label="dpo.bj, retour à l'accueil">
                <img src="{{ asset('images/logo-dpo.png') }}" alt="dpo.bj – Data Protection Officer" width="64" height="76">
            </a>

            {{-- Bouton ☰ : visible seulement sur téléphone et tablette --}}
            <button type="button" class="burger" aria-expanded="false" aria-controls="menu-principal" aria-label="Ouvrir le menu">
                <span></span><span></span><span></span>
            </button>

            {{-- Tout ce qui se range derrière le bouton ☰ --}}
            <div class="menu-panneau" id="menu-principal">
                <nav class="main" aria-label="Menu principal">
                    <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Accueil</a>
                    <a href="{{ route('site.outil') }}" @class(['on' => request()->routeIs('site.outil')])>Outil</a>
                    <a href="{{ route('site.tarifs') }}" @class(['on' => request()->routeIs('site.tarifs')])>Tarifs</a>
                    <a href="{{ route('site.services') }}" @class(['on' => request()->routeIs('site.services')])>Services</a>
                    
                    <a href="{{ route('site.quiz') }}" @class(['on' => request()->routeIs('site.quiz')])>Quiz</a>
                    <a href="{{ route('site.contact') }}" @class(['on' => request()->routeIs('site.contact')])>Contact</a>
                </nav>

                <div class="actions">
                    <a class="btn hot" href="{{ route('site.diagnostic') }}">Diagnostic gratuit</a>
                    <a class="btn pri" href="{{ route('login') }}">Se connecter à Sitael</a>
                </div>
            </div>
        </div>
    </header>

    {{-- Contenu propre à chaque page --}}
    <main>
        @yield('content')
    </main>

    {{-- Pied de page (section 4.1 du cahier des charges) : Produit · Ressources · Légal · Contact,
         puis l'éditeur et le copyright. Nouveau style validé sur la maquette du 15/12. --}}
    <footer class="band pied">
        <div class="wrap">
            <div class="pied-haut">
                <div class="pied-marque">
                    <a class="logo-pied" href="{{ route('home') }}" aria-label="dpo.bj, retour à l'accueil">
                        <img src="{{ asset('images/logo-dpo.png') }}" alt="dpo.bj – Data Protection Officer" width="64" height="76">
                    </a>
                    <p>L'outil Sitael, l'accompagnement et la formation pour votre conformité au Livre V du Code du numérique.</p>
                    <a class="btn hot" href="{{ route('site.diagnostic') }}">Diagnostic gratuit</a>
                </div>

                <div class="pied-cols">
                    <div>
                        <p class="pied-titre"><b>Produit</b></p>
                        <a href="{{ route('site.outil') }}">Sitael, l'outil</a>
                        <a href="{{ route('site.tarifs') }}">Tarifs</a>
                        <a href="{{ route('site.services') }}">Services</a>
                        <a href="{{ route('site.diagnostic') }}">Diagnostic gratuit</a>
                        <a href="{{ route('site.quiz') }}">Quiz</a>
                        <a href="{{ route('site.scanner') }}">Scanner de site</a>
                    </div>
                    <div>
                        <p class="pied-titre"><b>Ressources</b></p>
                        <a href="{{ route('site.livre-v') }}">Comprendre le Livre V</a>
                        <a href="{{ route('site.formulaires') }}">Formulaires APDP</a>
                        <a href="{{ route('site.ressources') }}">Ressources et blog</a>
                    </div>
                    <div>
                        <p class="pied-titre"><b>Légal</b></p>
                        <a href="{{ route('site.mentions') }}">Mentions légales</a>
                        <a href="{{ route('site.confidentialite') }}">Politique de confidentialité</a>
                        <a href="{{ route('site.confidentialite') }}#cookies">Cookies</a>
                    </div>
                    <div class="pied-contact">
                        <p class="pied-titre"><b>Contact</b></p>
                        <a href="mailto:{{ config('editeur.email_site') }}"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span>{{ config('editeur.email_site') }}</span></a>
                        <span><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6.2 6.2l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg><span>Téléphone et WhatsApp : <x-a-completer :valeur="config('editeur.telephone')" /></span></span>
                        <span><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><span><x-a-completer :valeur="config('editeur.bureau')" /></span></span>
                        <span class="pied-dpo">DPO de l'éditeur : <a href="mailto:{{ config('editeur.email_site') }}">{{ config('editeur.email_site') }}</a></span>
                        <a class="pied-ecrire" href="{{ route('site.contact') }}">Nous contacter →</a>
                    </div>
                </div>
            </div>

            <div class="pied-bas">
                <span>
                    Un service de <x-a-completer :valeur="config('editeur.raison_sociale')" /> ·
                    © {{ date('Y') }} dpo.bj. Tous droits réservés.
                </span>
                <span>Conçu selon le Livre V du Code du numérique du Bénin · Service privé, sans lien avec l'APDP</span>
            </div>
        </div>
    </footer>

    {{-- Site de test uniquement (mode recette) : tout en bas, après le pied de page --}}
    @if (config('recette.active'))
        <div class="notice" style="background:#d23b2a">
            Site de test : les données sont fictives. N'y saisissez aucune vraie donnée personnelle.
        </div>
    @endif

    {{-- Menu ☰ (téléphone et tablette) --}}
    <script>
        (function () {
            var entete = document.querySelector('.top');
            var burger = document.querySelector('.burger');

            function fermerMenu() {
                entete.classList.remove('ouvert');
                burger.setAttribute('aria-expanded', 'false');
                burger.setAttribute('aria-label', 'Ouvrir le menu');
            }

            // Bouton ☰ : ouvre ou ferme le menu
            burger.addEventListener('click', function () {
                var ouvert = entete.classList.toggle('ouvert');
                burger.setAttribute('aria-expanded', ouvert);
                burger.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
            });

            // Un clic en dehors de l'en-tête ferme le menu
            document.addEventListener('click', function (e) {
                if (!e.target.closest('.top')) {
                    fermerMenu();
                }
            });

            // La touche Échap ferme le menu et remet le curseur sur le bouton ☰
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && entete.classList.contains('ouvert')) {
                    fermerMenu();
                    burger.focus();
                }
            });
        })();
    </script>

    {{-- Animations du site : apparition des blocs au défilement, puis (3,5 s après le chargement)
         diaporama, carreaux qui tournent, photos et décors qui bougent doucement.
         Elles démarrent 3,5 s après le chargement complet : la page s'affiche d'abord immobile,
         ce qui garde une bonne note Performance. Quelques carreaux font ensuite un quart de tour
         toutes les 2 secondes, chacun à son moment ; la page, elle, ne bouge pas.
         Rien ne s'anime si le visiteur a désactivé les animations. --}}
    <script>
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            var TAILLE = 44;   // même taille que le quadrillage (site.css)

            function poserCarreaux() {
                var part = window.innerWidth < 700 ? 0.08 : 0.14;   // moins de carreaux sur téléphone
                document.querySelectorAll('.hero').forEach(function (hero) {
                    var calque = document.createElement('div');
                    calque.className = 'carreaux';
                    calque.setAttribute('aria-hidden', 'true');
                    var colonnes = Math.ceil(hero.offsetWidth / TAILLE);
                    var lignes = Math.ceil(hero.offsetHeight / TAILLE);
                    for (var l = 0; l < lignes; l++) {
                        for (var c = 0; c < colonnes; c++) {
                            if (Math.random() > part) {
                                continue;
                            }
                            var carreau = document.createElement('span');
                            carreau.style.left = (c * TAILLE) + 'px';
                            carreau.style.top = (l * TAILLE) + 'px';
                            carreau.style.animationDelay = (-Math.random() * 2).toFixed(2) + 's';
                            calque.appendChild(carreau);
                        }
                    }
                    hero.prepend(calque);
                });
            }

            // Apparition au défilement : les blocs sous l'écran apparaissent en glissant quand on descend.
            // Ce qui est déjà visible à l'ouverture n'est jamais caché (aucun effet sur la note Performance).
            function preparerApparitions() {
                if (!('IntersectionObserver' in window)) {
                    return;
                }
                var cibles = [];
                document.querySelectorAll('main .band:not(.hero) .wrap').forEach(function (wrap) {
                    Array.prototype.forEach.call(wrap.children, function (bloc) {
                        if (bloc.classList.contains('grid') || bloc.classList.contains('concernes')) {
                            Array.prototype.forEach.call(bloc.children, function (enfant, rang) {
                                cibles.push([enfant, Math.min(rang, 4) * 90]);
                            });
                        } else {
                            cibles.push([bloc, 0]);
                        }
                    });
                });
                var observateur = new IntersectionObserver(function (entrees) {
                    entrees.forEach(function (entree) {
                        if (entree.isIntersecting) {
                            var bloc = entree.target;
                            bloc.classList.add('vu');
                            observateur.unobserve(bloc);
                            // Animation finie : on retire les classes pour rendre la main aux effets de survol
                            setTimeout(function () {
                                bloc.classList.remove('revele', 'vu');
                                bloc.style.transitionDelay = '';
                            }, 1400);
                        }
                    });
                }, { rootMargin: '0px 0px -8% 0px' });
                cibles.forEach(function (cible) {
                    var bloc = cible[0];
                    if (bloc.getBoundingClientRect().top < window.innerHeight) {
                        return;   // déjà visible : on n'y touche pas
                    }
                    bloc.classList.add('revele');
                    bloc.style.transitionDelay = cible[1] + 'ms';
                    observateur.observe(bloc);
                });
            }
            preparerApparitions();

            // Le diaporama ne démarre que quand ses 5 photos sont téléchargées et prêtes :
            // sinon, une photo pas encore arrivée laisse voir le fond bleu du cadre.
            function photosPretes() {
                var photos = Array.prototype.slice.call(document.querySelectorAll('.diapo img'));
                return Promise.all(photos.map(function (photo) {
                    photo.loading = 'eager';   // on lève le chargement différé
                    return photo.decode ? photo.decode().catch(function () {}) : Promise.resolve();
                }));
            }

            window.addEventListener('load', function () {
                var pretes = photosPretes();
                setTimeout(function () {
                    pretes.then(function () {
                        requestAnimationFrame(function () {
                            poserCarreaux();
                            document.documentElement.classList.add('anime');
                        });
                    });
                }, 3500);
            });
        })();
    </script>
</body>
</html>