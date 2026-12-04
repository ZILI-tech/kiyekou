<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\User;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Compte client facultatif : coordonnées pré-remplies et historique des commandes (CMD-04). */
class InscriptionClientController extends Controller
{
    public function create(): View
    {
        return view('auth.inscription');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone'))]);
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60'],
            'prenoms' => ['nullable', 'string', 'max:80'],
            'telephone' => ['required', 'digits:8', 'unique:users,telephone'],
            'code' => ['required', 'digits:6', 'confirmed'],
        ], [
            'telephone.unique' => __('Ce numéro a déjà un compte : connectez-vous.'),
            'code.digits' => __('Le code secret doit compter exactement 6 chiffres.'),
            'code.confirmed' => __('Les deux codes secrets ne sont pas identiques.'),
        ]);

        $user = User::create([
            'nom' => $donnees['nom'],
            'prenoms' => $donnees['prenoms'] ?? null,
            'telephone' => $donnees['telephone'],
            'password' => $donnees['code'],
            'role' => Role::Client,
        ]);

        // Rattache les commandes déjà passées avec ce numéro.
        Commande::whereNull('client_id')->where('client_telephone', $user->telephone)->update(['client_id' => $user->id]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('client.compte'))->with('succes', __('Compte créé. Vos prochaines commandes seront pré-remplies.'));
    }
}
