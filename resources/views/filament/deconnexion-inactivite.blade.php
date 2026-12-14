{{-- Back-office : après 10 minutes sans clic ni frappe, la page part vers la connexion.
     Le serveur vérifie de son côté (DeconnecterBackOfficeInactif) : ce script évite seulement
     de laisser une page ouverte sur un écran sans surveillance. --}}
<script>
    (function () {
        var delai = {{ (\App\Http\Middleware\DeconnecterBackOfficeInactif::MINUTES * 60 + 5) * 1000 }};
        var adresse = @json(url('/admin/login'));
        var minuteur = null;

        function relancer() {
            clearTimeout(minuteur);
            minuteur = setTimeout(function () { window.location.href = adresse; }, delai);
        }

        ['click', 'keydown', 'submit', 'touchstart'].forEach(function (evenement) {
            document.addEventListener(evenement, relancer, { passive: true, capture: true });
        });

        relancer();
    })();
</script>
