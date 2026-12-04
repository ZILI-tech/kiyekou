<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Marche;
use App\Models\Marchand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('public.plan', [
            'marche' => Marche::courant(),
            'categories' => Categorie::actifs()->racines()->get(),
        ]);
    }

    /** Marchands actifs à placer sur le plan, filtrables par catégorie (ACC-07). */
    public function donnees(Request $request): JsonResponse
    {
        $requete = Marchand::actifs()->with(['zone', 'categories']);

        if ($request->filled('categorie') && ($categorie = Categorie::find($request->integer('categorie')))) {
            $ids = $categorie->idsAvecEnfants();
            $requete->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids));
        }

        return response()->json($requete->get()->map(fn (Marchand $m) => [
            'id' => $m->id,
            'nom' => $m->nom_commercial,
            'lat' => $m->latitude,
            'lng' => $m->longitude,
            'installation' => $m->installation->libelle(),
            'emplacement' => $m->emplacement(),
            'pictogramme' => $m->categories->first()?->pictogramme,
            'url' => route('vitrine', $m),
        ]));
    }
}
