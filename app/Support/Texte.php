<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normalisation du texte pour la recherche : sans accents, sans majuscules,
 * pluriels simples ramenés au singulier (RG-18). Le même traitement est
 * appliqué au texte indexé et à la saisie du client, ce qui rend la
 * recherche indépendante du moteur de base de données.
 */
class Texte
{
    private const MOTS_VIDES = [
        'a', 'au', 'aux', 'avec', 'de', 'des', 'du', 'en', 'et', 'la', 'le', 'les',
        'ou', 'par', 'pour', 'sur', 'un', 'une',
    ];

    public static function normaliser(?string $texte): string
    {
        $texte = Str::lower(Str::ascii((string) $texte));
        $texte = preg_replace('/[^a-z0-9]+/', ' ', $texte) ?? '';
        $mots = array_filter(explode(' ', $texte), fn (string $mot) => $mot !== '');

        return implode(' ', array_map([self::class, 'singulier'], $mots));
    }

    public static function singulier(string $mot): string
    {
        if (strlen($mot) > 4 && str_ends_with($mot, 'aux')) {
            return substr($mot, 0, -3).'al';
        }
        if (strlen($mot) > 3 && (str_ends_with($mot, 's') || str_ends_with($mot, 'x'))) {
            return substr($mot, 0, -1);
        }

        return $mot;
    }

    /**
     * Mots utiles d'une saisie, normalisés.
     *
     * @return list<string>
     */
    public static function mots(?string $texte): array
    {
        $mots = explode(' ', self::normaliser($texte));
        $mots = array_filter($mots, fn (string $mot) => strlen($mot) >= 2 && ! in_array($mot, self::MOTS_VIDES, true));

        return array_values(array_unique($mots));
    }
}
