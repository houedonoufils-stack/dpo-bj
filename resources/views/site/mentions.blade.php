@extends('layouts.site')

@section('title', 'Mentions légales')

@section('content')
    <section class="band">
        <div class="wrap texte-legal">
            <h1>Mentions légales</h1>

            <h2>1. Éditeur du site</h2>
            <table class="tableau">
                <tbody>
                    <tr><th scope="row">Raison sociale</th><td><x-a-completer :valeur="$editeur['raison_sociale']" /></td></tr>
                    <tr><th scope="row">Forme juridique</th><td><x-a-completer :valeur="$editeur['forme_juridique']" /></td></tr>
                    <tr><th scope="row">Siège</th><td><x-a-completer :valeur="$editeur['siege']" /></td></tr>
                    <tr><th scope="row">RCCM</th><td><x-a-completer :valeur="$editeur['rccm']" /></td></tr>
                    <tr><th scope="row">IFU</th><td><x-a-completer :valeur="$editeur['ifu']" /></td></tr>
                    <tr><th scope="row">Téléphone</th><td><x-a-completer :valeur="$editeur['telephone']" /></td></tr>
                    <tr><th scope="row">E-mail</th><td><a href="mailto:contact@dpo.bj">contact@dpo.bj</a></td></tr>
                    <tr><th scope="row">Directeur de la publication</th><td><x-a-completer :valeur="$editeur['directeur_publication']" /></td></tr>
                </tbody>
            </table>

            <h2>2. Le service dpo.bj et Sitael</h2>
            <p>
                dpo.bj accompagne les organisations dans leur conformité au Livre V du Code du numérique : un outil en ligne,
                Sitael, des services d'accompagnement et des formations. Sitael est conçu, développé et exploité par l'éditeur.
            </p>

            <h2>3. Hébergement</h2>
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

            <h2>4. Propriété intellectuelle</h2>
            <p>
                Les textes, la structure du site, les marques dpo.bj et Sitael et les logos sont la propriété de l'éditeur.
                Toute reproduction sans autorisation écrite est interdite, à l'exception des formulaires officiels de l'APDP.
            </p>

            <h2>5. Responsabilité</h2>
            <p>
                Les contenus du site, le diagnostic, les fiches pratiques et les recommandations de Sitael sont fournis à titre
                indicatif. Ils sont établis à partir du Livre V de la loi n° 2017-20 portant Code du numérique, modifiée par
                la loi n° 2020-35, et ne remplacent pas l'avis d'un juriste.
            </p>

            <h2>6. Conformité et protection des données</h2>
            <p>
                dpo.bj est un service privé, sans lien avec l'Autorité de protection des données personnelles (APDP).
                Le site n'utilise ni le logo ni la charte graphique de l'APDP. Les formulaires de l'APDP sont reproduits
                sans modification, avec leur source. Sitael est un outil : il ne remplace pas le DPO désigné par votre organisme.
            </p>
            <p>
                dpo.bj applique le Livre V à ses propres traitements. Récépissé ou autorisation de l'APDP :
                <x-a-completer :valeur="$editeur['recepisse_apdp']" />. Délégué à la protection des données :
                <a href="mailto:dpo@dpo.bj">dpo@dpo.bj</a>. Détails dans notre
                <a href="{{ route('site.confidentialite') }}">politique de confidentialité</a>.
            </p>

            <h2>7. Droit applicable et juridiction</h2>
            <p>
                Le site et ces mentions sont soumis au droit béninois. En cas de litige, et à défaut d'accord amiable,
                les tribunaux compétents sont ceux de <x-a-completer :valeur="$editeur['tribunal']" />.
            </p>

            <h2>8. Contact</h2>
            <p>
                Questions sur ces mentions : <a href="mailto:contact@dpo.bj">contact@dpo.bj</a>.
                Questions sur vos données personnelles : <a href="mailto:dpo@dpo.bj">dpo@dpo.bj</a>.
            </p>
        </div>
    </section>
@endsection