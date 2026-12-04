<?php

namespace App\Services;

use App\Models\Marchandise;
use App\Models\Synonyme;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Builder;

/**
 * Correspondance entre ce que tape le client et le texte normalisé des marchandises et
 * des marchands : chaque mot doit commencer un mot du texte (« tom » trouve « tomate »,
 * mais « sel » ne trouve pas « vaisselle »), et le dictionnaire de synonymes de la
 * direction ajoute des variantes (« cacahuète » trouve « arachide ») (RG-18, REC-07).
 */
class Catalogue
{
    private const MAX_VARIANTES = 6;

    /**
     * La saisie et ses variantes par synonymes, chacune en liste de mots normalisés.
     *
     * @return list<list<string>>
     */
    public static function variantes(?string $saisie): array
    {
        $base = implode(' ', Texte::mots($saisie));
        if ($base === '') {
            return [];
        }

        $variantes = [$base];
        foreach (Synonyme::paires() as [$terme, $equivalent]) {
            foreach ([[$terme, $equivalent], [$equivalent, $terme]] as [$de, $vers]) {
                $motif = '/(^| )'.preg_quote($de, '/').'(?= |$)/';
                foreach ($variantes as $variante) {
                    if (count($variantes) >= self::MAX_VARIANTES) {
                        break 3;
                    }
                    if (preg_match($motif, $variante)) {
                        $variantes[] = trim((string) preg_replace($motif, '$1'.$vers, $variante));
                    }
                }
                $variantes = array_values(array_unique($variantes));
            }
        }

        return array_map(fn (string $v) => explode(' ', $v), $variantes);
    }

    /**
     * Garde les lignes dont la colonne contient tous les mots d'au moins une variante,
     * chaque mot au début d'un mot du texte.
     *
     * @param  list<list<string>>  $variantes
     */
    public static function filtrer(Builder $requete, string $colonne, array $variantes): Builder
    {
        if ($variantes === []) {
            return $requete;
        }

        return $requete->where(function (Builder $ou) use ($colonne, $variantes) {
            foreach ($variantes as $mots) {
                $ou->orWhere(function (Builder $et) use ($colonne, $mots) {
                    foreach ($mots as $mot) {
                        $et->where(fn (Builder $q) => $q->where($colonne, 'like', $mot.'%')->orWhere($colonne, 'like', '% '.$mot.'%'));
                    }
                });
            }
        });
    }

    /** Marchandises en vente qui correspondent à la saisie (REC-02). */
    public static function offres(?string $saisie): Builder
    {
        return self::filtrer(Marchandise::enVente(), 'marchandises.recherche', self::variantes($saisie));
    }

    /** Un texte déjà normalisé correspond-il à la saisie ? Utile pour classer en PHP. */
    public static function correspond(string $texteNormalise, ?string $saisie): bool
    {
        $texte = ' '.$texteNormalise;
        foreach (self::variantes($saisie) as $mots) {
            if (collect($mots)->every(fn (string $mot) => str_contains($texte, ' '.$mot))) {
                return true;
            }
        }

        return false;
    }
}
