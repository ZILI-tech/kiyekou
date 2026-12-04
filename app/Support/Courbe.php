<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Géométrie d'une petite courbe SVG : une moyenne par semaine (trait de 2 px) et la bande
 * du prix le plus bas au plus haut (aplat à 10 %). Dessinée côté serveur, lisible sans JavaScript.
 */
class Courbe
{
    public const LARGEUR = 320;

    public const HAUTEUR = 132;

    private const MARGE_GAUCHE = 44;

    private const MARGE_DROITE = 12;

    private const MARGE_HAUT = 10;

    private const MARGE_BAS = 22;

    /**
     * @param  Collection<int, array{debut: Carbon, moyenne: ?int, min: ?int, max: ?int, offres: int}>  $semaines
     * @return array<string, mixed>|null
     */
    public static function semaines(Collection $semaines): ?array
    {
        $relevees = $semaines->whereNotNull('moyenne');
        if ($relevees->isEmpty()) {
            return null;
        }

        [$bas, $haut, $graduations] = self::echelle((int) $relevees->min('min'), (int) $relevees->max('max'));
        $n = $semaines->count();
        $x = fn (int $i) => round(self::MARGE_GAUCHE + ($n > 1 ? $i / ($n - 1) : 0.5) * (self::LARGEUR - self::MARGE_GAUCHE - self::MARGE_DROITE), 1);
        $y = fn (float $v) => round(self::HAUTEUR - self::MARGE_BAS - ($v - $bas) / max(1, $haut - $bas) * (self::HAUTEUR - self::MARGE_HAUT - self::MARGE_BAS), 1);

        // Traits et bandes par morceaux : une semaine sans relevé coupe la courbe au lieu de l'inventer.
        $traits = [];
        $bandes = [];
        $morceau = [];
        foreach ($semaines->values() as $i => $s) {
            if ($s['moyenne'] === null) {
                if ($morceau !== []) {
                    [$trait, $bande] = self::morceau($morceau);
                    $traits[] = $trait;
                    $bandes[] = $bande;
                }
                $morceau = [];

                continue;
            }
            $morceau[] = ['x' => $x($i), 'moyenne' => $y($s['moyenne']), 'min' => $y($s['min']), 'max' => $y($s['max'])];
        }
        if ($morceau !== []) {
            [$trait, $bande] = self::morceau($morceau);
            $traits[] = $trait;
            $bandes[] = $bande;
        }

        $derniere = $semaines->values()->keys()->filter(fn ($i) => $semaines->values()[$i]['moyenne'] !== null)->last();

        return [
            'largeur' => self::LARGEUR,
            'hauteur' => self::HAUTEUR,
            'traits' => $traits,
            'bandes' => $bandes,
            'graduations' => array_map(fn ($v) => ['y' => $y($v), 'valeur' => $v], $graduations),
            'gauche' => self::MARGE_GAUCHE,
            'droite' => self::LARGEUR - self::MARGE_DROITE,
            'bas' => self::HAUTEUR - self::MARGE_BAS,
            'fin' => ['x' => $x($derniere), 'y' => $y($semaines->values()[$derniere]['moyenne'])],
            'points' => $semaines->values()->map(fn ($s, $i) => [
                'x' => $x($i),
                'semaine' => $s['debut']->translatedFormat('j M'),
                'moyenne' => $s['moyenne'],
                'min' => $s['min'],
                'max' => $s['max'],
                'offres' => $s['offres'],
            ])->all(),
        ];
    }

    /** @return array{0: string, 1: string} */
    private static function morceau(array $points): array
    {
        $trait = implode(' ', array_map(fn ($p) => $p['x'].','.$p['moyenne'], $points));
        if (count($points) === 1) {
            // Une seule semaine : un petit segment pour rester visible.
            $p = $points[0];
            $trait = ($p['x'] - 3).','.$p['moyenne'].' '.($p['x'] + 3).','.$p['moyenne'];
        }
        $haut = array_map(fn ($p) => $p['x'].','.$p['max'], $points);
        $bas = array_map(fn ($p) => $p['x'].','.$p['min'], array_reverse($points));

        return [$trait, implode(' ', array_merge($haut, $bas))];
    }

    /**
     * Bornes rondes et trois graduations (0 / 250 / 500 plutôt que 237 / 411 / 586).
     *
     * @return array{0: int, 1: int, 2: list<int>}
     */
    private static function echelle(int $min, int $max): array
    {
        $ecart = max(1, $max - $min);
        $brut = $ecart / 2;
        $puissance = 10 ** floor(log10($brut));
        $pas = (int) (collect([1, 2, 2.5, 5, 10])->first(fn ($m) => $m * $puissance >= $brut) * $puissance);
        $pas = max(1, $pas);
        $bas = (int) (floor($min / $pas) * $pas);
        $haut = (int) (ceil($max / $pas) * $pas);
        if ($haut === $bas) {
            $haut = $bas + $pas;
        }

        return [$bas, $haut, range($bas, $haut, $pas)];
    }
}
