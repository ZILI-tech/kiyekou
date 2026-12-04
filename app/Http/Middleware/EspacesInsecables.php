<?php

namespace App\Http\Middleware;

use App\Support\Typographie;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as ReponseSymfony;

/**
 * Typographie française sur les pages HTML : une espace insécable avant « : ; ! ? % » »
 * et après « «, pour qu'un signe de ponctuation ne passe jamais seul en début de ligne
 * sur un petit écran. Seul le texte affiché change : balises, attributs, scripts, styles
 * et champs de saisie restent intacts.
 */
class EspacesInsecables
{
    public function handle(Request $request, Closure $next): ReponseSymfony
    {
        $reponse = $next($request);

        if (! $reponse instanceof Response || ! str_contains((string) $reponse->headers->get('Content-Type'), 'text/html')) {
            return $reponse;
        }

        $html = $reponse->getContent();
        if (is_string($html) && $html !== '') {
            $reponse->setContent(Typographie::html($html));
        }

        return $reponse;
    }
}
