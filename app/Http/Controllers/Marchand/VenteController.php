<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Marchandise;
use App\Models\Vente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Ventes directes : la plupart des ventes se font sur place, sans commande (MAR-03). */
class VenteController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;

        return view('marchand.ventes', [
            'marchand' => $marchand,
            'ventes' => Vente::where('marchand_id', $marchand->id)->with(['lignes', 'commande'])->latest('vendu_le')->paginate(30),
            'marchandises' => $marchand->marchandises()->with('unite')->orderBy('designation')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $marchand = $request->user()->marchand;
        $donnees = $request->validate([
            'marchandise_id' => ['nullable', 'integer', Rule::exists('marchandises', 'id')->where('marchand_id', $marchand->id)],
            'quantite' => ['nullable', 'numeric', 'min:0.1', 'max:100000', 'required_with:marchandise_id'],
            'designation' => ['nullable', 'string', 'max:120', 'required_without:marchandise_id'],
            'montant' => ['nullable', 'integer', 'min:1', 'max:100000000', 'required_without:marchandise_id'],
        ], [
            'designation.required_without' => 'Choisissez une marchandise, ou décrivez la vente.',
            'montant.required_without' => 'Indiquez le montant encaissé.',
            'quantite.required_with' => 'Indiquez la quantité vendue.',
        ]);

        $marchandise = isset($donnees['marchandise_id']) ? Marchandise::find($donnees['marchandise_id']) : null;
        $quantite = (float) ($donnees['quantite'] ?? 1);
        $montant = isset($donnees['montant']) ? (int) $donnees['montant'] : (int) round(($marchandise?->prix ?? 0) * $quantite);

        DB::transaction(function () use ($marchand, $marchandise, $quantite, $montant, $donnees) {
            $vente = Vente::create([
                'marchand_id' => $marchand->id,
                'origine' => Vente::DIRECTE,
                'montant' => $montant,
                'vendu_le' => now(),
            ]);
            $vente->lignes()->create([
                'marchandise_id' => $marchandise?->id,
                'designation' => $marchandise?->designation ?? $donnees['designation'],
                'quantite' => $quantite,
                'montant' => $montant,
            ]);
            $marchandise?->retirerDuStock($quantite);
        });

        return back()->with('succes', 'Vente de '.fcfa($montant).' enregistrée.');
    }

    public function destroy(Request $request, Vente $vente): RedirectResponse
    {
        abort_unless($vente->marchand_id === $request->user()->marchand->id && $vente->origine === Vente::DIRECTE, 404);
        abort_unless($vente->vendu_le->isToday(), 403, 'Seules les ventes directes du jour peuvent être supprimées.');
        $vente->delete();

        return back()->with('succes', 'Vente supprimée.');
    }
}
