<?php

namespace App\Http\Controllers;

use App\Notifications\AlerteSitael;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Les alertes de la cloche 🔔 de Sitael. Chacun ne touche qu'à ses propres notifications.
 */
class NotificationController extends Controller
{
    /** Clic sur une notification : marquée lue, puis on ouvre sa page. */
    public function ouvrir(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('type', AlerteSitael::class)
            ->findOrFail($id);

        $notification->markAsRead();

        $lien = $notification->data['lien'] ?? null;

        // Seulement un lien interne à Sitael (commence par « / »), jamais un autre site
        return is_string($lien) && str_starts_with($lien, '/') && ! str_starts_with($lien, '//')
            ? redirect($lien)
            : back();
    }

    /** « Tout marquer comme lu ». */
    public function toutLu(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('type', AlerteSitael::class)
            ->update(['read_at' => now()]);

        return back();
    }
}