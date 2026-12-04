<?php

use App\Http\Middleware\ChoisirLangue;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EspacesInsecables;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
        $middleware->web(append: [ChoisirLangue::class, EspacesInsecables::class]);
        // L'agrégateur de paiement envoie ses avis sans jeton CSRF ; le pilote les authentifie.
        $middleware->validateCsrfTokens(except: ['paiement/notification/*']);
        $middleware->redirectGuestsTo(fn () => route('connexion'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->routeAccueil());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
