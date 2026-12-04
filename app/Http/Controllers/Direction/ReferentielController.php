<?php

namespace App\Http\Controllers\Direction;

use App\Enums\FamilleType;
use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Journal;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\QuartierLivraison;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Unite;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Listes de classement tenues par la direction (DIR-02) : secteurs, types,
 * catégories, zones et unités. Une valeur est désactivée, jamais supprimée (RG-04).
 */
class ReferentielController extends Controller
{
    public const LISTES = [
        'categories' => ['modele' => Categorie::class, 'titre' => 'Catégories', 'nouveau' => 'Nouvelle catégorie', 'compte' => 'marchands'],
        'secteurs' => ['modele' => Secteur::class, 'titre' => 'Secteurs', 'nouveau' => 'Nouveau secteur', 'compte' => 'marchands'],
        'types' => ['modele' => TypeCommerce::class, 'titre' => 'Types de commerce', 'nouveau' => 'Nouveau type', 'compte' => 'marchands'],
        'zones' => ['modele' => Zone::class, 'titre' => 'Zones du marché', 'nouveau' => 'Nouvelle zone', 'compte' => 'marchands'],
        'unites' => ['modele' => Unite::class, 'titre' => 'Unités de vente', 'nouveau' => 'Nouvelle unité', 'compte' => 'marchandises'],
        'quartiers' => ['modele' => QuartierLivraison::class, 'titre' => 'Quartiers de livraison', 'nouveau' => 'Nouveau quartier', 'compte' => 'livraisons'],
    ];

    public function index(string $liste): View
    {
        $config = $this->config($liste);
        $modele = $config['modele'];

        $elements = $modele::query()
            ->withCount($config['compte'])
            ->when($liste === 'categories', fn ($q) => $q->with('parent'))
            ->when(in_array($liste, ['zones', 'quartiers'], true), fn ($q) => $q->where('marche_id', Marche::courant()->id))
            ->ranges()
            ->get();

        if ($liste === 'categories') {
            // Les sous-catégories s'affichent sous leur catégorie parente.
            $racines = $elements->whereNull('parent_id');
            $elements = $racines->flatMap(fn ($r) => collect([$r])->merge($elements->where('parent_id', $r->id)))
                ->merge($elements->whereNotNull('parent_id')->whereNotIn('parent_id', $racines->pluck('id')));
        }

        return view('direction.listes.index', compact('liste', 'config', 'elements'));
    }

    public function create(string $liste): View
    {
        $config = $this->config($liste);

        return view('direction.listes.form', [
            'liste' => $liste,
            'config' => $config,
            'element' => new $config['modele'](['actif' => true, 'ordre' => 0]),
            'parents' => Categorie::racines()->ranges()->get(),
        ]);
    }

    public function store(Request $request, string $liste): RedirectResponse
    {
        $config = $this->config($liste);
        $donnees = $request->validate($this->regles($liste));
        $element = new $config['modele']($this->preparer($request, $liste, $donnees));
        if (in_array($liste, ['zones', 'quartiers'], true)) {
            $element->marche_id = Marche::courant()->id;
        }
        $element->actif = true;
        $element->save();

        Journal::ecrire('liste', $element, $config['titre'].' : ajout de « '.$element->nom.' »');

        return redirect()->route('direction.listes.index', $liste)->with('succes', '« '.$element->nom.' » ajouté.');
    }

    public function edit(string $liste, int $id): View
    {
        $config = $this->config($liste);

        return view('direction.listes.form', [
            'liste' => $liste,
            'config' => $config,
            'element' => $config['modele']::findOrFail($id),
            'parents' => Categorie::racines()->where('id', '!=', $id)->ranges()->get(),
        ]);
    }

    public function update(Request $request, string $liste, int $id): RedirectResponse
    {
        $config = $this->config($liste);
        $element = $config['modele']::findOrFail($id);
        $avant = $element->only(['nom']);
        $element->fill($this->preparer($request, $liste, $request->validate($this->regles($liste, $id))))->save();

        Journal::ecrire('liste', $element, $config['titre'].' : modification de « '.$element->nom.' »', $avant, $element->only(['nom']));

        return redirect()->route('direction.listes.index', $liste)->with('succes', '« '.$element->nom.' » enregistré.');
    }

    public function basculer(string $liste, int $id): RedirectResponse
    {
        $config = $this->config($liste);
        /** @var Model $element */
        $element = $config['modele']::findOrFail($id);
        $element->actif = ! $element->actif;
        $element->save();

        Journal::ecrire('liste', $element, $config['titre'].' : « '.$element->nom.' » '.($element->actif ? 'réactivé' : 'désactivé'));

        return back()->with('succes', '« '.$element->nom.' » '.($element->actif ? 'réactivé.' : 'désactivé : il n\'est plus proposé.'));
    }

    private function config(string $liste): array
    {
        abort_unless(array_key_exists($liste, self::LISTES), 404);

        return self::LISTES[$liste];
    }

    private function regles(string $liste, ?int $id = null): array
    {
        $regles = [
            'nom' => ['required', 'string', 'max:80'],
            'ordre' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];

        return $regles + match ($liste) {
            'categories' => [
                'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$id])],
                'pictogramme' => ['nullable', 'string', 'max:16'],
                'description' => ['nullable', 'string', 'max:200'],
                'premiere_necessite' => ['nullable', 'boolean'],
            ],
            'types' => ['famille' => ['required', Rule::enum(FamilleType::class)]],
            'quartiers' => [
                'frais' => ['required', 'integer', 'min:0', 'max:100000'],
                'description' => ['nullable', 'string', 'max:200'],
            ],
            'unites' => [
                'abreviation' => ['required', 'string', 'max:20'],
                'quantite_base' => ['nullable', 'numeric', 'min:0.001', 'max:100000'],
                'base' => ['nullable', Rule::in(array_keys(Marchandise::BASES))],
            ],
            default => ['description' => ['nullable', 'string', 'max:200']],
        };
    }

    private function preparer(Request $request, string $liste, array $donnees): array
    {
        $donnees['ordre'] = (int) ($donnees['ordre'] ?? 0);
        if ($liste === 'categories') {
            $donnees['premiere_necessite'] = $request->boolean('premiere_necessite');
        }
        if ($liste === 'unites' && blank($donnees['quantite_base'] ?? null)) {
            $donnees['quantite_base'] = null;
            $donnees['base'] = null;
        }

        return $donnees;
    }
}
