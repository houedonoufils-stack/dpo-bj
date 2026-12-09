@php
    use App\Support\Tarifs;

    // Le moyen de paiement renvoyé par FedaPay, en clair
    $moyens = [
        'mtn' => 'MTN Mobile Money',
        'mtn_open' => 'MTN Mobile Money',
        'moov' => 'Moov Money',
        'celtiis_bj' => 'Celtiis Cash',
        'card' => 'Carte bancaire',
    ];
    $moyen = $paiement->moyen ? ($moyens[$paiement->moyen] ?? ucfirst(str_replace('_', ' ', $paiement->moyen))) : 'FedaPay';

    // Les informations de la société (config/editeur.php)
    $societe = $editeur['raison_sociale'] ?? $editeur['nom'] ?? 'HOUEDONOU & FILS';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $paiement->numero }}</title>
    <style>
        @page { margin: 28mm 18mm 22mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; color: #0C2A43; }
        h1 { font-size: 18pt; margin: 0; color: #0369A1; }
        .gris { color: #3B5470; }
        .petit { font-size: 9pt; }
        .entete { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .entete td { vertical-align: top; }
        .bloc { border: 1px solid #BAE6FD; border-radius: 6px; padding: 10px 12px; }
        table.detail { width: 100%; border-collapse: collapse; margin-top: 18px; }
        table.detail th { background: #F0F9FF; text-align: left; padding: 8px; border-bottom: 1px solid #BAE6FD; font-size: 9.5pt; }
        table.detail td { padding: 8px; border-bottom: 1px solid #E0F2FE; }
        .droite { text-align: right; }
        .total td { font-weight: bold; font-size: 12pt; border-top: 2px solid #0369A1; border-bottom: none; }
        .paye { display: inline-block; margin-top: 16px; padding: 6px 12px; border: 2px solid #16A34A; color: #166534; font-weight: bold; border-radius: 4px; }
        .note { margin-top: 26px; padding: 10px 12px; background: #FFFBEB; border: 1px solid #FDE68A; font-size: 9pt; color: #78350F; }
        .pied { position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-size: 8pt; color: #3B5470; }
    </style>
</head>
<body>

<table class="entete">
    <tr>
        <td style="width: 55%;">
            <h1>REÇU DE PAIEMENT</h1>
            <div class="gris">N° <strong>{{ $paiement->numero }}</strong></div>
            <div class="gris">Date du paiement : {{ $paiement->paye_le->format('d/m/Y à H:i') }}</div>
        </td>
        <td style="width: 45%;" class="bloc">
            <strong>{{ $societe }}</strong><br>
            @if (! empty($editeur['adresse']))
                {{ $editeur['adresse'] }}<br>
            @endif
            @if (! empty($editeur['rccm']))
                RCCM : {{ $editeur['rccm'] }}<br>
            @endif
            @if (! empty($editeur['ifu']))
                IFU : {{ $editeur['ifu'] }}<br>
            @endif
            @if (! empty($editeur['email_site']))
                {{ $editeur['email_site'] }}
            @endif
        </td>
    </tr>
</table>

<div class="bloc" style="width: 55%;">
    <span class="gris petit">Organisation cliente</span><br>
    <strong>{{ $team->name }}</strong>
</div>

<table class="detail">
    <thead>
        <tr>
            <th>Désignation</th>
            <th>Période couverte</th>
            <th class="droite">Montant</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Abonnement annuel Sitael, offre <strong>{{ $paiement->abonnement->nomOffre() }}</strong></td>
            <td>{{ $paiement->periode_debut->format('d/m/Y') }} au {{ $paiement->periode_fin->format('d/m/Y') }}</td>
            <td class="droite">{{ Tarifs::format($paiement->montant_ht) }}</td>
        </tr>
        <tr>
            <td colspan="2" class="droite">Total HT</td>
            <td class="droite">{{ Tarifs::format($paiement->montant_ht) }}</td>
        </tr>
        <tr>
            <td colspan="2" class="droite">TVA ({{ $tauxTva }})</td>
            <td class="droite">{{ Tarifs::format($paiement->tva) }}</td>
        </tr>
        <tr class="total">
            <td colspan="2" class="droite">Total TTC payé</td>
            <td class="droite">{{ Tarifs::format($paiement->montant_ttc) }}</td>
        </tr>
    </tbody>
</table>

<div class="paye">PAYÉ, par {{ $moyen }}</div>
<p class="gris petit">Référence de la transaction FedaPay : {{ $paiement->fedapay_id }}</p>

<div class="note">
    Ce document est un <strong>reçu de paiement</strong>. Il atteste que la somme ci-dessus a été reçue.
    Il ne constitue pas une facture normalisée.
</div>

<div class="pied">
    {{ $societe }} · Sitael par dpo.bj · Reçu {{ $paiement->numero }}
</div>

</body>
</html>