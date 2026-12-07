<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Registre des activités de traitement · {{ $entete['organisation'] }}</title>
    <style>
        @page { margin: 22mm 16mm 20mm 16mm; }

        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #0C2A43; line-height: 1.35; }

        /* Pied de page répété sur chaque page, avec le numéro de page. */
        .pied { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 7.5pt; color: #64748B; border-top: 0.5pt solid #CBD5E1; padding-top: 2mm; }
        
        h1 { font-size: 16pt; margin: 0 0 1mm 0; }
        .sous-titre { font-size: 9pt; color: #3B5470; margin: 0 0 5mm 0; }

        .resume { width: 100%; border-collapse: collapse; margin-bottom: 6mm; }
        .resume td { border: 0.5pt solid #BAE6FD; background: #F0F9FF; padding: 2.5mm 3mm; width: 33%; }
        .resume .chiffre { font-size: 14pt; font-weight: bold; color: #0369A1; }

        .fiche { margin-bottom: 5mm; border: 0.5pt solid #D6EAF8; }
        .fiche-titre { page-break-after: avoid; }
        .champs tr { page-break-inside: avoid; }
        .fiche-titre { background: #0369A1; color: #FFFFFF; padding: 2mm 3mm; font-weight: bold; font-size: 10.5pt; }
        .fiche-titre .badge { float: right; font-size: 7.5pt; font-weight: normal; padding: 0.5mm 2mm; background: #FFFFFF; color: #0369A1; }
        .fiche.non-validee .fiche-titre { background: #64748B; }
        .fiche.non-validee .fiche-titre .badge { color: #64748B; }

        .champs { width: 100%; border-collapse: collapse; }
        .champs th { width: 34%; text-align: left; vertical-align: top; font-weight: bold; color: #3B5470; background: #F8FBFE; padding: 1.5mm 3mm; border-top: 0.5pt solid #E2E8F0; }
        .champs td { vertical-align: top; padding: 1.5mm 3mm; border-top: 0.5pt solid #E2E8F0; }

        .note { margin-top: 6mm; font-size: 8pt; color: #475569; border-top: 0.5pt solid #CBD5E1; padding-top: 3mm; }
        .vide { color: #64748B; font-style: italic; }
    </style>
</head>
<body>
    <div class="pied">
        Registre des activités de traitement · {{ $entete['organisation'] }} · édité le {{ $entete['date'] }}
        
    </div>

    <h1>Registre des activités de traitement</h1>
    <p class="sous-titre">
        {{ $entete['organisation'] }} · Responsable du traitement · Registre tenu au titre de l'article 435
        du Code du numérique (Livre V) · édité le {{ $entete['date'] }}
    </p>

    <table class="resume">
        <tr>
            <td>Traitements inscrits<br><span class="chiffre">{{ $entete['total'] }}</span></td>
            <td>Fiches validées<br><span class="chiffre">{{ $entete['validees'] }}</span></td>
            <td>Fiches non validées<br><span class="chiffre">{{ $entete['total'] - $entete['validees'] }}</span></td>
        </tr>
    </table>

    @forelse ($lignes as $ligne)
        <div class="fiche {{ $ligne['estValidee'] ? '' : 'non-validee' }}">
            <div class="fiche-titre">
                {{ $loop->iteration }}. {{ $ligne['nom'] }}
                <span class="badge">{{ $ligne['estValidee'] ? 'Validée · '.$ligne['version'] : 'Non validée · '.$ligne['etape'] }}</span>
            </div>
            <table class="champs">
                @foreach ($colonnes as $champ => $libelle)
                    @continue($champ === 'nom')
                    <tr>
                        <th>{{ $libelle }}</th>
                        <td>
                            @if ($ligne[$champ] === '—')
                                <span class="vide">Non renseigné</span>
                            @else
                                {!! nl2br(e($ligne[$champ])) !!}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @empty
        <p class="vide">Aucun traitement n'est inscrit au registre pour le moment.</p>
    @endforelse

    <div class="note">
        Seules les fiches <strong>validées</strong> par le responsable du traitement l'engagent. Les fiches non validées
        sont en cours de rédaction ou de vérification.<br>
        Les durées de conservation et les formalités indiquées sont des informations de travail, à confirmer par un juriste.<br>
        Document édité depuis Sitael (dpo.bj). Il ne remplace pas un récépissé ni une autorisation de l'APDP.
    </div>
</body>
</html>