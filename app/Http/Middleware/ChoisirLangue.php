<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\Langue;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue de l'interface (lot 3) : celle choisie sur ce téléphone, sinon celle du compte, sinon le français.
 * Les espaces direction et agent restent en français : la direction travaille sur les textes sources.
 * Les SMS et les fichiers d'export restent en français quelle que soit la langue choisie.
 */
class ChoisirLangue
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->langue($request));

        return $next($request);
    }

    private function langue(Request $request): string
    {
        if ($request->routeIs('direction.*', 'agent.*')) {
            return Langue::SOURCE;
        }
        $choix = ($request->hasSession() ? $request->session()->get('langue') : null) ?? $request->user()?->langue;
        if (! $choix || $choix === Langue::SOURCE) {
            return Langue::SOURCE;
        }
        // La direction relit une langue avant de l'activer : elle la voit même inactive.
        $codes = $request->user()?->role === Role::Direction ? Langue::pluck('code')->all() : Langue::codesActifs();

        return in_array($choix, $codes, true) ? $choix : Langue::SOURCE;
    }
}
