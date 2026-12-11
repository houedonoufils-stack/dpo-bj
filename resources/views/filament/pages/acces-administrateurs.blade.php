<x-filament-panels::page>
    {{ $this->table }}

    <div style="background:#fff;border:1px solid #bae6fd;border-radius:18px;padding:18px 20px;font-size:13px;color:#334155;line-height:1.6">
        <div style="font-weight:800;font-size:15px;color:#0f172a;margin-bottom:6px">Les règles</div>
        <ul style="margin:0;padding-left:18px;list-style:disc">
            <li>L'<b>administrateur principal</b> a toujours tous les accès. Il n'y en a qu'un.</li>
            <li>Lui seul voit cette page, change les accès et ajoute un administrateur.</li>
            <li>Un <b>nouveau co-administrateur</b> commence avec : tableau de bord, organisations, demandes de contact.</li>
            <li>« Comptes (gérer) » ajoute automatiquement « Comptes (voir) ».</li>
            <li>Accès retiré : le lien disparaît du menu, et l'adresse directe donne une erreur 403.</li>
            <li>Les <b>formateurs</b> ne sont pas concernés : ils voient seulement leurs sessions.</li>
        </ul>
    </div>
</x-filament-panels::page>
