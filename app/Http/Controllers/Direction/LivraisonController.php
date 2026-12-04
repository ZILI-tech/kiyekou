<?php

namespace App\Http\Controllers\Direction;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Livraison;
use App\Models\Marche;
use App\Models\QuartierLivraison;
use App\Models\User;
use App\Services\Livraisons;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Suivi des livraisons à domicile par la direction : attribution, annulation (lot 3). */
class LivraisonController extends Controller
{
    private const ONGLETS = [
        'en-cours' => [Livraison::A_PRENDRE, Livraison::ATTRIBUEE, Livraison::EN_ROUTE],
        'livrees' => [Livraison::LIVREE],
        'annulees' => [Livraison::ANNULEE],
    ];

    public function index(Request $request): View
    {
        $onglet = array_key_exists($request->input('onglet'), self::ONGLETS) ? $request->input('onglet') : 'en-cours';

        return view('direction.livraisons.index', [
            'onglet' => $onglet,
            'livraisons' => Livraison::with(['quartier', 'livreur', 'commandes.marchand', 'commandes.panier'])
                ->whereIn('statut', self::ONGLETS[$onglet])
                ->orderByRaw("case statut when 'a_prendre' then 0 when 'attribuee' then 1 when 'en_route' then 2 else 3 end")
                ->latest('id')->paginate(30)->withQueryString(),
            'compteurs' => collect(self::ONGLETS)->map(fn ($statuts) => Livraison::whereIn('statut', $statuts)->count()),
            'livreurs' => Livraisons::livreurs(),
            'activee' => Marche::courant()->livraison_active,
            'quartiers' => QuartierLivraison::where('marche_id', Marche::courant()->id)->where('actif', true)->count(),
        ]);
    }

    public function attribuer(Request $request, Livraison $livraison): RedirectResponse
    {
        $donnees = $request->validate([
            'livreur_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', Role::Livreur->value)->where('actif', true)],
        ], ['livreur_id.required' => 'Choisissez un livreur.']);
        $livreur = User::find($donnees['livreur_id']);

        if (! Livraisons::attribuer($livraison, $livreur, parDirection: true)) {
            return back()->with('erreur', 'Cette livraison ne peut plus changer de livreur : des commandes sont déjà récupérées.');
        }
        Journal::ecrire('livraison', $livraison, 'Livraison de '.$livraison->client_nom.' confiée à '.$livreur->nom_complet);

        return back()->with('succes', 'Livraison confiée à '.$livreur->nom_complet.'. Les marchands sont prévenus.');
    }

    public function annuler(Request $request, Livraison $livraison): RedirectResponse
    {
        $donnees = $request->validate(['motif' => ['required', 'string', 'max:200']], ['motif.required' => 'Indiquez le motif : le client le recevra par SMS.']);
        if (! Livraisons::annuler($livraison, $donnees['motif'])) {
            return back()->with('erreur', 'Le livreur a déjà récupéré des commandes : il doit terminer la livraison.');
        }
        Journal::ecrire('livraison', $livraison, 'Livraison de '.$livraison->client_nom.' annulée : '.$donnees['motif']);

        return back()->with('succes', 'Livraison annulée : les commandes redeviennent des retraits au marché, le client est prévenu.');
    }
}
