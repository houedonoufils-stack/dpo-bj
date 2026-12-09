<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport annuel {{ $rapport->annee }}</title>
    <style>
        @page { margin: 60px 40px 50px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; color: #0C2A43; }
        h1 { font-size: 18pt; margin: 0 0 4px; }
        h2 { font-size: 12pt; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #BAE6FD; page-break-after: avoid; }
        .mut { color: #475569; font-size: 9pt; }
        .brouillon { border: 1px solid #F59E0B; background: #FFFBEB; color: #92400E; padding: 6px 10px; margin: 10px 0; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 6px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
        td.n { text-align: right; width: 90px; font-weight: bold; }
        tr { page-break-inside: avoid; }
        .non-inclus { color: #64748B; font-style: italic; }
        .texte { white-space: pre-line; }
    </style>
</head>
<body>
    <h1>Rapport annuel {{ $rapport->annee }} à l'APDP</h1>
    <p class="mut">
        {{ $contenu['organisation']['nom'] }} · art. 387 du Code du numérique ·
        @if ($rapport->estFinalise())
            finalisé le {{ $rapport->finalise_le->timezone('Africa/Porto-Novo')->format('d/m/Y') }}@if ($rapport->auteurFinalisation) par {{ $rapport->auteurFinalisation->name }}@endif
        @else
            chiffres du {{ $contenu['genere_le'] }}
        @endif
    </p>

    @unless ($rapport->estFinalise())
        <div class="brouillon">BROUILLON : ce rapport n'est pas finalisé. Les chiffres peuvent encore changer.</div>
    @endunless

    <h2>{{ $rubriques['organisation'] }}</h2>
    <table>
        <tr><td>Organisation</td><td class="n">{{ $contenu['organisation']['nom'] }}</td></tr>
        <tr><td>Délégué à la protection des données</td><td class="n">{{ $contenu['organisation']['dpo'] ?? 'Aucun DPO désigné' }}</td></tr>
        <tr><td>Membres dans Sitael</td><td class="n">{{ $contenu['organisation']['membres'] }}</td></tr>
    </table>

    <h2>{{ $rubriques['registre'] }}</h2>
    <table>
        <tr><td>Fiches de traitement</td><td class="n">{{ $contenu['registre']['total'] }}</td></tr>
        <tr><td>Fiches validées</td><td class="n">{{ $contenu['registre']['validees'] }}</td></tr>
        <tr><td>Avec données sensibles</td><td class="n">{{ $contenu['registre']['sensibles'] }}</td></tr>
        <tr><td>Avec transfert hors du Bénin</td><td class="n">{{ $contenu['registre']['transferts'] }}</td></tr>
        <tr><td>Créées dans l'année</td><td class="n">{{ $contenu['registre']['creees_dans_annee'] }}</td></tr>
    </table>

    <h2>{{ $rubriques['formalites'] }}</h2>
    <table>
        <tr><td>Dossiers déposés dans l'année</td><td class="n">{{ $contenu['formalites']['deposees'] }}</td></tr>
        <tr><td>Décisions favorables dans l'année</td><td class="n">{{ $contenu['formalites']['accordees'] }}</td></tr>
        <tr><td>Décisions défavorables dans l'année</td><td class="n">{{ $contenu['formalites']['refusees'] }}</td></tr>
        <tr><td>Dossiers en attente de décision</td><td class="n">{{ $contenu['formalites']['en_attente'] }}</td></tr>
    </table>

    <h2>{{ $rubriques['demandes'] }}</h2>
    <table>
        @php($total = 0)
        @foreach ($demandes as $cle => $libelle)
            @php($n = (int) ($contenu['demandes'][$cle] ?? 0))
            @php($total += $n)
            <tr><td>{{ $libelle }}</td><td class="n">{{ $n }}</td></tr>
        @endforeach
        <tr><td><b>Total</b></td><td class="n">{{ $total }}</td></tr>
    </table>

    <h2>{{ $rubriques['violations'] }}</h2>
    @if ($contenu['violations'])
        <table>
            <tr><td>Violations découvertes dans l'année</td><td class="n">{{ $contenu['violations']['total'] }}</td></tr>
            <tr><td>À risque élevé</td><td class="n">{{ $contenu['violations']['risque_eleve'] }}</td></tr>
            <tr><td>Notifiées à l'APDP</td><td class="n">{{ $contenu['violations']['notifiees_apdp'] }}</td></tr>
            <tr><td>Notifiées dans les 72 h</td><td class="n">{{ $contenu['violations']['notifiees_72h'] }}</td></tr>
            <tr><td>Clôturées</td><td class="n">{{ $contenu['violations']['cloturees'] }}</td></tr>
        </table>
    @else
        <p class="non-inclus">Non suivi dans Sitael (module non inclus dans l'offre).</p>
    @endif

    <h2>{{ $rubriques['aipd'] }}</h2>
    @if ($contenu['aipd'])
        <table>
            <tr><td>Analyses d'impact terminées</td><td class="n">{{ $contenu['aipd']['terminees'] }}</td></tr>
            <tr><td>En cours</td><td class="n">{{ $contenu['aipd']['en_cours'] }}</td></tr>
            <tr><td>Manquantes (données sensibles ou vidéosurveillance)</td><td class="n">{{ $contenu['aipd']['manquantes'] }}</td></tr>
        </table>
    @else
        <p class="non-inclus">Non suivi dans Sitael (module non inclus dans l'offre).</p>
    @endif

    <h2>{{ $rubriques['procedures'] }}</h2>
    @if ($contenu['procedures'])
        <table>
            <tr><td>Procédures de l'APDP reçues dans l'année</td><td class="n">{{ $contenu['procedures']['total'] }}</td></tr>
            @foreach ($contenu['procedures']['par_type'] as $ligne)
                <tr><td>dont {{ mb_strtolower($ligne['label']) }}</td><td class="n">{{ $ligne['nombre'] }}</td></tr>
            @endforeach
            <tr><td>Closes</td><td class="n">{{ $contenu['procedures']['closes'] }}</td></tr>
        </table>
    @else
        <p class="non-inclus">Non suivi dans Sitael (module non inclus dans l'offre).</p>
    @endif

        @if (! empty($contenu['sensibilisation']))
            <h2>Sensibilisation du personnel</h2>
            <p>
                {{ $contenu['sensibilisation']['sessions'] }} sensibilisation(s) enregistrée(s),
                {{ $contenu['sensibilisation']['personnes'] }} personne(s) différente(s),
                {{ rtrim(rtrim(number_format($contenu['sensibilisation']['heures'], 1, ',', ' '), '0'), ',') ?: '0' }} heure(s) au total.
            </p>
        @endif

    <h2>{{ $rubriques['securite'] }}</h2>
    <table>
        @foreach ($securite as $cle => $libelle)
            <tr>
                <td>{{ $libelle }}</td>
                <td class="n">{{ in_array($cle, $contenu['securite'] ?? [], true) ? 'En place' : 'Non' }}</td>
            </tr>
        @endforeach
    </table>

    <h2>{{ $rubriques['commentaire'] }}</h2>
    <p class="texte">{{ $contenu['commentaire'] ?: '—' }}</p>

    <p class="mut" style="margin-top: 24px">
        Document généré par Sitael (dpo.bj). Format proposé en attendant le modèle officiel de l'APDP.
    </p>
</body>
</html>