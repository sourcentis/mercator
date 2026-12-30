<?php

namespace App\Support;

use App\Models\Cartographer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Exécute un traitement avec les droits d'un autre utilisateur que celui de la requête HTTP.
 *
 * Les droits se lisent à la fois sur l'utilisateur authentifié et dans la session : les deux
 * sont remplacés, puis rétablis. Sans cela, un visiteur connecté apporterait ses propres
 * permissions. Aucun périmètre n'est actif : tous ceux de l'utilisateur sont pris en compte.
 */
final class ActingUser
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(User $user, callable $callback): mixed
    {
        $previousUser = Auth::user();
        $previousSession = session()->all();

        try {
            session()->flush();
            Auth::setUser($user);
            session($user->sessionPermissionData());
            Cartographer::loadSessionFor($user);

            return $callback();
        } finally {
            session()->flush();
            session()->replace($previousSession);
            $previousUser === null ? Auth::forgetUser() : Auth::setUser($previousUser);
        }
    }
}
