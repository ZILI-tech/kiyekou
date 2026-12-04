<?php

namespace App\Support;

use App\Models\Commande;

/**
 * Codes de commande « KYK- » + 6 caractères tirés au hasard, sans 0, O, 1 ni I (RG-08).
 */
class CodeCommande
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generer(): string
    {
        do {
            $code = 'KYK-';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Commande::where('code', $code)->exists());

        return $code;
    }

    /**
     * Retrouve un code dans une saisie : le code seul, sans tiret,
     * ou le lien complet contenu dans le QR code.
     */
    public static function extraire(?string $saisie): ?string
    {
        $saisie = strtoupper(trim((string) $saisie));

        if (preg_match('/KYK-?([A-Z0-9]{6})(?![A-Z0-9])/', $saisie, $m)) {
            return 'KYK-'.$m[1];
        }
        if (preg_match('/^[A-Z0-9]{6}$/', $saisie)) {
            return 'KYK-'.$saisie;
        }

        return null;
    }
}
