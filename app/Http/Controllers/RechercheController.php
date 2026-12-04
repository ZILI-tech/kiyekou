<?php

namespace App\Http\Controllers;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Models\Categorie;
use App\Models\Marche;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\TypeCommerce;
use App\Models\Zone;
use App\Support\Geo;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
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
        $tri = $request->input('tri') === 'proximite' && $avecPosition ? 'proximite' : 'prix';
        $filtres = $request->only(['categorie', 'zone', 'installation', 'vente', 'ppn']);
        $actif = $mots !== [] || array_filter($filtres) !== [];

        $marchandises = collect();
        $autresMarchands = collect();

        if ($actif) {
            $requete = Marchandise::enVente()->with(['marchand.zone', 'unite', 'categorie']);
            foreach ($mots as $mot) {
                $requete->where('marchandises.recherche', 'like', '%'.$mot.'%');
            }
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

            // Marchands dont les catégories ou le texte « Je vends aussi » correspondent,
            // sans marchandise affichée pour cette recherche (REC-06).
            if ($mots !== []) {
                $requeteMarchands = Marchand::actifs()
                    ->with(['zone', 'categories'])
                    ->whereNotIn('id', $marchandises->pluck('marchand_id')->unique());
                foreach ($mots as $mot) {
                    $requeteMarchands->where('recherche', 'like', '%'.$mot.'%');
                }
                $autresMarchands = $requeteMarchands->orderBy('nom_commercial')->limit(30)->get();
            }
        }

        return view('public.recherche', [
            'q' => $q,
            'actif' => $actif,
            'tri' => $tri,
            'avecPosition' => $avecPosition,
            'lat' => $lat,
            'lng' => $lng,
            'marchandises' => $marchandises,
            'autresMarchands' => $autresMarchands,
            'categories' => Categorie::actifs()->racines()->get(),
            'zones' => Zone::actifs()->where('marche_id', Marche::courant()->id)->get(),
            'installations' => Installation::cases(),
            'typesVente' => TypeCommerce::actifs()->deFamille(FamilleType::Vente)->get(),
        ]);
    }
}
