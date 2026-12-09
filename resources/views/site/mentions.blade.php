@extends('layouts.site')

@section('title', 'Mentions légales')

@section('content')
    <section class="band">
        <div class="wrap texte-legal">
            <h1>Mentions légales</h1>
            <p class="mut">Mise à jour le {{ $editeur['politique_mise_a_jour'] }}.</p>

            <p>
                Les présentes mentions légales s'appliquent au site dpo.bj et à l'outil Sitael. Elles sont établies
                conformément à la loi n° 2017-20 du 20 avril 2018 portant Code du numérique en République du Bénin,
                modifiée par la loi n° 2020-35.
            </p>

            <h2>1. Éditeur du site</h2>
            <table class="tableau">
                <tbody>
                    <tr><th scope="row">Raison sociale</th><td><x-a-completer :valeur="$editeur['raison_sociale']" /></td></tr>
                    <tr><th scope="row">Forme juridique</th><td><x-a-completer :valeur="$editeur['forme_juridique']" /></td></tr>
                    <tr><th scope="row">Siège</th><td><x-a-completer :valeur="$editeur['siege']" /></td></tr>
                    <tr><th scope="row">RCCM</th><td><x-a-completer :valeur="$editeur['rccm']" /></td></tr>
                    <tr><th scope="row">IFU</th><td><x-a-completer :valeur="$editeur['ifu']" /></td></tr>
                    <tr><th scope="row">Téléphone</th><td><x-a-completer :valeur="$editeur['telephone']" /></td></tr>
                    <tr><th scope="row">E-mail</th><td><a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a></td></tr>
                </tbody>
            </table>

            <h2>2. Directeur de la publication</h2>
            <p>
                Le directeur de la publication est <x-a-completer :valeur="$editeur['directeur_publication']" />.
                Il peut être joint à <a href="mailto:{{ $editeur['email_directeur'] }}">{{ $editeur['email_directeur'] }}</a>.
            </p>

            <h2>3. Le service dpo.bj et Sitael</h2>
            <p>
                dpo.bj accompagne les organisations dans leur conformité au Livre V du Code du numérique : un outil en ligne,
                Sitael, des services d'accompagnement et des formations. Sitael est conçu, développé et exploité par l'éditeur.
            </p>

            <h2>4. Hébergement</h2>
            <table class="tableau">
                <tbody>
                    <tr><th scope="row">Hébergeur</th><td><x-a-completer :valeur="$editeur['hebergeur']['nom']" /></td></tr>
                    <tr><th scope="row">Adresse</th><td><x-a-completer :valeur="$editeur['hebergeur']['adresse']" /></td></tr>
                    <tr><th scope="row">Site</th><td><a href="{{ $editeur['hebergeur']['site'] }}" rel="noopener">{{ $editeur['hebergeur']['site'] }}</a></td></tr>
                    <tr><th scope="row">Pays des serveurs</th><td><x-a-completer :valeur="$editeur['hebergeur']['pays_serveurs']" /></td></tr>
                </tbody>
            </table>
            <p class="small mut">
                Le site et Sitael sont hébergés hors du Bénin, avec une connexion chiffrée (HTTPS). Ce transfert de données
                est décrit dans notre <a href="{{ route('site.confidentialite') }}#transferts">politique de confidentialité</a> (art. 391).
            </p>

            <h2>5. Propriété intellectuelle</h2>
            <p>
                L'ensemble des contenus du site et de Sitael (textes, images, logos, vidéos, graphismes, logiciels, structure)
                est la propriété de <x-a-completer :valeur="$editeur['raison_sociale']" />, sauf mention contraire. Ils sont
                protégés par la législation béninoise sur le droit d'auteur et les droits voisins et, pour les marques dpo.bj
                et Sitael, par l'Accord de Bangui révisé de l'OAPI.
            </p>
            <p>
                Toute reproduction, représentation, modification ou exploitation, totale ou partielle, sans autorisation
                écrite préalable de l'éditeur est interdite et peut donner lieu à des poursuites. Les formulaires officiels
                de l'APDP font exception : ils sont reproduits sans modification, avec leur source.
            </p>

            <h2>6. Protection des données personnelles</h2>
            <p>
                Les données personnelles collectées sur le site et dans Sitael sont traitées conformément au Livre V du Code
                du numérique, sous le contrôle de l'Autorité de protection des données personnelles (APDP). Le responsable
                du traitement est <x-a-completer :valeur="$editeur['raison_sociale']" />. Récépissé de l'APDP :
                <x-a-completer :valeur="$editeur['recepisse_apdp']" />.
            </p>
            <p>
                Vous disposez d'un droit d'accès, de rectification, d'opposition et d'effacement de vos données. Pour les
                exercer, écrivez à <a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a>. Vous pouvez
                aussi saisir l'APDP (<a href="mailto:{{ $editeur['apdp_email'] }}">{{ $editeur['apdp_email'] }}</a>).
                Tous les détails figurent dans notre <a href="{{ route('site.confidentialite') }}">politique de confidentialité</a>.
            </p>
            <p>
                dpo.bj est un service privé, sans lien avec l'APDP. Le site n'utilise ni le logo ni la charte graphique de
                l'APDP. Sitael est un outil : il ne remplace pas le DPO désigné par votre organisme.
            </p>

            <h2>7. Cookies</h2>
            <p>
                Le site utilise uniquement des cookies nécessaires à son fonctionnement (session de connexion, sécurité des
                formulaires) et à vos préférences d'affichage. Il n'utilise aucun cookie publicitaire ni de mesure
                d'audience. Ces cookies ne demandent pas de consentement préalable ; vous pouvez les supprimer dans votre
                navigateur, mais vous serez alors déconnecté. Voir la <a href="{{ route('site.confidentialite') }}#cookies">liste des cookies</a>.
            </p>

            <h2>8. Responsabilité et liens</h2>
            <p>
                Les contenus du site, le diagnostic, les fiches pratiques et les recommandations de Sitael sont fournis à titre
                indicatif. Ils sont établis à partir du Livre V de la loi n° 2017-20 portant Code du numérique, modifiée par
                la loi n° 2020-35, et ne remplacent pas l'avis d'un juriste. L'éditeur s'efforce de fournir des informations
                exactes et à jour, mais ne peut garantir l'absence d'erreurs, ni être tenu responsable d'une interruption
                du service.
            </p>
            <p>
                Le site peut contenir des liens vers des sites tiers, dont l'éditeur ne contrôle pas le contenu. Tout lien
                vers dpo.bj est autorisé, sauf s'il porte atteinte à l'image de dpo.bj.
            </p>

            <h2>9. Droit applicable et contact</h2>
            <p>
                Le site et ces mentions sont soumis au droit béninois. En cas de litige, et à défaut d'accord amiable,
                les juridictions de <x-a-completer :valeur="$editeur['tribunal']" /> sont seules compétentes.
            </p>
            <p>
                Pour toute question : <a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a>
                ou <x-a-completer :valeur="$editeur['telephone']" />.
            </p>
        </div>
    </section>
@endsection