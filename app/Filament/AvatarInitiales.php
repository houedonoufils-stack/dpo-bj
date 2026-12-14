<?php

namespace App\Filament;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * La pastille de profil du back-office (en haut à droite), dessinée par dpo.bj.
 *
 * Par défaut, Filament demande l'image au site ui-avatars.com en lui envoyant le nom de la personne :
 * c'est une donnée personnelle envoyée à un tiers, et la règle de sécurité du navigateur le bloque.
 * Ici, l'image est fabriquée sur place : les initiales, comme la pastille en bas du menu.
 */
class AvatarInitiales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $nom = trim((string) ($record->name ?? ''));

        // « Awa Formatrice » → « AF » ; « dpo.bj » → « D »
        $initiales = collect(preg_split('/\s+/', $nom))
            ->filter()
            ->take(2)
            ->map(fn (string $mot) => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');

        $texte = htmlspecialchars($initiales !== '' ? $initiales : '?', ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $taille = mb_strlen($initiales) > 1 ? 24 : 28;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<circle cx="32" cy="32" r="32" fill="#0369A1"/>'
            .'<text x="32" y="32" dy=".35em" text-anchor="middle" fill="#FFFFFF" '
            .'font-family="Plus Jakarta Sans, system-ui, sans-serif" font-size="'.$taille.'" font-weight="700">'
            .$texte.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
