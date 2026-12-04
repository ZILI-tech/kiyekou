<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marche;
use App\Models\Plat;
use App\Services\AssistantBudget;
use App\Services\Catalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Fiches plats de l'assistant budget (BUD-02, DIR-10), avec un essai aux prix du jour. */
class PlatController extends Controller
{
    public function index(): View
    {
        $plats = Plat::where('marche_id', Marche::courant()->id)->with('ingredients')->orderBy('ordre')->orderBy('nom')->get();

        // Aux prix d'aujourd'hui : budget minimum pour l'essentiel et ingrédients introuvables.
        $etats = $plats->mapWithKeys(function (Plat $plat) {
            $proposition = AssistantBudget::pourPlat($plat, 1);

            return [$plat->id => [
                'minimum' => $proposition->budgetMinimum ?? $proposition->total(),
                'manquants' => collect($proposition->manquants),
            ]];
        });

        return view('direction.plats.index', compact('plats', 'etats'));
    }

    public function create(): View
    {
        return view('direction.plats.form', [
            'plat' => new Plat(['actif' => true, 'ordre' => 0, 'personnes' => 4]),
            'lignes' => collect([['libelle' => '', 'mot_cle' => '', 'essentiel' => true, 'part' => 10, 'quantite_min' => 1]]),
            'offres' => [],
            'essai' => null,
            'budgetEssai' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plat = new Plat(['marche_id' => Marche::courant()->id]);
        $this->enregistrer($request, $plat);
        Journal::ecrire('plat', $plat, 'Fiche plat ajoutée : « '.$plat->nom.' »');

        return redirect()->route('direction.plats.edit', $plat)->with('succes', 'Fiche « '.$plat->nom.' » enregistrée. Essayez-la avec un budget ci-dessous.');
    }

    public function edit(Request $request, Plat $plat): View
    {
        $plat->load('ingredients');
        $budgetEssai = max(AssistantController::BUDGET_MIN, min(AssistantController::BUDGET_MAX, $request->integer('budget', 1000)));

        return view('direction.plats.form', [
            'plat' => $plat,
            'lignes' => $plat->ingredients->map(fn ($i) => $i->only(['libelle', 'mot_cle', 'essentiel', 'part', 'quantite_min'])),
            // Offres trouvées aujourd'hui pour chaque mot-clé, prix à jour seulement (RG-17).
            'offres' => $plat->ingredients->values()->map(fn ($i) => [
                'nombre' => Catalogue::offres($i->mot_cle)->prixAJour()->count(),
                'prix_min' => Catalogue::offres($i->mot_cle)->prixAJour()->min('prix'),
            ])->all(),
            'essai' => AssistantBudget::pourPlat($plat, $budgetEssai),
            'budgetEssai' => $budgetEssai,
        ]);
    }

    public function update(Request $request, Plat $plat): RedirectResponse
    {
        $avant = $plat->only(['nom', 'actif']);
        $this->enregistrer($request, $plat);
        Journal::ecrire('plat', $plat, 'Fiche plat modifiée : « '.$plat->nom.' »', $avant, $plat->only(['nom', 'actif']));

        return redirect()->route('direction.plats.edit', $plat)->with('succes', 'Fiche « '.$plat->nom.' » enregistrée.');
    }

    public function basculer(Plat $plat): RedirectResponse
    {
        $plat->update(['actif' => ! $plat->actif]);
        Journal::ecrire('plat', $plat, 'Fiche plat « '.$plat->nom.' » '.($plat->actif ? 'réactivée' : 'désactivée'));

        return back()->with('succes', '« '.$plat->nom.' » '.($plat->actif ? 'est de nouveau proposé.' : "n'est plus proposé aux clients."));
    }

    public function destroy(Plat $plat): RedirectResponse
    {
        $nom = $plat->nom;
        Journal::ecrire('plat', $plat, 'Fiche plat supprimée : « '.$nom.' »');
        $plat->delete();

        return redirect()->route('direction.plats.index')->with('succes', 'Fiche « '.$nom.' » supprimée.');
    }

    private function enregistrer(Request $request, Plat $plat): void
    {
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:80'],
            'pictogramme' => ['nullable', 'string', 'max:16'],
            'description' => ['nullable', 'string', 'max:200'],
            'mots_cles' => ['nullable', 'string', 'max:200'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
            'personnes' => ['nullable', 'integer', 'min:1', 'max:50'],
            'ingredients' => ['required', 'array', 'min:1', 'max:20'],
            'ingredients.*.libelle' => ['required', 'string', 'max:60'],
            'ingredients.*.mot_cle' => ['required', 'string', 'max:60'],
            'ingredients.*.essentiel' => ['nullable', 'boolean'],
            'ingredients.*.part' => ['required', 'integer', 'min:0', 'max:100'],
            'ingredients.*.quantite_min' => ['required', 'numeric', 'min:0.1', 'max:100'],
        ], [
            'ingredients.required' => 'Ajoutez au moins un ingrédient.',
            'ingredients.*.libelle.required' => 'Donnez un nom à chaque ingrédient.',
            'ingredients.*.mot_cle.required' => 'Indiquez le mot cherché dans les marchandises du marché.',
            'ingredients.*.part.required' => 'Indiquez la part du budget, en pourcentage.',
        ]);

        DB::transaction(function () use ($plat, $donnees) {
            $plat->fill([
                'nom' => $donnees['nom'],
                'pictogramme' => $donnees['pictogramme'] ?? null,
                'description' => $donnees['description'] ?? null,
                'mots_cles' => $donnees['mots_cles'] ?? null,
                'ordre' => (int) ($donnees['ordre'] ?? 0),
                'personnes' => (int) ($donnees['personnes'] ?? $plat->personnes ?? 4),
                'actif' => $plat->exists ? $plat->actif : true,
            ])->save();

            $plat->ingredients()->delete();
            foreach (array_values($donnees['ingredients']) as $n => $ingredient) {
                $plat->ingredients()->create([
                    'libelle' => $ingredient['libelle'],
                    'mot_cle' => $ingredient['mot_cle'],
                    'essentiel' => (bool) ($ingredient['essentiel'] ?? false),
                    'part' => (int) $ingredient['part'],
                    'quantite_min' => (float) $ingredient['quantite_min'],
                    'ordre' => $n + 1,
                ]);
            }
        });
    }
}
