<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Connexion par numéro de téléphone et code secret (RG-01). */
class ConnexionController extends Controller
{
    public function create(): View
    {
        return view('auth.connexion');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone'))]);
        $request->validate([
            'telephone' => ['required', 'digits:8'],
            'password' => ['required', 'string'],
        ], [
            'telephone.digits' => __('Saisissez les 8 chiffres de votre numéro, par exemple 90 12 34 56.'),
        ]);

        $cle = 'connexion:'.$request->input('telephone').'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages([
                'telephone' => __('Trop de tentatives. Réessayez dans :secondes secondes.', ['secondes' => RateLimiter::availableIn($cle)]),
            ]);
        }

        $identifiants = [
            'telephone' => $request->input('telephone'),
            'password' => $request->input('password'),
            'actif' => true,
        ];
        if (! Auth::attempt($identifiants, $request->boolean('souvenir'))) {
            RateLimiter::hit($cle, 60);
            throw ValidationException::withMessages(['telephone' => __('Numéro ou code secret incorrect.')]);
        }

        RateLimiter::clear($cle);
        $request->session()->regenerate();

        return redirect()->intended($request->user()->routeAccueil());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('accueil');
    }
}
