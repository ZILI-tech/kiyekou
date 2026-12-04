<?php

namespace App\Services;

use App\Models\IngredientPlat;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Plat;
use App\Services\Assistant\LigneProposee;
use App\Services\Assistant\Proposition;
use App\Support\Geo;
use Illuminate\Support\Collection;

/**
 * Assistant budget (section 9 du cahier des charges) : pour un budget et un plat, propose un
 * panier de marchandises disponibles au marché, aux prix affichés, sans dépasser le budget.
 *
 * 1. Pour chaque ingrédient, l'offre la moins chère (ou la plus proche) parmi les marchandises
 *    disponibles de marchands actifs dont le prix a moins de 14 jours (RG-17).
 * 2. La quantité minimale de chaque ingrédient essentiel ; si le budget n'y suffit pas,
 *    le budget minimum est annoncé (BUD-05).
 * 3. Le reste réparti selon les parts indicatives, puis les ingrédients facultatifs tant
 *    qu'il reste de l'argent ; ce qui reste encore va aux ingrédients les moins servis
 *    par rapport à leur part. Le total ne dépasse jamais le budget (BUD-04).
 */
class AssistantBudget
{
    public const PROCHE = 'proche';

    public const PRIX = 'prix';

    /** @return Collection<int, Plat> plats actifs dont le nom ou les mots-clés correspondent à la saisie */
    public static function platsPour(?string $saisie): Collection
    {
        $variantes = Catalogue::variantes($saisie);
        if ($variantes === []) {
            return collect();
        }
        $requete = Plat::query()->where('marche_id', Marche::courant()->id)->where('actif', true);

        return Catalogue::filtrer($requete, 'recherche', $variantes)->orderBy('ordre')->orderBy('nom')->get();
    }

    /**
     * Panier pour un plat. Les quantités minimales de la fiche sont prévues pour $plat->personnes ;
     * elles suivent le nombre de personnes demandé (BUD-08).
     */
    public static function pourPlat(Plat $plat, int $budget, ?float $lat = null, ?float $lng = null, string $preference = self::PRIX, ?int $personnes = null): Proposition
    {
        $personnes ??= $plat->personnes;
        $facteur = $personnes / max(1, $plat->personnes);
        $ingredients = $plat->ingredients()->get()->map(fn (IngredientPlat $i) => [
            'libelle' => $i->libelle,
            'mot_cle' => $i->mot_cle,
            'essentiel' => $i->essentiel,
            'part' => $i->part,
            'minimum' => self::minimumPour($i->quantite_min > 0 ? $i->quantite_min : 1.0, $facteur),
        ]);

        return self::calculer($ingredients, $budget, $plat, null, $lat, $lng, $preference, $personnes);
    }

    /** Minimum d'une fiche ramené au nombre de personnes, arrondi au pas de vente (½ bol, 1 sachet…). */
    public static function minimumPour(float $minimum, float $facteur): float
    {
        if (abs($facteur - 1) < 0.0001) {
            return $minimum;
        }
        $pas = $minimum < 1 ? $minimum : 1.0;

        return max($pas, ceil(round($minimum * $facteur / $pas, 6)) * $pas);
    }

    /** Sans fiche plat : autant d'unités du produit que le budget le permet. */
    public static function pourProduit(string $saisie, int $budget, ?float $lat = null, ?float $lng = null, string $preference = self::PRIX): Proposition
    {
        $libelle = trim(preg_replace('/\s+/', ' ', $saisie));
        $ingredients = collect([[
            'libelle' => mb_strtoupper(mb_substr($libelle, 0, 1)).mb_substr($libelle, 1),
            'mot_cle' => $libelle,
            'essentiel' => true,
            'part' => 100,
            'minimum' => 1.0,
        ]]);

        return self::calculer($ingredients, $budget, null, $libelle, $lat, $lng, $preference);
    }

    /** @param  Collection<int, array{libelle: string, mot_cle: string, essentiel: bool, part: int, minimum: float}>  $ingredients */
    private static function calculer(Collection $ingredients, int $budget, ?Plat $plat, ?string $produit, ?float $lat, ?float $lng, string $preference, ?int $personnes = null): Proposition
    {
        $avecPosition = $lat !== null && $lng !== null;
        $parProximite = $avecPosition && $preference === self::PROCHE;
        $parts = $ingredients->sum('part');
        $poids = fn (array $i) => $parts > 0 ? $i['part'] / $parts : 1 / max(1, $ingredients->count());

        $lignes = [];
        $manquants = [];
        $marchandsRetenus = [];

        // Les essentiels d'abord : leurs marchands servent à départager les offres au même prix,
        // pour passer chez le moins de vendeurs possible.
        $ordonnes = $ingredients->values()->map(fn ($i, $n) => $i + ['n' => $n])
            ->sortBy(fn ($i) => [$i['essentiel'] ? 0 : 1, $i['n']])->values();

        foreach ($ordonnes as $ingredient) {
            $offres = Catalogue::offres($ingredient['mot_cle'])
                ->prixAJour()
                ->with(['marchand.zone', 'unite'])
                ->orderBy('prix')
                ->limit(40)
                ->get();

            if ($offres->isEmpty()) {
                $manquants[] = ['libelle' => $ingredient['libelle'], 'essentiel' => $ingredient['essentiel']];

                continue;
            }

            if ($avecPosition) {
                $offres->each(fn (Marchandise $m) => $m->setAttribute('distance', Geo::distance($lat, $lng, $m->marchand->latitude, $m->marchand->longitude)));
            }
            $offres = $offres->sortBy(fn (Marchandise $m) => $parProximite
                ? [$m->getAttribute('distance'), $m->prix]
                : [$m->prix, in_array($m->marchand_id, $marchandsRetenus, true) ? 0 : 1, $m->getAttribute('distance') ?? 0, $m->id]
            )->values();

            $ligne = new LigneProposee(
                cle: 'i'.$ingredient['n'],
                libelle: $ingredient['libelle'],
                essentiel: $ingredient['essentiel'],
                part: (int) $ingredient['part'],
                minimum: (float) $ingredient['minimum'],
                choix: $offres->first(),
                offres: $offres->take(12)->values(),
            );
            if ($ligne->essentiel) {
                $marchandsRetenus[] = $ligne->choix->marchand_id;
            }
            $lignes[] = $ligne;
        }

        $essentiels = array_values(array_filter($lignes, fn (LigneProposee $l) => $l->essentiel));
        $facultatifs = array_values(array_filter($lignes, fn (LigneProposee $l) => ! $l->essentiel));
        $total = fn () => array_sum(array_map(fn (LigneProposee $l) => $l->retenue ? $l->montant() : 0, $lignes));

        // 1. Quantité minimale de chaque essentiel.
        foreach ($essentiels as $ligne) {
            $ligne->quantite = $ligne->minimum;
            $ligne->retenue = true;
        }
        $minimum = $total();
        if ($minimum > $budget) {
            foreach ($facultatifs as $ligne) {
                $ligne->quantite = $ligne->minimum;
            }

            return new Proposition($budget, $plat, $produit, self::ordonner($lignes), $manquants, false, $minimum, $personnes);
        }

        // 2. Le reste selon les parts indicatives, la plus grande part d'abord.
        $parPart = fn (array $l) => collect($l)->sortByDesc(fn (LigneProposee $x) => $x->part)->values();
        foreach ($parPart($essentiels) as $ligne) {
            self::completer($ligne, $budget * $poids(['part' => $ligne->part]), $budget, $total);
        }

        // 3. Les facultatifs tant qu'il reste de l'argent.
        foreach ($parPart($facultatifs) as $ligne) {
            $ligne->quantite = $ligne->minimum;
            if ($total() + $ligne->montant() <= $budget) {
                $ligne->retenue = true;
                self::completer($ligne, $budget * $poids(['part' => $ligne->part]), $budget, $total);
            }
        }

        // 4. Ce qui reste encore va, unité par unité, aux ingrédients les moins servis par rapport
        //    à leur part : avec 5 000 F, une deuxième igname plutôt que 1 800 F inutilisés.
        for ($tour = 0; $tour < 500; $tour++) {
            $candidat = null;
            $plusFaible = 1.0;
            foreach ($lignes as $ligne) {
                $cible = $budget * $poids(['part' => $ligne->part]);
                if (! $ligne->retenue || $cible <= 0) {
                    continue;
                }
                $ratio = $ligne->montant() / $cible;
                $suivante = round($ligne->quantite + $ligne->pas(), 2);
                if ($ratio < $plusFaible && $total() - $ligne->montant() + $ligne->montant($suivante) <= $budget) {
                    $plusFaible = $ratio;
                    $candidat = $ligne;
                }
            }
            if (! $candidat) {
                break;
            }
            $candidat->quantite = round($candidat->quantite + $candidat->pas(), 2);
        }

        return new Proposition($budget, $plat, $produit, self::ordonner($lignes), $manquants, true, null, $personnes);
    }

    /** Ajoute des unités jusqu'à la part visée, sans dépasser le budget. */
    private static function completer(LigneProposee $ligne, float $cible, int $budget, \Closure $total): void
    {
        $pas = $ligne->pas();
        while (true) {
            $suivante = round($ligne->quantite + $pas, 2);
            if ($ligne->montant($suivante) > $cible + 0.5) {
                return;
            }
            if ($total() - $ligne->montant() + $ligne->montant($suivante) > $budget) {
                return;
            }
            $ligne->quantite = $suivante;
        }
    }

    /** Lignes dans l'ordre de la fiche : essentiels puis facultatifs, comme saisis par la direction. */
    private static function ordonner(array $lignes): array
    {
        usort($lignes, fn (LigneProposee $a, LigneProposee $b) => [(int) ! $a->essentiel, (int) substr($a->cle, 1)] <=> [(int) ! $b->essentiel, (int) substr($b->cle, 1)]);

        return $lignes;
    }
}
