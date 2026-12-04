<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Remboursement;
use App\Services\MessagesSms;
use App\Services\Sms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Argent à rendre aux clients qui avaient payé en ligne (lot 3). */
class RemboursementController extends Controller
{
    public function index(): View
    {
        return view('direction.remboursements.index', [
            'aFaire' => Remboursement::where('statut', Remboursement::A_FAIRE)->with(['commande', 'paiement'])->oldest()->get(),
            'faits' => Remboursement::where('statut', Remboursement::EFFECTUE)->with(['commande', 'paiement', 'auteur'])->latest('effectue_le')->paginate(20),
        ]);
    }

    public function effectuer(Request $request, Remboursement $remboursement): RedirectResponse
    {
        $donnees = $request->validate(['reference' => ['nullable', 'string', 'max:80']]);
        if ($remboursement->estFait()) {
            return back()->with('erreur', 'Ce remboursement est déjà noté comme fait.');
        }
        $remboursement->update([
            'statut' => Remboursement::EFFECTUE,
            'reference' => $donnees['reference'] ?? null,
            'effectue_par' => $request->user()->id,
            'effectue_le' => now(),
        ]);
        $remboursement->load(['paiement', 'commande']);
        Sms::envoyer($remboursement->telephone, MessagesSms::remboursement($remboursement), 'remboursement');
        Journal::ecrire('remboursement', $remboursement->commande, 'Remboursement de '.fcfa($remboursement->montant).' au '.tel($remboursement->telephone).' ('.$remboursement->libelleMotif().')');

        return back()->with('succes', 'Remboursement de '.fcfa($remboursement->montant).' noté comme fait. Le client est prévenu par SMS.');
    }
}
