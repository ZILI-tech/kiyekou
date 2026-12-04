<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Marche;
use App\Models\Paiement;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** « Mon argent » : ventes payées en ligne que la direction doit au marchand, et ses reversements (lot 3). */
class ArgentController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        $enAttente = Commande::where('marchand_id', $marchand->id)->ouvertes()->whereNotNull('payee_le');

        return view('marchand.argent', [
            'marchand' => $marchand,
            'solde' => $marchand->solde(),
            'enAttente' => (int) (clone $enAttente)->sum('montant_paye'),
            'commandesEnAttente' => (clone $enAttente)->count(),
            'mouvements' => $marchand->mouvements()->with('commande')->latest('id')->paginate(25),
            'commission' => (float) Marche::courant()->commission_paiement,
            'reseauParDefaut' => $marchand->reseau_paiement ?? Paiement::reseauProbable($marchand->numero_paiement ?? $request->user()->telephone),
        ]);
    }

    /** Numéro Mixx by Yas ou Flooz où recevoir les reversements de la direction. */
    public function numero(Request $request): RedirectResponse
    {
        $request->merge(['numero_paiement' => Telephone::normaliser($request->input('numero_paiement'))]);
        $donnees = $request->validate([
            'reseau_paiement' => ['required', Rule::in(array_keys(Paiement::RESEAUX))],
            'numero_paiement' => ['required', 'digits:8'],
        ], [
            'numero_paiement.digits' => __('Le numéro doit compter 8 chiffres, par exemple 90 12 34 56.'),
        ]);
        $request->user()->marchand->update($donnees);

        return back()->with('succes', __('Numéro enregistré : la direction vous reversera votre argent sur le :numero.', ['numero' => tel($donnees['numero_paiement'])]));
    }
}
