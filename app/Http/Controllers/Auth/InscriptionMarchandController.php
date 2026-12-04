<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\InscriptionAValider;
use App\Services\MarchandFormulaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** Auto-inscription d'une revendeuse ou d'un revendeur, validée ensuite par la direction (INS-01, RG-02). */
class InscriptionMarchandController extends Controller
{
    public function create(): View
    {
        return view('auth.inscription-marchand', MarchandFormulaire::listes() + [
            'valeurs' => MarchandFormulaire::valeurs(null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MarchandFormulaire::normaliser($request);
        $donnees = $request->validate(
            MarchandFormulaire::regles(null, avecCode: true) + ['cgu' => ['accepted']],
            MarchandFormulaire::messages() + ['cgu.accepted' => __("Acceptez les conditions d'utilisation pour terminer l'inscription.")],
        );
        MarchandFormulaire::verifierRepere($donnees);

        $marchand = MarchandFormulaire::enregistrer($donnees, $request, null, [
            'statut' => StatutMarchand::EnAttente,
        ], $donnees['code']);

        Journal::ecrire('inscription', $marchand, 'Auto-inscription de « '.$marchand->nom_commercial.' »', auteur: $marchand->user);
        Notification::send(
            User::where('role', Role::Direction->value)->where('actif', true)->get(),
            new InscriptionAValider($marchand)
        );

        Auth::login($marchand->user);
        $request->session()->regenerate();

        return redirect()->route('marchand.tableau')->with(
            'succes',
            __('Inscription envoyée. La direction du marché va la vérifier ; vous pouvez déjà ajouter vos marchandises.')
        );
    }
}
