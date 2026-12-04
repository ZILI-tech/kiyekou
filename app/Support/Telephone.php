<?php

namespace App\Support;

class Telephone
{
    /**
     * Ramène une saisie libre (« +228 90 12 34 56 », « 0022890123456 ») aux 8 chiffres togolais.
     * Une saisie vide donne une chaîne vide.
     */
    public static function normaliser(?string $saisie): string
    {
        $chiffres = preg_replace('/\D/', '', (string) $saisie) ?? '';

        if (str_starts_with($chiffres, '00228')) {
            $chiffres = substr($chiffres, 5);
        } elseif (strlen($chiffres) === 11 && str_starts_with($chiffres, '228')) {
            $chiffres = substr($chiffres, 3);
        }

        return $chiffres;
    }
}
