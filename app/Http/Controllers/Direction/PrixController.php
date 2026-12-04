<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\ProduitSuivi;
use App\Models\Unite;
use App\Services\SuiviPrix;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Suivi des prix des produits de première nécessité : moyenne, minimum et maximum par semaine (DIR-12). */
class PrixController extends Controller
{
    public const SEMAINES = 12;

    public function index(Request $request): View
    {
        SuiviPrix::releverSiBesoin();

        $produits = ProduitSuivi::where('marche_id', Marche::courant()->id)->with('unite')
            ->orderByDesc('actif')->orderBy('ordre')->orderBy('nom')->get();

        $series = $produits->where('actif', true)->mapWithKeys(function (ProduitSuivi $p) {
            $semaines = SuiviPrix::semaines($p, self::SEMAINES);

            return [$p->id => [
                'semaines' => $semaines,
                'variation' => SuiviPrix::variation($semaines),
                'derniere' => $semaines->whereNotNull('moyenne')->last(),
            ]];
        });

        return view('direction.prix.index', [
            'produits' => $produits,
            'series' => $series,
            'unites' => Unite::actifs()->ranges()->get(),
            'modifie' => $request->integer('modifier') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $produit = ProduitSuivi::create($this->valider($request) + ['marche_id' => Marche::courant()->id, 'actif' => true]);
        SuiviPrix::relever();
        Journal::ecrire('prix', $produit, 'Produit suivi ajouté : « '.$produit->nom.' »');

        return redirect()->route('direction.prix.index')->with('succes', '« '.$produit->nom.' » est maintenant suivi.');
    }

    public function update(Request $request, ProduitSuivi $produit): RedirectResponse
    {
        $produit->update($this->valider($request));
        Journal::ecrire('prix', $produit, 'Produit suivi modifié : « '.$produit->nom.' »');

        return redirect()->route('direction.prix.index')->with('succes', '« '.$produit->nom.' » enregistré.');
    }

    public function basculer(ProduitSuivi $produit): RedirectResponse
    {
        $produit->update(['actif' => ! $produit->actif]);
        Journal::ecrire('prix', $produit, 'Produit « '.$produit->nom.' » '.($produit->actif ? 'de nouveau suivi' : 'plus suivi'));

        return back()->with('succes', '« '.$produit->nom.' » '.($produit->actif ? 'est de nouveau suivi.' : 'n\'est plus suivi ; ses relevés sont gardés.'));
    }

    /** Toutes les semaines relevées, pour Excel. */
    public function export(): StreamedResponse
    {
        $produits = ProduitSuivi::where('marche_id', Marche::courant()->id)->actifs()->with('unite')->orderBy('ordre')->orderBy('nom')->get();

        return Csv::telecharger('prix-premiere-necessite-'.today()->format('Y-m-d').'.csv',
            ['Produit', 'Prix comparés', 'Semaine du', 'Prix moyen (F)', 'Prix le plus bas (F)', 'Prix le plus haut (F)', 'Offres'],
            $produits->flatMap(fn (ProduitSuivi $p) => SuiviPrix::semaines($p, 52)->whereNotNull('moyenne')->map(fn ($s) => [
                $p->nom, $p->reference(), $s['debut']->format('d/m/Y'), $s['moyenne'], $s['min'], $s['max'], $s['offres'],
            ])));
    }

    private function valider(Request $request): array
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60'],
            'mot_cle' => ['required', 'string', 'max:60'],
            'comparaison' => ['required', 'string', 'max:20'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'nom.required' => 'Donnez le nom du produit.',
            'mot_cle.required' => 'Indiquez le mot cherché dans les marchandises (« riz », « huile »).',
        ]);

        // « kg », « l », ou « u12 » pour l'unité de vente n° 12.
        $comparaison = $donnees['comparaison'];
        $base = isset(Marchandise::BASES[$comparaison]) ? $comparaison : null;
        $uniteId = str_starts_with($comparaison, 'u') ? (int) substr($comparaison, 1) : null;
        if ($uniteId !== null) {
            $request->validate(['comparaison' => [Rule::in(Unite::pluck('id')->map(fn ($id) => 'u'.$id)->all())]]);
        }

        return [
            'nom' => $donnees['nom'],
            'mot_cle' => $donnees['mot_cle'],
            'base' => $base,
            'unite_id' => $uniteId,
            'ordre' => (int) ($donnees['ordre'] ?? 0),
        ];
    }
}
