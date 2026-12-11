<x-filament-panels::page>
    <form wire:submit="enregistrer" style="display:flex;flex-direction:column;gap:16px">
        {{ $this->form }}

        <div>
            <x-filament::button type="submit">
                Enregistrer les réglages
            </x-filament::button>
        </div>
    </form>

    <div style="background:#fff;border:1px solid #bae6fd;border-radius:18px;padding:18px 20px;font-size:13px;color:#334155;line-height:1.6">
        <div style="font-weight:800;font-size:15px;color:#0f172a;margin-bottom:6px">Ce qui n'est pas ici, et pourquoi</div>
        <ul style="margin:0;padding-left:18px;list-style:disc">
            <li><b>Clés FedaPay, mode recette, mots de passe</b> : restent dans le fichier .env. Une page web ne doit jamais pouvoir les lire ni les changer.</li>
            <li><b>Prix des offres, durée de l'essai gratuit</b> : affichés sur la page Tarifs et sur les reçus. Un changement passe par le boss et par le code.</li>
            <li><b>Durées de conservation</b> (3 ans…) et <b>délais de l'APDP</b> (72 h, J+60…) : ce sont des règles légales, pas des réglages.</li>
        </ul>
    </div>
</x-filament-panels::page>