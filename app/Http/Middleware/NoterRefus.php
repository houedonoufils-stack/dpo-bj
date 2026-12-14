<?php

namespace App\Http\Middleware;

use App\Enums\EvenementSecurite;
use App\Support\JournalSecurite;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Note dans le journal de sécurité les pages refusées, sur toute la plateforme :
 * 403 (accès refusé), 419 (formulaire expiré ou falsifié), 429 (trop de tentatives).
 * Une seule ligne par minute et par source (voir JournalSecurite::EVENEMENTS_REGROUPES).
 */
class NoterRefus
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        $evenement = match ($reponse->getStatusCode()) {
            403 => EvenementSecurite::AccesRefuse,
            419 => EvenementSecurite::FormulaireExpire,
            429 => EvenementSecurite::LimiteAtteinte,
            default => null,
        };

        if ($evenement !== null) {
            JournalSecurite::noter($evenement, details: [
                // Le nom de la route (par exemple « registre.fiche »), jamais l'adresse complète
                'route' => $request->route()?->getName() ?? 'inconnue',
                'methode' => $request->method(),
            ]);
        }

        return $reponse;
    }
}
