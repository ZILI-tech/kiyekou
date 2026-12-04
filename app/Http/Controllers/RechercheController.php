<?php

namespace App\Http\Controllers;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Models\Categorie;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Recherche;
use App\Models\Synonyme;
use App\Models\TypeCommerce;
use App\Models\VisiteMarchand;
use App\Models\Zone;
use App\Services\Catalogue;
use App\Support\Geo;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RechercheController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $mots = Texte::mots($q);
        $lat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
        $lng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
        $avecPosition = $lat !== null && $lng !== null;
        $tri = match (true) {
            $request->input('tri') === 'proximite' && $avecPosition => 'proximite',
            $request->input('tri') === 'kilo' => 'kilo',
            default => 'prix',
        };
        $filtres = $request->only(['categorie', 'zone', 'installation', 'vente', 'ppn', 'present']);
        $actif = $mots !== [] || array_filter($filtres) !== [];

        $marchandises = collect();
        $autresMarchands = collect();

        if ($actif) {
            $requete = Catalogue::offres($q)->with(['marchand.zone', 'unite', 'categorie']);
            if ($request->filled('categorie') && ($categorie = Categorie::find($request->integer('categorie')))) {
                $requete->whereIn('categorie_id', $categorie->idsAvecEnfants());
            }
            if ($request->filled('zone')) {
                $requete->whereHas('marchand', fn (Builder $m) => $m->where('zone_id', $request->integer('zone')));
            }
            if ($request->filled('installation')) {
                $requete->whereHas('marchand', fn (Builder $m) => $m->where('installation', (string) $request->input('installation')));
            }
            if ($request->filled('vente')) {
                $requete->whereHas('marchand.types', fn (Builder $t) => $t->where('types_commerce.id', $request->integer('vente')));
            }
            if ($request->boolean('ppn')) {
                $requete->premiereNecessite();
            }
            if ($request->boolean('present')) {
                $requete->whereHas('marchand', fn (Builder $m) => $m->presentsAujourdhui());
            }

            $marchandises = $requete->orderBy('prix')->limit(120)->get();

            if ($avecPosition) {
                $marchandises->each(fn (Marchandise $m) => $m->setAttribute(
                    'distance',
                    Geo::distance($lat, $lng, $m->marchand->latitude, $m->marchand->longitude)
                ));
                if ($tri === 'proximite') {
                    $marchandises = $marchandises->sortBy('distance')->values();
                }
            }

            // Prix ramenés au kilo ou au litre (REC-09) : les offres comparables d'abord, les autres ensuite.
            $comparables = $marchandises->filter(fn (Marchandise $m) => $m->prixReference() !== null)->count();
            if ($tri === 'kilo') {
                $marchandises = $marchandises->sortBy(fn (Marchandise $m) => ($r = $m->prixReference())
                    ? [0, $r['base'], $r['prix']]
                    : [1, '', $m->prix])->values();
            }

            // Marchands dont les catégories ou le texte « Je vends aussi » correspondent,
            // sans marchandise affichée pour cette recherche (REC-06).
            if ($mots !== []) {
                $requeteMarchands = Marchand::actifs()
                    ->with(['zone', 'categories'])
                    ->whereNotIn('id', $marchandises->pluck('marchand_id')->unique());
                Catalogue::filtrer($requeteMarchands, 'recherche', Catalogue::variantes($q));
                if ($request->boolean('present')) {
                    $requeteMarchands->presentsAujourdhui();
                }
                $autresMarchands = $requeteMarchands->orderBy('nom_commercial')->limit(30)->get();
            }

            if ($mots !== []) {
                $this->compter($request, $q, $marchandises->count(), $marchandises->pluck('marchand_id')->merge($autresMarchands->pluck('id')));
            }
        }

        return view('public.recherche', [
            'q' => $q,
            'actif' => $actif,
            'tri' => $tri,
            'comparables' => $comparables ?? 0,
            'avecPosition' => $avecPosition,
            'lat' => $lat,
            'lng' => $lng,
            'marchandises' => $marchandises,
            'autresMarchands' => $autresMarchands,
            'frequentes' => $actif ? collect() : Recherche::frequentes(10),
            'categories' => Categorie::actifs()->racines()->get(),
            'zones' => Zone::actifs()->where('marche_id', Marche::courant()->id)->get(),
            'installations' => Installation::cases(),
            'typesVente' => TypeCommerce::actifs()->deFamille(FamilleType::Vente)->get(),
        ]);
    }

    /**
     * Suggestions pendant la frappe (REC-08) : marchandises en vente, rayons,
     * recherches fréquentes et noms du dictionnaire. Sans saisie : les recherches fréquentes.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $saisie = implode(' ', Texte::mots($q));
        if ($saisie === '') {
            return response()->json(['titre' => __('Recherches fréquentes'), 'suggestions' => Recherche::frequentes(6)
                ->map(fn (Recherche $r) => ['texte' => $r->libelle, 'type' => 'frequente', 'url' => route('recherche', ['q' => $r->libelle])])
                ->values()]);
        }

        $suggestions = collect();

        // Désignations des marchandises en vente, celles qui commencent par la saisie d'abord.
        Catalogue::offres($q)->limit(60)->pluck('designation')
            ->unique(fn (string $d) => Texte::normaliser($d))
            ->sortBy(fn (string $d) => [str_starts_with(Texte::normaliser($d), $saisie) ? 0 : 1, mb_strlen($d)])
            ->take(5)
            ->each(fn (string $d) => $suggestions->push(['texte' => $d, 'type' => 'produit', 'url' => route('recherche', ['q' => $d])]));

        Categorie::actifs()->get()
            ->filter(fn (Categorie $c) => Catalogue::correspond(Texte::normaliser($c->nom), $q))
            ->take(2)
            ->each(fn (Categorie $c) => $suggestions->push(['texte' => $c->nom, 'type' => 'rayon', 'url' => route('categories.show', $c)]));

        Recherche::query()
            ->where('marche_id', Marche::courant()->id)
            ->where('resultats', '>', 0)
            ->where('terme', 'like', $saisie.'%')
            ->orderByDesc('nombre')
            ->limit(3)
            ->get()
            ->each(fn (Recherche $r) => $suggestions->push(['texte' => $r->libelle, 'type' => 'frequente', 'url' => route('recherche', ['q' => $r->libelle])]));

        // Un nom du dictionnaire (« cacahuète ») mène à la recherche de son équivalent.
        Synonyme::query()
            ->where('marche_id', Marche::courant()->id)
            ->where('actif', true)
            ->where(fn (Builder $b) => $b->where('terme_normalise', 'like', $saisie.'%')->orWhere('equivalent_normalise', 'like', $saisie.'%'))
            ->limit(3)
            ->get()
            ->each(function (Synonyme $s) use ($suggestions, $saisie) {
                $texte = str_starts_with($s->terme_normalise, $saisie) ? $s->terme : $s->equivalent;
                $suggestions->push(['texte' => $texte, 'type' => 'produit', 'url' => route('recherche', ['q' => $texte])]);
            });

        return response()->json([
            'titre' => null,
            'suggestions' => $suggestions
                ->unique(fn (array $s) => Str::lower(Texte::normaliser($s['texte'])).$s['type'])
                ->take(8)
                ->values(),
        ]);
    }

    /**
     * Recherche fréquente et apparitions des marchands (MAR-06), une fois par recherche
     * et par visiteur : changer le tri ou les filtres ne compte pas deux fois.
     */
    private function compter(Request $request, string $q, int $resultats, iterable $marchandIds): void
    {
        $terme = implode(' ', Texte::mots($q));
        $deja = $request->session()->get('recherches_comptees', []);
        if (in_array($terme, $deja, true)) {
            return;
        }
        $request->session()->put('recherches_comptees', array_slice([...$deja, $terme], -30));

        Recherche::noter($q, $resultats);
        VisiteMarchand::compter($marchandIds, VisiteMarchand::APPARITIONS);
    }
}
