<?php

namespace App\Http\Controllers\Marchand;

use App\Enums\StatutCommande;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Vente;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableauController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        Commande::expirerEnRetard();

        $compteurs = Commande::where('marchand_id', $marchand->id)
            ->ouvertes()
            ->selectRaw('statut, count(*) as nombre')
            ->groupBy('statut')
            ->pluck('nombre', 'statut');

        $ventes = Vente::where('marchand_id', $marchand->id);
        $aujourdhui = now()->startOfDay();
        $debutSemaine = now()->startOfWeek(CarbonInterface::MONDAY);

        $jour = (clone $ventes)->where('vendu_le', '>=', $aujourdhui);
        $semaine = (clone $ventes)->where('vendu_le', '>=', $debutSemaine);
        $memeJourSemainePassee = (clone $ventes)->whereBetween('vendu_le', [
            $aujourdhui->copy()->subWeek(),
            now()->subWeek(),
        ])->sum('montant');

        $nombreSemaine = (clone $semaine)->count();

        return view('marchand.tableau', [
            'marchand' => $marchand,
            'nouvelles' => (int) ($compteurs[StatutCommande::Nouvelle->value] ?? 0),
            'enPreparation' => (int) ($compteurs[StatutCommande::EnPreparation->value] ?? 0),
            'pretes' => (int) ($compteurs[StatutCommande::Prete->value] ?? 0),
            'ventesJour' => (int) (clone $jour)->sum('montant'),
            'nombreJour' => (clone $jour)->count(),
            'memeJourSemainePassee' => (int) $memeJourSemainePassee,
            'ventesSemaine' => (int) (clone $semaine)->sum('montant'),
            'nombreSemaine' => $nombreSemaine,
            'panierMoyen' => $nombreSemaine > 0 ? (int) round((clone $semaine)->sum('montant') / $nombreSemaine) : 0,
            'dernieres' => Commande::where('marchand_id', $marchand->id)->ouvertes()->withCount('lignes')->oldest()->limit(5)->get(),
        ]);
    }
}
