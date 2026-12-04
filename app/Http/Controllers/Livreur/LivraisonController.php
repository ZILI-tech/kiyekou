<?php

namespace App\Http\Controllers\Livreur;

use App\Http\Controllers\Controller;
use App\Models\Livraison;
use App\Services\Livraisons;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Espace du livreur : livraisons à prendre, récupération chez les marchands, remise au client (lot 3). */
class LivraisonController extends Controller
{
    public function index(Request $request): View
    {
        $avec = ['quartier', 'commandes.marchand.zone', 'commandes.lignes', 'commandes.panier'];

        return view('livreur.index', [
            'mesLivraisons' => Livraison::with($avec)->where('livreur_id', $request->user()->id)
                ->whereIn('statut', [Livraison::ATTRIBUEE, Livraison::EN_ROUTE])->oldest('attribuee_le')->get(),
            'aPrendre' => Livraison::with($avec)->where('statut', Livraison::A_PRENDRE)->oldest()->get(),
            'livreesAujourdhui' => Livraison::where('livreur_id', $request->user()->id)->where('statut', Livraison::LIVREE)
                ->where('livree_le', '>=', today())->get(),
        ]);
    }

    public function show(Request $request, Livraison $livraison): View
    {
        $this->autoriser($request, $livraison, avecAPrendre: true);
        $livraison->load(['quartier', 'livreur', 'commandes.marchand.zone', 'commandes.marchand.user', 'commandes.lignes', 'commandes.panier']);

        return view('livreur.show', [
            'livraison' => $livraison,
            'qr' => $livraison->code() !== '' ? QrCode::svg(route('commande.suivi', $livraison->code())) : null,
            'mienne' => $livraison->livreur_id === $request->user()->id,
        ]);
    }

    public function prendre(Request $request, Livraison $livraison): RedirectResponse
    {
        if (! Livraisons::attribuer($livraison, $request->user())) {
            return redirect()->route('livreur.index')->with('erreur', __('Un autre livreur a déjà pris cette livraison.'));
        }

        return redirect()->route('livreur.show', $livraison)->with('succes', __('Livraison prise : passez chez chaque marchand, il vous remettra la commande.'));
    }

    public function liberer(Request $request, Livraison $livraison): RedirectResponse
    {
        $this->autoriser($request, $livraison);
        if (! Livraisons::liberer($livraison)) {
            return back()->with('erreur', __('Vous avez déjà récupéré une commande : terminez la livraison, ou appelez la direction du marché.'));
        }

        return redirect()->route('livreur.index')->with('succes', __('Livraison rendue : un autre livreur pourra la prendre.'));
    }

    public function livrer(Request $request, Livraison $livraison): RedirectResponse
    {
        $this->autoriser($request, $livraison);
        $request->validate(['code_remise' => ['required', 'string', 'max:10']], ['code_remise.required' => __('Demandez au client son code de remise.')]);

        if (! Livraisons::livrer($livraison, (string) $request->input('code_remise'))) {
            return back()->withErrors(['code_remise' => __('Ce n\'est pas le bon code. Le client le trouve sur son ticket ou dans le SMS de KIYèKOU.')]);
        }

        return redirect()->route('livreur.index')->with('succes', __('Livraison terminée. Merci !'));
    }

    public function note(Request $request, Livraison $livraison): RedirectResponse
    {
        $this->autoriser($request, $livraison);
        $donnees = $request->validate(['note_livreur' => ['nullable', 'string', 'max:200']]);
        $livraison->update($donnees);

        return back()->with('succes', __('Note enregistrée : la direction du marché la voit.'));
    }

    private function autoriser(Request $request, Livraison $livraison, bool $avecAPrendre = false): void
    {
        $mienne = $livraison->livreur_id === $request->user()->id;
        abort_unless($mienne || ($avecAPrendre && $livraison->statut === Livraison::A_PRENDRE), 404);
    }
}
