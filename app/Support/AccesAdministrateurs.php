<?php

namespace App\Support;

use App\Enums\AccesAdmin;
use App\Models\AccesHistorique;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Les accès des co-administrateurs. Seul l'administrateur principal les change.
 * Chaque changement est noté dans l'historique (qui, quand, ajouts et retraits).
 */
class AccesAdministrateurs
{
    /**
     * Donne à un co-administrateur exactement les accès reçus. Renvoie le nombre de changements.
     *
     * @param  list<string>  $valeurs  valeurs de AccesAdmin ('paiements', …) ; les inconnues sont ignorées
     */
    public static function definir(User $admin, array $valeurs, User $par): int
    {
        self::verifierPrincipal($par);

        if (! $admin->estAdmin() || $admin->estAdminPrincipal()) {
            throw new InvalidArgumentException("Seuls les accès d'un co-administrateur se modifient.");
        }

        $choisis = collect($valeurs)->map(fn ($v) => AccesAdmin::tryFrom((string) $v))->filter();

        // « Comptes (désactiver…) » exige « Comptes (voir) »
        if ($choisis->contains(AccesAdmin::ComptesGerer)) {
            $choisis->push(AccesAdmin::ComptesVoir);
        }

        // Toujours dans l'ordre de la liste, sans doublon
        $apres = array_values(array_map(
            fn (AccesAdmin $a) => $a->value,
            array_filter(AccesAdmin::cases(), fn (AccesAdmin $a) => $choisis->contains($a)),
        ));
        $avant = array_map(fn (AccesAdmin $a) => $a->value, $admin->accesAdmin());

        $ajoutes = array_values(array_diff($apres, $avant));
        $retires = array_values(array_diff($avant, $apres));

        if ($ajoutes === [] && $retires === []) {
            return 0;
        }

        DB::transaction(function () use ($admin, $apres, $ajoutes, $retires, $par) {
            $admin->forceFill(['acces_admin' => $apres])->save();

            (new AccesHistorique)->forceFill([
                'admin_id' => $admin->id,
                'ajoutes' => $ajoutes,
                'retires' => $retires,
                'modifie_par' => $par->id,
            ])->save();
        });

        return count($ajoutes) + count($retires);
    }

    /**
     * Transmet le rôle d'administrateur principal. Il n'y en a toujours qu'un.
     * L'ancien principal devient co-administrateur et garde tous les accès (le nouveau pourra les réduire).
     */
    public static function transmettrePrincipal(User $nouveau, User $par): void
    {
        self::verifierPrincipal($par);

        if ($nouveau->is($par) || ! $nouveau->estAdmin() || $nouveau->estDesactive() || ! $nouveau->hasVerifiedEmail()) {
            throw new InvalidArgumentException('Le rôle se transmet seulement à un autre administrateur actif, à l\'e-mail confirmé.');
        }

        $tous = array_map(fn (AccesAdmin $a) => $a->value, AccesAdmin::cases());

        DB::transaction(function () use ($nouveau, $par, $tous) {
            $par->forceFill(['admin_principal' => false, 'acces_admin' => $tous])->save();
            $nouveau->forceFill(['admin_principal' => true])->save();

            (new AccesHistorique)->forceFill([
                'admin_id' => $nouveau->id,
                'detail' => 'Devient administrateur principal',
                'modifie_par' => $par->id,
            ])->save();

            (new AccesHistorique)->forceFill([
                'admin_id' => $par->id,
                'detail' => 'Transmet le rôle d\'administrateur principal (garde tous les accès)',
                'modifie_par' => $par->id,
            ])->save();
        });
    }

    /** « + Paiements, − Réglages » ou le détail, pour l'historique. */
    public static function resume(AccesHistorique $ligne): string
    {
        if (filled($ligne->detail)) {
            return $ligne->detail;
        }

        $morceaux = [];

        foreach ($ligne->ajoutes ?? [] as $valeur) {
            $morceaux[] = '+ '.(AccesAdmin::tryFrom($valeur)?->labelCourt() ?? $valeur);
        }

        foreach ($ligne->retires ?? [] as $valeur) {
            $morceaux[] = '− '.(AccesAdmin::tryFrom($valeur)?->labelCourt() ?? $valeur);
        }

        return implode(', ', $morceaux);
    }

    private static function verifierPrincipal(User $par): void
    {
        if (! $par->estAdminPrincipal()) {
            throw new AuthorizationException("Seul l'administrateur principal change les accès.");
        }
    }
}
