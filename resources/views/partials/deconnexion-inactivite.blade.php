{{-- Après $minutes sans clic ni frappe, la page part vers la connexion.
     Le serveur vérifie de son côté (DeconnecterApresInactivite) : ce script évite seulement
     de laisser une page ouverte sur un écran sans surveillance.
     Dans Sitael (Inertia), on suit aussi la connexion et la déconnexion sans rechargement de page. --}}
<script>
    (function () {
        var delai = {{ ((int) $minutes * 60 + 5) * 1000 }};
        var adresse = @json($adresse);
        var connecte = @json((bool) $connecte);
        var minuteur = null;

        function relancer() {
            clearTimeout(minuteur);
            if (!connecte) {
                return;
            }
            minuteur = setTimeout(function () { window.location.href = adresse; }, delai);
        }

        ['click', 'keydown', 'submit', 'touchstart'].forEach(function (evenement) {
            document.addEventListener(evenement, relancer, { passive: true, capture: true });
        });

        document.addEventListener('inertia:navigate', function (e) {
            var props = e.detail && e.detail.page && e.detail.page.props;
            connecte = !!(props && props.auth && props.auth.user);
            relancer();
        });

        relancer();
    })();
</script>
