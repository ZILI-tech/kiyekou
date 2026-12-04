<?php

namespace App\Services;

use App\Enums\StatutMarchand;
use App\Models\Marchand;
use App\Support\Texte;
use Illuminate\Support\Collection;

/**
 * Détection des doublons à l'inscription (INS-08) : même personne ou même enseigne,
 * à une lettre près, dans la même zone du marché. Le numéro de téléphone, lui, ne porte
 * qu'un seul compte (RG-01).
 */
class Doublons
{
    /**
     * @param  array{zone_id?: mixed, nom?: ?string, prenoms?: ?string, nom_commercial?: ?string}  $donnees
     * @return Collection<int, Marchand>
     */
    public static function pour(array $donnees, ?Marchand $sauf = null): Collection
    {
        if (empty($donnees['zone_id'])) {
            return collect();
        }
        $personne = self::cle(($donnees['prenoms'] ?? '').' '.($donnees['nom'] ?? ''));
        $enseigne = self::cle($donnees['nom_commercial'] ?? '');

        return Marchand::query()
            ->where('zone_id', (int) $donnees['zone_id'])
            ->when($sauf, fn ($q) => $q->whereKeyNot($sauf->id))
            ->where('statut', '!=', StatutMarchand::Refuse->value)
            ->with(['user', 'zone'])
            ->get()
            ->filter(fn (Marchand $m) => self::proches($personne, self::cle($m->user->prenoms.' '.$m->user->nom))
                || self::proches($enseigne, self::cle($m->nom_commercial)))
            ->values();
    }

    /** @return Collection<int, Marchand> */
    public static function pourMarchand(Marchand $marchand): Collection
    {
        $marchand->loadMissing('user');

        return self::pour([
            'zone_id' => $marchand->zone_id,
            'nom' => $marchand->user->nom,
            'prenoms' => $marchand->user->prenoms,
            'nom_commercial' => $marchand->nom_commercial,
        ], $marchand);
    }

    /** Mots du nom sans accents, dans l'ordre alphabétique : « KOFFI Ama » et « Ama Koffi » se confondent. */
    private static function cle(?string $texte): string
    {
        $mots = Texte::mots($texte);
        sort($mots);

        return implode(' ', $mots);
    }

    /** Identiques, ou à une lettre près (deux pour les noms longs) ; les noms avec des chiffres doivent être identiques. */
    private static function proches(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        if (preg_match('/\d/', $a.$b)) {
            return false;
        }

        return levenshtein($a, $b) <= (max(strlen($a), strlen($b)) >= 12 ? 2 : 1);
    }
}
