<?php

namespace App\Services;

use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\ProduitSuivi;
use App\Models\RelevePrix;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Suivi des prix des produits de première nécessité (DIR-12) : un relevé par jour et par produit,
 * regroupé par semaine en moyenne, minimum et maximum. Seuls les prix à jour comptent (RG-17).
 */
class SuiviPrix
{
    /** Prix comparables d'un produit aujourd'hui, ramenés au kilo, au litre ou à l'unité choisie. */
    public static function prixDuJour(ProduitSuivi $produit): Collection
    {
        $offres = Catalogue::offres($produit->mot_cle)->prixAJour()->with('unite')->get();

        return $offres->map(function (Marchandise $m) use ($produit) {
            if ($produit->base !== null) {
                $reference = $m->prixReference();

                return $reference && $reference['base'] === $produit->base ? $reference['prix'] : null;
            }
            if ($produit->unite_id !== null) {
                return $m->unite_id === $produit->unite_id ? $m->prix : null;
            }

            return $m->prix;
        })->filter(fn ($prix) => $prix !== null && $prix > 0)->values();
    }

    /** Relevé du jour pour chaque produit suivi ; refait sans doublon si on le relance. */
    public static function relever(?Carbon $jour = null): int
    {
        $jour = ($jour ?? today())->copy()->startOfDay();
        $releves = 0;

        ProduitSuivi::actifs()->where('marche_id', Marche::courant()->id)->with('unite')->get()
            ->each(function (ProduitSuivi $produit) use ($jour, &$releves) {
                $prix = self::prixDuJour($produit);
                if ($prix->isEmpty()) {
                    return;
                }
                RelevePrix::updateOrCreate(
                    ['produit_suivi_id' => $produit->id, 'jour' => $jour->toDateString()],
                    [
                        'prix_moyen' => (int) round($prix->avg()),
                        'prix_min' => (int) $prix->min(),
                        'prix_max' => (int) $prix->max(),
                        'offres' => $prix->count(),
                    ],
                );
                $releves++;
            });

        return $releves;
    }

    /** Sans tâche planifiée (poste de développement), la page de suivi fait le relevé du jour elle-même. */
    public static function releverSiBesoin(): void
    {
        $dejaFait = RelevePrix::whereDate('jour', today()->toDateString())
            ->whereIn('produit_suivi_id', ProduitSuivi::actifs()->pluck('id'))
            ->exists();
        if (! $dejaFait) {
            self::relever();
        }
    }

    /**
     * Semaines d'un produit, de la plus ancienne à la plus récente : moyenne des relevés,
     * prix le plus bas et le plus haut vus dans la semaine.
     *
     * @return Collection<int, array{debut: Carbon, moyenne: ?int, min: ?int, max: ?int, offres: int}>
     */
    public static function semaines(ProduitSuivi $produit, int $nombre = 12): Collection
    {
        $debut = today()->startOfWeek()->subWeeks($nombre - 1);
        $releves = $produit->releves()->whereDate('jour', '>=', $debut->toDateString())->orderBy('jour')->get()
            ->groupBy(fn (RelevePrix $r) => $r->jour->copy()->startOfWeek()->toDateString());

        return collect(range(0, $nombre - 1))->map(function (int $i) use ($debut, $releves) {
            $semaine = $debut->copy()->addWeeks($i);
            $jours = $releves->get($semaine->toDateString(), collect());

            return [
                'debut' => $semaine,
                'moyenne' => $jours->isEmpty() ? null : (int) round($jours->avg('prix_moyen')),
                'min' => $jours->isEmpty() ? null : (int) $jours->min('prix_min'),
                'max' => $jours->isEmpty() ? null : (int) $jours->max('prix_max'),
                'offres' => (int) $jours->max('offres'),
            ];
        });
    }

    /** Variation de la moyenne entre les deux dernières semaines relevées, en pour cent. */
    public static function variation(Collection $semaines): ?float
    {
        $relevees = $semaines->whereNotNull('moyenne')->values();
        if ($relevees->count() < 2) {
            return null;
        }
        $avant = $relevees[$relevees->count() - 2]['moyenne'];
        $maintenant = $relevees->last()['moyenne'];

        return $avant > 0 ? round(($maintenant - $avant) / $avant * 100, 1) : null;
    }
}
