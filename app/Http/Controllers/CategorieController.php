<?php

namespace App\Http\Controllers;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Models\Categorie;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategorieController extends Controller
{
    public function index(): View
    {
        return view('public.categories', ['categories' => self::avecComptes()]);
    }

    public function show(Request $request, Categorie $categorie): View
    {
        abort_unless($categorie->actif, 404);
        $categorie->load(['enfants' => fn ($q) => $q->where('actif', true), 'parent']);
        $ids = $categorie->idsAvecEnfants();

        $requete = Marchand::actifs()
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids))
            ->with('zone')
            ->withCount(['marchandises' => fn (Builder $q) => $q->where('visible', true)]);

        if ($request->filled('secteur')) {
            $requete->whereHas('secteurs', fn (Builder $q) => $q->where('secteurs.id', $request->integer('secteur')));
        }
        if ($request->filled('type')) {
            $requete->whereHas('types', fn (Builder $q) => $q->where('types_commerce.id', $request->integer('type')));
        }
        if ($request->filled('zone')) {
            $requete->where('zone_id', $request->integer('zone'));
        }
        if ($request->boolean('present')) {
            $requete->presentsAujourdhui();
        }

        $marchands = $requete->orderBy('nom_commercial')->get();

        // Regroupement par mode d'installation : boutiques, étals, hangars… (ACC-05)
        $groupes = collect(Installation::cases())
            ->map(fn (Installation $i) => ['installation' => $i, 'marchands' => $marchands->where('installation', $i)->values()])
            ->filter(fn ($g) => $g['marchands']->isNotEmpty())
            ->values();

        $marchandises = Marchandise::enVente()
            ->whereIn('categorie_id', $ids)
            ->when($request->boolean('present'), fn (Builder $q) => $q->whereHas('marchand', fn (Builder $m) => $m->presentsAujourdhui()))
            ->with(['marchand.zone', 'unite'])
            ->orderBy('prix')
            ->limit(12)
            ->get();

        return view('public.categorie', [
            'categorie' => $categorie,
            'groupes' => $groupes,
            'total' => $marchands->count(),
            'marchandises' => $marchandises,
            'secteurs' => Secteur::actifs()->get(),
            'typesVente' => TypeCommerce::actifs()->deFamille(FamilleType::Vente)->get(),
            'typesStatut' => TypeCommerce::actifs()->deFamille(FamilleType::Statut)->get(),
            'zones' => Zone::actifs()->where('marche_id', Marche::courant()->id)->get(),
        ]);
    }

    /**
     * Catégories racines actives avec le nombre de marchands actifs,
     * sous-catégories comprises (ACC-04).
     *
     * @return Collection<int, Categorie>
     */
    public static function avecComptes(): Collection
    {
        $categories = Categorie::actifs()->racines()->with(['enfants' => fn ($q) => $q->where('actif', true)])->get();

        $liens = DB::table('categorie_marchand')
            ->join('marchands', 'marchands.id', '=', 'categorie_marchand.marchand_id')
            ->where('marchands.statut', 'actif')
            ->get(['categorie_marchand.categorie_id', 'categorie_marchand.marchand_id']);

        return $categories->each(function (Categorie $categorie) use ($liens) {
            $ids = [$categorie->id, ...$categorie->enfants->pluck('id')->all()];
            $categorie->setAttribute(
                'nombre_marchands',
                $liens->whereIn('categorie_id', $ids)->pluck('marchand_id')->unique()->count()
            );
        });
    }
}
