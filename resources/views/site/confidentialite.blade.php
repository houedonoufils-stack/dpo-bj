@extends('layouts.site')

@section('title', 'Politique de confidentialité')

@section('content')
    <section class="band">
        <div class="wrap texte-legal">
            <h1>Politique de confidentialité</h1>
            <p class="mut">Mise à jour le {{ $editeur['politique_mise_a_jour'] }}.</p>

            <p>
                Cette politique explique comment dpo.bj traite les données personnelles collectées sur ce site et dans Sitael,
                conformément au Livre V de la loi n° 2017-20 portant Code du numérique (art. 383 et suivants).
            </p>

            <h2>1. Responsable du traitement</h2>
            <p>
                <x-a-completer :valeur="$editeur['raison_sociale']" />, éditeur de dpo.bj,
                siège : <x-a-completer :valeur="$editeur['siege']" />.
                Délégué à la protection des données : <a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a>.
                Récépissé ou autorisation de l'APDP : <x-a-completer :valeur="$editeur['recepisse_apdp']" />.
            </p>

            <h2>2. Données collectées et durées de conservation</h2>
            <div class="scroll">
                <table class="tableau comp">
                    <thead>
                        <tr>
                            <th scope="col">Traitement</th>
                            <th scope="col">Données</th>
                            <th scope="col">Base légale</th>
                            <th scope="col">Durée de conservation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Formulaire de contact</th>
                            <td>Nom, organisation, e-mail, téléphone (facultatif), objet, message</td>
                            <td>Votre demande (mesures précontractuelles)</td>
                            <td>{{ $conservationContact }} ans après la réception, puis suppression automatique</td>
                        </tr>
                        <tr>
                            <th scope="row">Prospection commerciale</th>
                            <td>E-mail, preuve du consentement (texte présenté et date)</td>
                            <td>Votre consentement (art. 390), retirable à tout moment</td>
                            <td>Jusqu'au retrait du consentement, et au plus {{ $conservationContact }} ans</td>
                        </tr>
                        <tr>
                            <th scope="row">Diagnostic gratuit</th>
                            <td>Aucune : vos réponses ne sont pas enregistrées</td>
                            <td>—</td>
                            <td>Aucune conservation</td>
                        </tr>
                        <tr>
                            <th scope="row">Compte Sitael</th>
                            <td>Nom, e-mail, mot de passe chiffré, organisation, journal des connexions</td>
                            <td>Contrat ; sécurité du service (art. 426)</td>
                            <td>Durée du contrat ; export possible 30 jours après la fin, puis suppression définitive</td>
                        </tr>
                        <tr>
                            <th scope="row">Formations</th>
                            <td>Nom, e-mail, session suivie, présences, résultats aux quiz, attestations</td>
                            <td>Contrat</td>
                            <td><x-a-completer :valeur="$editeur['conservation_formation']" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h2>3. Finalités</h2>
            <ul class="liste">
                <li>répondre à vos demandes et vous présenter nos offres ;</li>
                <li>fournir Sitael et gérer les comptes et les abonnements ;</li>
                <li>organiser les formations et délivrer les attestations ;</li>
                <li>vous envoyer les e-mails du service (invitations, mot de passe, notifications) ;</li>
                <li>assurer la sécurité du site et respecter nos obligations légales.</li>
            </ul>

            <h2>4. Destinataires</h2>
            <p>
                Vos données sont destinées à l'équipe de dpo.bj et, pour les formations, au formateur de votre session.
                Elles ne sont ni vendues ni louées. Elles peuvent être communiquées aux autorités lorsque la loi l'impose.
            </p>
            <p>
                Prestataire technique (sous-traitant) : <b><x-a-completer :valeur="$editeur['hebergeur']['nom']" /></b>,
                pour l'hébergement du site et de Sitael et pour l'envoi des e-mails.
            </p>

            <h2 id="transferts">5. Transferts hors du Bénin</h2>
            <p>
                Le site et Sitael sont hébergés par <x-a-completer :valeur="$editeur['hebergeur']['nom']" />,
                sur des serveurs situés hors du Bénin (<x-a-completer :valeur="$editeur['hebergeur']['pays_serveurs']" />).
                Les e-mails du site passent par le même prestataire. Il s'agit d'un transfert de données hors du Bénin
                au sens des articles 391 et suivants du Code du numérique.
            </p>
            @if ($editeur['transfert_apdp'])
                <p>Formalité auprès de l'APDP pour ce transfert : {{ $editeur['transfert_apdp'] }}.</p>
            @endif

            <h2>6. Vos droits</h2>
            <p>Vous disposez des droits suivants, gratuitement (art. 421) :</p>
            <ul class="liste">
                <li>savoir si nous traitons vos données et y accéder : réponse sous 60 jours (art. 437) ;</li>
                <li>les faire rectifier ou effacer : réponse sous 45 jours (art. 441 et 442) ;</li>
                <li>vous opposer à leur traitement, notamment à la prospection : réponse sous 30 jours (art. 440) ;</li>
                <li>retirer votre consentement à tout moment, aussi simplement que vous l'avez donné (art. 390).</li>
            </ul>
            <p>
                Écrivez à <a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a>.
                Nous ne vous demanderons une pièce d'identité qu'en cas de doute raisonnable sur votre identité (art. 422).
            </p>

            <h2>7. Sécurité</h2>
            <p>
                Connexion chiffrée (HTTPS), mots de passe chiffrés, double authentification sur Sitael, accès limités
                à l'équipe habilitée et journal des accès (art. 426).
            </p>

            <h2 id="cookies">8. Cookies</h2>
            <p>Le site n'utilise que des cookies nécessaires à son fonctionnement :</p>
                       <ul class="liste">
                <li><b>Cookie de session</b> : garde votre session ouverte pendant votre visite ({{ $dureeSession }} minutes d'inactivité au plus).</li>
                <li><b>Jeton de sécurité XSRF-TOKEN</b> : protège les formulaires contre les envois frauduleux, pour la même durée.</li>
                <li><b>Cookie « Se souvenir de moi »</b> : déposé seulement si vous cochez cette case à la connexion.</li>
                <li><b>Préférences d'affichage de Sitael</b> (<code>appearance</code>, <code>sidebar_state</code>) : mémorisent le thème choisi et l'état du menu.</li>
            </ul>
            <p>
                Aucun cookie publicitaire ni de mesure d'audience n'est déposé. Ces cookies étant strictement nécessaires,
                aucun consentement n'est demandé ; vous pouvez les bloquer dans votre navigateur, mais vous ne pourrez
                alors plus vous connecter.
            </p>

            <h2>9. Mineurs et modifications</h2>
            <p>
                dpo.bj s'adresse aux professionnels ; le site n'est pas destiné aux personnes de moins de 18 ans.
                Cette politique peut évoluer, par exemple en cas de changement de prestataire : la date de mise à jour
                figure en haut de la page, et les clients de Sitael sont informés par e-mail des changements importants.
            </p>

                       <h2>10. Contact et réclamations</h2>
            <p>
                <x-a-completer :valeur="$editeur['raison_sociale']" />, <x-a-completer :valeur="$editeur['siege']" />.
                Pour toute question : <a href="mailto:{{ $editeur['email_site'] }}">{{ $editeur['email_site'] }}</a>
                ou <x-a-completer :valeur="$editeur['telephone']" />.
            </p>
            <p>
                Si vous estimez que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à l'Autorité
                de protection des données personnelles (APDP), art. 448 :
                <a href="mailto:{{ $editeur['apdp_email'] }}">{{ $editeur['apdp_email'] }}</a>.
            </p>
        </div>
    </section>
@endsection