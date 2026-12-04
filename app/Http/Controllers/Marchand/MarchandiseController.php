<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Unite;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Page du marchand pour inscrire et tenir à jour ses marchandises (VIT-02 à VIT-07). */
class MarchandiseController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;

        return view('marchand.marchandises.index', [
            'marchand' => $marchand,
            'groupes' => $marchand->marchandises()->with(['categorie', 'unite'])->orderBy('designation')->get()
                ->sortBy(fn (Marchandise $m) => [$m->categorie->ordre, $m->categorie->nom])
                ->groupBy(fn (Marchandise $m) => $m->categorie->nom),
        ]);
    }

    public function create(Request $request): View
    {
        return view('marchand.marchandises.form', $this->listes($request->user()->marchand) + [
            'marchandise' => new Marchandise(['visible' => true, 'disponible' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $marchand = $request->user()->marchand;
        $donnees = self::sansContenanceVide($request->validate(self::regles($marchand), self::messages()));
        unset($donnees['photo']);

        $marchandise = new Marchandise($donnees);
        $marchandise->marchand_id = $marchand->id;
        $marchandise->visible = $request->boolean('visible');
        $marchandise->disponible = $request->boolean('disponible');
        $marchandise->premiere_necessite = (bool) Categorie::find($donnees['categorie_id'])?->premiere_necessite;
        if ($request->hasFile('photo')) {
            $marchandise->photo = Images::stocker($request->file('photo'), 'marchandises');
        }
        $marchandise->save();

        $suite = $request->input('suite') === 'autre' ? route('marchand.marchandises.create') : route('marchand.marchandises.index');

        return redirect($suite)->with('succes', __('« :designation » ajoutée à votre vitrine.', ['designation' => $marchandise->designation]));
    }

    public function edit(Request $request, Marchandise $marchandise): View
    {
        $this->autoriser($request, $marchandise);

        return view('marchand.marchandises.form', $this->listes($request->user()->marchand) + compact('marchandise'));
    }

    public function update(Request $request, Marchandise $marchandise): RedirectResponse
    {
        $this->autoriser($request, $marchandise);
        $donnees = self::sansContenanceVide($request->validate(self::regles($request->user()->marchand), self::messages()));
        unset($donnees['photo']);

        $marchandise->fill($donnees);
        $marchandise->visible = $request->boolean('visible');
        $marchandise->disponible = $request->boolean('disponible');
        if ($request->hasFile('photo')) {
            Images::supprimer($marchandise->photo);
            $marchandise->photo = Images::stocker($request->file('photo'), 'marchandises');
        }
        $marchandise->save();

        return redirect()->route('marchand.marchandises.index')->with('succes', __('« :designation » mise à jour.', ['designation' => $marchandise->designation]));
    }

    public function destroy(Request $request, Marchandise $marchandise): RedirectResponse
    {
        $this->autoriser($request, $marchandise);
        Images::supprimer($marchandise->photo);
        $marchandise->delete();

        return redirect()->route('marchand.marchandises.index')->with('succes', __('Marchandise retirée de votre vitrine.'));
    }

    /** Mise à jour rapide des prix, quantités et disponibilités depuis la liste (VIT-03). */
    public function rapide(Request $request): RedirectResponse
    {
        $marchand = $request->user()->marchand;
        $donnees = $request->validate([
            'm' => ['required', 'array'],
            'm.*.prix' => ['required', 'integer', 'min:1', 'max:100000000'],
            'm.*.quantite' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'm.*.disponible' => ['nullable', 'boolean'],
        ], [
            'm.*.prix.required' => __('Chaque marchandise doit garder un prix.'),
            'm.*.prix.integer' => __('Saisissez les prix en francs, sans virgule.'),
        ]);

        $marchandises = $marchand->marchandises()->whereIn('id', array_keys($donnees['m']))->get()->keyBy('id');
        $modifiees = 0;
        foreach ($donnees['m'] as $id => $valeurs) {
            $marchandise = $marchandises->get((int) $id);
            if (! $marchandise) {
                continue;
            }
            $marchandise->prix = (int) $valeurs['prix'];
            $marchandise->quantite = isset($valeurs['quantite']) && $valeurs['quantite'] !== '' ? (float) $valeurs['quantite'] : null;
            $marchandise->disponible = (bool) ($valeurs['disponible'] ?? false);
            if ($marchandise->isDirty()) {
                $modifiees++;
            }
            // Le marchand a relu ses prix en enregistrant la liste : ils sont confirmés (RG-19).
            $marchandise->prix_maj_le = now();
            $marchandise->save();
        }

        $delai = Marche::courant()->delai_prix_jours;

        return back()->with('succes', match (true) {
            $modifiees === 0 => __('Prix confirmés pour :jours jours.', ['jours' => $delai]),
            $modifiees === 1 => __('1 marchandise mise à jour, prix confirmés pour :jours jours.', ['jours' => $delai]),
            default => __(':n marchandises mises à jour, prix confirmés pour :jours jours.', ['n' => $modifiees, 'jours' => $delai]),
        });
    }

    public function basculer(Request $request, Marchandise $marchandise): RedirectResponse
    {
        $this->autoriser($request, $marchandise);
        $marchandise->disponible = ! $marchandise->disponible;
        if ($marchandise->disponible && $marchandise->quantite !== null && $marchandise->quantite <= 0) {
            return back()->with('erreur', __('Indiquez d\'abord la quantité en stock de « :designation ».', ['designation' => $marchandise->designation]));
        }
        $marchandise->save();

        return back()->with('succes', $marchandise->disponible
            ? __('« :designation » : disponible.', ['designation' => $marchandise->designation])
            : __('« :designation » : épuisée.', ['designation' => $marchandise->designation]));
    }

    /** Règles partagées avec la saisie par un agent (VIT-06). */
    public static function regles(Marchand $marchand): array
    {
        return [
            'categorie_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('actif', true)],
            'unite_id' => ['required', 'integer', Rule::exists('unites', 'id')->where('actif', true)],
            'designation' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'prix' => ['required', 'integer', 'min:1', 'max:100000000'],
            'quantite' => [$marchand->installation->avecStock() ? 'required' : 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'seuil_alerte' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'contenance' => ['nullable', 'numeric', 'min:0.001', 'max:100000'],
            'contenance_unite' => ['nullable', 'required_with:contenance', Rule::in(array_keys(Marchandise::BASES))],
            'photo' => ['nullable', 'image', 'max:8192'],
        ];
    }

    /** Sans poids ni volume saisi, l'unité de contenance choisie par défaut ne sert à rien. */
    public static function sansContenanceVide(array $donnees): array
    {
        if (blank($donnees['contenance'] ?? null)) {
            $donnees['contenance'] = null;
            $donnees['contenance_unite'] = null;
        }

        return $donnees;
    }

    public static function messages(): array
    {
        return [
            'quantite.required' => __('Pour une boutique ou un magasin, indiquez la quantité en stock.'),
            'prix.integer' => __('Saisissez le prix en francs, sans virgule.'),
            'prix.min' => __('Le prix doit être supérieur à zéro.'),
            'contenance_unite.required_with' => __('Précisez si ce poids est en kilos ou ce volume en litres.'),
            'contenance.numeric' => __('Saisissez un nombre, par exemple 2,5.'),
        ];
    }

    private function listes(Marchand $marchand): array
    {
        $marchand->loadMissing('categories');
        $categories = Categorie::actifs()->with(['enfants' => fn ($q) => $q->where('actif', true)])->racines()->get();

        return [
            'marchand' => $marchand,
            'categories' => $categories,
            'categoriesDuMarchand' => $marchand->categories->pluck('id')->all(),
            'unites' => Unite::actifs()->get(),
        ];
    }

    private function autoriser(Request $request, Marchandise $marchandise): void
    {
        abort_unless($marchandise->marchand_id === $request->user()->marchand->id, 404);
    }
}
