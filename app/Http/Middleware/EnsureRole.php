<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve un espace à certains rôles : ->middleware('role:direction,agent').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->actif || ! in_array($user->role->value, $roles, true)) {
            abort(403, __("Cet espace n'est pas accessible avec votre compte."));
        }

        if ($user->estMarchand() && ! $user->marchand) {
            abort(403, __("Ce compte n'a pas de fiche marchand. Contactez la direction du marché."));
        }

        return $next($request);
    }
}
