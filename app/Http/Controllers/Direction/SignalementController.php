<?php

namespace App\Http\Controllers\Direction;

use App\Enums\StatutCommande;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Journal;
use App\Models\NumeroBloque;
use App\Models\Signalement;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Signalements des marchands et numéros de clients bloqués (DIR-11). */
class SignalementController extends Controller
{
    public function index(): View
    {
        $ouverts = Signalement::where('statut', Signalement::OUVERT)->with(['marchand', 'commande'])->oldest()->get();
        $telephones = $ouverts->pluck('telephone')->unique();

        // Historique de chaque numéro signalé : ses commandes et ses autres signalements.
        $historiques = $telephones->mapWithKeys(function (string $telephone) {
            $commandes = Commande::where('client_telephone', $telephone)->get(['statut', 'client_nom']);

            return [$telephone => [
                'noms' => $commandes->pluck('client_nom')->unique()->take(3)->implode(', '),
                'total' => $commandes->count(),
                'remises' => $commandes->where('statut', StatutCommande::Livree)->count(),
                'perdues' => $commandes->whereIn('statut', [StatutCommande::Expiree, StatutCommande::Annulee])->count(),
                'signalements' => Signalement::where('telephone', $telephone)->count(),
            ]];
        });

        return view('direction.signalements', [
            'ouverts' => $ouverts,
            'historiques' => $historiques,
            'traites' => Signalement::where('statut', '!=', Signalement::OUVERT)->with(['marchand', 'traitePar'])->latest('traite_le')->limit(20)->get(),
            'bloques' => NumeroBloque::with('auteur')->latest()->get(),
        ]);
    }

    /** Bloque le numéro signalé : il ne peut plus commander. */
    public function bloquer(Request $request, Signalement $signalement): RedirectResponse
    {
        $donnees = $request->validate(['motif' => ['required', 'string', 'max:200']], ['motif.required' => 'Indiquez le motif du blocage.']);
        $this->bloquerNumero($request, $signalement->telephone, $donnees['motif'], $signalement);

        Signalement::where('telephone', $signalement->telephone)->where('statut', Signalement::OUVERT)->update([
            'statut' => Signalement::BLOQUE,
            'decision' => $donnees['motif'],
            'traite_par' => $request->user()->id,
            'traite_le' => now(),
        ]);

        return back()->with('succes', 'Le '.tel($signalement->telephone).' est bloqué : il ne peut plus passer de commande.');
    }

    public function classer(Request $request, Signalement $signalement): RedirectResponse
    {
        $donnees = $request->validate(['decision' => ['nullable', 'string', 'max:200']]);
        $signalement->update([
            'statut' => Signalement::CLASSE,
            'decision' => $donnees['decision'] ?? null,
            'traite_par' => $request->user()->id,
            'traite_le' => now(),
        ]);
        Journal::ecrire('signalement', $signalement, 'Signalement du '.tel($signalement->telephone).' classé sans suite');

        return back()->with('succes', 'Signalement classé sans suite.');
    }

    /** Blocage direct d'un numéro, sans signalement. */
    public function bloquerDirect(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone'))]);
        $donnees = $request->validate([
            'telephone' => ['required', 'digits:8', Rule::unique('numeros_bloques', 'telephone')],
            'motif' => ['required', 'string', 'max:200'],
        ], ['telephone.unique' => 'Ce numéro est déjà bloqué.', 'telephone.digits' => 'Saisissez un numéro à 8 chiffres.']);

        $this->bloquerNumero($request, $donnees['telephone'], $donnees['motif']);

        return back()->with('succes', 'Le '.tel($donnees['telephone']).' est bloqué.');
    }

    public function debloquer(NumeroBloque $numero): RedirectResponse
    {
        Journal::ecrire('deblocage', $numero, 'Déblocage du '.tel($numero->telephone));
        $numero->delete();

        return back()->with('succes', 'Le '.tel($numero->telephone).' peut de nouveau commander.');
    }

    private function bloquerNumero(Request $request, string $telephone, string $motif, ?Signalement $signalement = null): void
    {
        $numero = NumeroBloque::updateOrCreate(['telephone' => $telephone], [
            'motif' => $motif,
            'bloque_par' => $request->user()->id,
            'signalement_id' => $signalement?->id,
        ]);
        Journal::ecrire('blocage', $numero, 'Blocage du '.tel($telephone).' : '.$motif);
    }
}
