<?php

namespace App\Support;

/**
 * Panier du client en cours de composition, gardé dans sa session : marchandises
 * de plusieurs marchands et lignes libres par marchand (CMD-14).
 */
class PanierSession
{
    private const CLE = 'panier';

    /** @return array{articles: array<int, float>, libres: array<int, list<array{designation: string, quantite: float, unite: ?string}>>, origine: string, budget: ?int, plat_id: ?int} */
    public static function contenu(): array
    {
        return session(self::CLE, []) + ['articles' => [], 'libres' => [], 'origine' => 'panier', 'budget' => null, 'plat_id' => null];
    }

    /** @param  array<int|string, float|int|string>  $articles  identifiant de marchandise => quantité */
    public static function ajouterArticles(array $articles): void
    {
        $contenu = self::contenu();
        foreach ($articles as $id => $quantite) {
            $quantite = round((float) $quantite, 2);
            if ((int) $id > 0 && $quantite > 0) {
                $contenu['articles'][(int) $id] = round(($contenu['articles'][(int) $id] ?? 0) + $quantite, 2);
            }
        }
        session([self::CLE => $contenu]);
    }

    /** @param  list<array{designation: string, quantite: float, unite: ?string}>  $libres */
    public static function ajouterLibres(int $marchandId, array $libres): void
    {
        if ($libres === []) {
            return;
        }
        $contenu = self::contenu();
        $contenu['libres'][$marchandId] = array_values([...($contenu['libres'][$marchandId] ?? []), ...$libres]);
        session([self::CLE => $contenu]);
    }

    public static function changerQuantite(int $id, float $quantite): void
    {
        $contenu = self::contenu();
        if ($quantite > 0) {
            $contenu['articles'][$id] = round($quantite, 2);
        } else {
            unset($contenu['articles'][$id]);
        }
        session([self::CLE => $contenu]);
    }

    public static function retirerLibre(int $marchandId, int $index): void
    {
        $contenu = self::contenu();
        unset($contenu['libres'][$marchandId][$index]);
        $contenu['libres'][$marchandId] = array_values($contenu['libres'][$marchandId] ?? []);
        if ($contenu['libres'][$marchandId] === []) {
            unset($contenu['libres'][$marchandId]);
        }
        session([self::CLE => $contenu]);
    }

    /** Retient l'origine du panier : composé par l'assistant budget, avec son budget et son plat. */
    public static function origine(string $origine, ?int $budget = null, ?int $platId = null): void
    {
        session([self::CLE => array_merge(self::contenu(), ['origine' => $origine, 'budget' => $budget, 'plat_id' => $platId])]);
    }

    /** @param  list<int>  $ids  marchandises qui ne sont plus en vente */
    public static function oublierArticles(array $ids): void
    {
        $contenu = self::contenu();
        foreach ($ids as $id) {
            unset($contenu['articles'][$id]);
        }
        session([self::CLE => $contenu]);
    }

    public static function vider(): void
    {
        session()->forget(self::CLE);
    }

    /** Nombre de lignes : marchandises et lignes libres. */
    public static function nombre(): int
    {
        $contenu = self::contenu();

        return count($contenu['articles']) + array_sum(array_map('count', $contenu['libres']));
    }

    public static function estVide(): bool
    {
        return self::nombre() === 0;
    }
}
