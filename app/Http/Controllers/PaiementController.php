<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Panier;
use App\Services\Paiements;
use App\Support\CodeCommande;
use App\Support\Telephone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Paiement d'une commande ou d'un panier par Mixx by Yas ou Flooz (lot 3) : demande, attente de la
 * validation sur le téléphone du client, avis de l'agrégateur.
 */
class PaiementController extends Controller
{
    public function payer(Request $request, string $code): RedirectResponse
    {
        abort_unless(Paiements::disponible(), 404);
        $objet = $this->objet($code);

        $request->merge(['telephone_paiement' => Telephone::normaliser($request->input('telephone_paiement'))]);
        $donnees = $request->validate([
            'reseau' => ['required', Rule::in(array_keys(Paiement::RESEAUX))],
            'telephone_paiement' => ['required', 'digits:8'],
        ], [
            'reseau.required' => __('Choisissez Mixx by Yas ou Flooz.'),
            'telephone_paiement.required' => __('Indiquez le numéro qui va payer.'),
            'telephone_paiement.digits' => __('Le numéro doit compter 8 chiffres, par exemple 90 12 34 56.'),
        ]);

        if (Paiements::aPayer($objet) === null) {
            return back()->with('erreur', __('Il n\'y a rien à payer pour l\'instant.'));
        }

        [$paiement, $demande] = Paiements::demarrer($objet, $donnees['reseau'], $donnees['telephone_paiement']);
        if ($demande->redirection !== null) {
            return redirect()->away($demande->redirection);
        }

        return redirect()->route('paiement.attente', $paiement);
    }

    /** Page d'attente : le client valide sur son téléphone ; elle se met à jour toute seule. */
    public function attente(Paiement $paiement): View|RedirectResponse
    {
        $paiement = Paiements::actualiser($paiement)->load(['commande', 'panier']);

        return view('paiement.attente', [
            'paiement' => $paiement,
            'code' => $paiement->codeObjet(),
            'simulation' => $paiement->estSimule() && Paiements::simulation() && ! app()->isProduction(),
        ]);
    }

    public function etat(Paiement $paiement): JsonResponse
    {
        $paiement = Paiements::actualiser($paiement);

        return response()->json(['statut' => $paiement->statut]);
    }

    /** Mode simulation seulement : ce que ferait le client sur son téléphone. */
    public function simuler(Request $request, Paiement $paiement): RedirectResponse
    {
        abort_unless($paiement->estSimule() && Paiements::simulation() && ! app()->isProduction(), 404);
        $reussi = $request->input('resultat') === 'reussi';
        Paiements::confirmer(
            $paiement,
            $reussi ? Paiement::REUSSI : Paiement::ECHOUE,
            $reussi ? 'SIMULATION-'.strtoupper(substr(md5($paiement->reference), 0, 8)) : null,
            $reussi ? null : __('Paiement refusé sur le téléphone (simulation).'),
        );

        return redirect()->route('paiement.attente', $paiement);
    }

    /** Avis de paiement envoyé par l'agrégateur (adresse sans jeton CSRF, authentifiée par le pilote). */
    public function notification(Request $request, string $pilote): JsonResponse
    {
        abort_unless($pilote === Paiements::pilote() && ! Paiements::simulation(), 404);
        $avis = Paiements::passerelle()->notification($request);
        abort_if($avis === null, 400);

        $paiement = Paiement::where('reference', $avis['reference'])->first();
        abort_if($paiement === null, 404);
        Paiements::confirmer($paiement, $avis['statut'], $avis['reference_operateur'] ?? null, $avis['message'] ?? null);

        return response()->json(['ok' => true]);
    }

    private function objet(string $code): Commande|Panier
    {
        $code = CodeCommande::extraire($code);
        abort_if($code === null, 404);

        return Panier::where('code', $code)->first() ?? Commande::where('code', $code)->firstOrFail();
    }
}
