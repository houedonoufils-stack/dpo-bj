<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Les consignes de sécurité envoyées au navigateur, sur toutes les pages
 * (site public, Sitael, back-office, téléchargements).
 *
 * - Content-Security-Policy : le navigateur ne charge des scripts, styles, images
 *   et polices que depuis dpo.bj. Un script injecté qui viendrait d'un autre site est bloqué.
 * - frame-ancestors 'none' + X-Frame-Options : aucun autre site ne peut afficher dpo.bj
 *   dans un cadre (protection contre le « clickjacking », le faux bouton par-dessus).
 * - X-Content-Type-Options : le navigateur ne devine pas le type d'un fichier.
 * - Referrer-Policy : les adresses internes (avec le nom de l'organisation) ne partent pas vers d'autres sites.
 * - Permissions-Policy : caméra, micro et position coupés.
 * - Strict-Transport-Security : en production, le navigateur n'utilise plus jamais http.
 * - X-Powered-By retiré : on n'annonce pas la version de PHP.
 *
 * Pour ajouter un service extérieur (par exemple Matomo), ajouter son adresse dans sources().
 */
class EnTetesSecurite
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        $entetes = $reponse->headers;

        $entetes->set('X-Content-Type-Options', 'nosniff');
        $entetes->set('X-Frame-Options', 'DENY');
        $entetes->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $entetes->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), usb=(), interest-cohort=()');
        $entetes->set('Cross-Origin-Opener-Policy', 'same-origin');
        $entetes->remove('X-Powered-By');
        header_remove('X-Powered-By');

        // Pendant « npm run dev » sur le PC, les fichiers viennent du serveur Vite (localhost:5173) : pas de CSP.
        // Seulement en local : dans les tests et en ligne, la CSP s'applique toujours, même si un fichier
        // public/hot traîne par erreur.
        if (! (app()->environment('local') && Vite::isRunningHot())) {
            $entetes->set('Content-Security-Policy', $this->politique());
        }

        // Page d'une personne connectée (Sitael, back-office) : aucun cache (CDN, navigateur partagé)
        // ne doit en garder une copie
        if ($request->user() !== null) {
            $entetes->set('Cache-Control', 'no-store, private');
        }

        // HTTPS obligatoire pendant 1 an, seulement en production et si la page est déjà en https
        if (app()->environment('production') && $request->secure()) {
            $entetes->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $reponse;
    }

    /** La politique de contenu, ligne par ligne. */
    private function politique(): string
    {
        $s = $this->sources();

        $regles = [
            "default-src 'self'",
            // 'unsafe-inline' et 'unsafe-eval' : nécessaires au back-office (Filament/Alpine) et aux petits scripts du site.
            // Les données affichées restent échappées partout : c'est la première barrière contre l'injection de script.
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' ".$s['script'],
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: ".$s['img'],
            "font-src 'self' data:",
            "connect-src 'self' ".$s['connect'],
            "frame-src 'none'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            // Le paiement part vers FedaPay : autorisé, rien d'autre
            "form-action 'self' https://*.fedapay.com",
        ];

        if (app()->environment('production')) {
            $regles[] = 'upgrade-insecure-requests';
        }

        return implode('; ', array_map('trim', $regles));
    }

    /**
     * Les sites extérieurs autorisés, par type. Vide pour le moment.
     *
     * @return array{script: string, img: string, connect: string}
     */
    private function sources(): array
    {
        return [
            'script' => '',
            'img' => '',
            'connect' => '',
        ];
    }
}
