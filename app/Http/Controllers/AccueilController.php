<?php

namespace App\Http\Controllers;

use App\Enums\Sexe;
use App\Models\Annonce;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Plat;
use App\Support\Texte;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccueilController extends Controller
{
    public function index(): View
    {
        $marche = Marche::courant();

        $chiffres = [
            'marchands' => Marchand::actifs()->count(),
            'revendeuses' => Marchand::actifs()->where('sexe', Sexe::Femme->value)->count(),
            'revendeurs' => Marchand::actifs()->where('sexe', Sexe::Homme->value)->count(),
            'marchandises' => Marchandise::enVente()->count(),
        ];

        // Produits de première nécessité regroupés par leur premier mot (« Riz », « Huile »…), avec le prix le plus bas (ACC-03).
        $premieresNecessites = Marchandise::enVente()->premiereNecessite()
            ->with('unite')
            ->get()
            ->groupBy(fn (Marchandise $m) => Texte::normaliser(Str::before(trim($m->designation).' ', ' ')))
            ->map(fn ($groupe) => [
                'nom' => Str::ucfirst(Str::before(trim($groupe->first()->designation).' ', ' ')),
                'prix_min' => $groupe->min('prix'),
                'offres' => $groupe->count(),
            ])
            ->sortByDesc('offres')
            ->take(10)
            ->values();

        return view('public.accueil', [
            'marche' => $marche,
            'chiffres' => $chiffres,
            'premieresNecessites' => $premieresNecessites,
            'categories' => CategorieController::avecComptes(),
            'plats' => Plat::where('marche_id', $marche->id)->where('actif', true)->orderBy('ordre')->orderBy('nom')->limit(6)->get(),
            'annonces' => Annonce::where('marche_id', $marche->id)->where('publique', true)->enCours()->orderBy('debut_le')->get(),
        ]);
    }
}
