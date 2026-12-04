<?php

namespace App\Http\Controllers\Marchand;

use App\Enums\StatutCommande;
use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Commande;
use App\Models\LigneVente;
use App\Models\Marche;
use App\Models\Vente;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
            // Annonces de la direction encore non lues (DIR-13).
            'annonces' => Annonce::pour($marchand)->enCours()->nonLuesPar($request->user())->orderByDesc('debut_le')->get(),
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
            // Lot 2 : visibilité (MAR-06), meilleures ventes et stock (MAR-07), prix à confirmer (RG-19).
            'visibilite' => self::visibilite($marchand->id),
            'meilleures' => self::meilleuresVentes($marchand->id, $debutSemaine, 3),
            'alertesStock' => $marchand->marchandises()->with('unite')->where('visible', true)
                ->where(fn ($q) => $q->where('disponible', false)->orWhere(fn ($b) => $b->whereNotNull('seuil_alerte')->whereColumn('quantite', '<=', 'seuil_alerte')))
                ->orderBy('designation')->get(),
            'prixAConfirmer' => $marchand->marchandises()->where('visible', true)
                ->where(fn ($q) => $q->whereNull('prix_maj_le')->orWhere('prix_maj_le', '<', Marche::courant()->limitePrixAJour()))->count(),
        ]);
    }

    /**
     * Vues de la vitrine et apparitions dans la recherche, cette semaine et la précédente.
     *
     * @return array{vues: int, apparitions: int, vues_avant: int, apparitions_avant: int}
     */
    public static function visibilite(int $marchandId): array
    {
        $lundi = now()->startOfWeek(CarbonInterface::MONDAY);
        $somme = fn ($du, $au) => DB::table('visites_marchands')->where('marchand_id', $marchandId)
            ->whereBetween('jour', [$du->toDateString(), $au->toDateString()])
            ->selectRaw('coalesce(sum(vues), 0) as vues, coalesce(sum(apparitions), 0) as apparitions')->first();
        $cette = $somme($lundi, now());
        $avant = $somme($lundi->copy()->subWeek(), $lundi->copy()->subDay());

        return [
            'vues' => (int) $cette->vues,
            'apparitions' => (int) $cette->apparitions,
            'vues_avant' => (int) $avant->vues,
            'apparitions_avant' => (int) $avant->apparitions,
        ];
    }

    /** Marchandises les plus vendues depuis une date, en montant (MAR-07). */
    public static function meilleuresVentes(int $marchandId, \DateTimeInterface $depuis, int $nombre): Collection
    {
        return LigneVente::query()
            ->join('ventes', 'ventes.id', '=', 'vente_lignes.vente_id')
            ->where('ventes.marchand_id', $marchandId)
            ->where('ventes.vendu_le', '>=', $depuis)
            ->whereNotNull('vente_lignes.marchandise_id')
            ->groupBy('vente_lignes.marchandise_id')
            ->selectRaw('vente_lignes.marchandise_id, sum(vente_lignes.quantite) as quantite, sum(vente_lignes.montant) as montant')
            ->orderByDesc('montant')
            ->limit($nombre)
            ->with('marchandise.unite')
            ->get()
            ->filter(fn (LigneVente $ligne) => $ligne->marchandise !== null)
            ->values();
    }
}
