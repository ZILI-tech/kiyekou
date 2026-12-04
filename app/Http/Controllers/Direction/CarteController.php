<?php

namespace App\Http\Controllers\Direction;

use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Marche;
use App\Models\Marchand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Carte de tous les marchands, quel que soit leur statut (DIR-07). */
class CarteController extends Controller
{
    public function index(): View
    {
        return view('direction.carte', [
            'marche' => Marche::courant(),
            'categories' => Categorie::actifs()->racines()->get(),
            'statuts' => StatutMarchand::cases(),
        ]);
    }

    public function donnees(Request $request): JsonResponse
    {
        $requete = Marchand::with(['zone', 'categories']);

        if ($request->filled('categorie') && ($categorie = Categorie::find($request->integer('categorie')))) {
            $ids = $categorie->idsAvecEnfants();
            $requete->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids));
        }
        if ($request->filled('statut')) {
            $requete->where('statut', (string) $request->input('statut'));
        }

        return response()->json($requete->get()->map(fn (Marchand $m) => [
            'id' => $m->id,
            'nom' => $m->nom_commercial,
            'lat' => $m->latitude,
            'lng' => $m->longitude,
            'installation' => $m->installation->libelle(),
            'emplacement' => $m->emplacement(),
            'statut' => $m->statut->value,
            'statut_libelle' => $m->statut->libelle(),
            'pictogramme' => $m->categories->first()?->pictogramme,
            'url' => route('direction.marchands.show', $m),
        ]));
    }
}
