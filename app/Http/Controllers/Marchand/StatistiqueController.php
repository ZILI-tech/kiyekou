<?php

namespace App\Http\Controllers\Marchand;

use App\Enums\StatutCommande;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Vente;
use App\Models\VisiteMarchand;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Ventes par jour sur 7 jours et par semaine sur 8 semaines (MAR-04). */
class StatistiqueController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        $debut = now()->startOfWeek(CarbonInterface::MONDAY)->subWeeks(7);

        $ventes = Vente::where('marchand_id', $marchand->id)
            ->where('vendu_le', '>=', $debut)
            ->get(['montant', 'vendu_le', 'origine']);

        $jours = collect(range(6, 0))->map(function (int $decalage) use ($ventes) {
            $jour = now()->subDays($decalage)->startOfDay();
            $duJour = $ventes->filter(fn ($v) => $v->vendu_le->isSameDay($jour));

            return [
                'libelle' => $decalage === 0 ? __("Aujourd'hui") : ucfirst($jour->translatedFormat('D j')),
                'court' => $decalage === 0 ? __('Auj.') : ucfirst($jour->translatedFormat('D')),
                'montant' => (int) $duJour->sum('montant'),
                'nombre' => $duJour->count(),
            ];
        });

        $semaines = collect(range(7, 0))->map(function (int $decalage) use ($ventes) {
            $lundi = now()->startOfWeek(CarbonInterface::MONDAY)->subWeeks($decalage);
            $dimanche = $lundi->copy()->endOfWeek(CarbonInterface::SUNDAY);
            $deLaSemaine = $ventes->filter(fn ($v) => $v->vendu_le->between($lundi, $dimanche));

            return [
                'libelle' => $decalage === 0 ? __('Cette semaine') : __('Sem. du :date', ['date' => $lundi->translatedFormat('j M')]),
                'court' => $decalage === 0 ? __('Cette') : 'S-'.$decalage,
                'montant' => (int) $deLaSemaine->sum('montant'),
                'nombre' => $deLaSemaine->count(),
            ];
        });

        $commandesSemaine = Commande::where('marchand_id', $marchand->id)
            ->where('created_at', '>=', now()->startOfWeek(CarbonInterface::MONDAY))
            ->get(['statut']);

        $partCommandes = $ventes->where('vendu_le', '>=', now()->startOfWeek(CarbonInterface::MONDAY));

        return view('marchand.statistiques', [
            'jours' => $jours,
            'semaines' => $semaines,
            'commandesRecues' => $commandesSemaine->count(),
            'commandesLivrees' => $commandesSemaine->where('statut', StatutCommande::Livree)->count(),
            'commandesPerdues' => $commandesSemaine->whereIn('statut', [StatutCommande::Annulee, StatutCommande::Expiree])->count(),
            'montantCommandes' => (int) $partCommandes->where('origine', Vente::COMMANDE)->sum('montant'),
            'montantDirect' => (int) $partCommandes->where('origine', Vente::DIRECTE)->sum('montant'),
            // Lot 2 : visibilité jour par jour (MAR-06) et marchandises les plus vendues (MAR-07).
            'visibilite' => TableauController::visibilite($marchand->id),
            'visites' => $this->visites($marchand->id),
            'meilleures' => TableauController::meilleuresVentes($marchand->id, now()->subDays(29)->startOfDay(), 5),
        ]);
    }

    /** @return Collection<int, array{libelle: string, vues: int, apparitions: int}> */
    private function visites(int $marchandId): Collection
    {
        $lignes = VisiteMarchand::where('marchand_id', $marchandId)
            ->where('jour', '>=', now()->subDays(6)->toDateString())
            ->get()
            ->keyBy(fn (VisiteMarchand $v) => $v->jour->toDateString());

        return collect(range(6, 0))->map(function (int $decalage) use ($lignes) {
            $jour = now()->subDays($decalage);
            $ligne = $lignes->get($jour->toDateString());

            return [
                'libelle' => $decalage === 0 ? __("Aujourd'hui") : ucfirst($jour->translatedFormat('l j')),
                'vues' => (int) ($ligne->vues ?? 0),
                'apparitions' => (int) ($ligne->apparitions ?? 0),
            ];
        });
    }
}
