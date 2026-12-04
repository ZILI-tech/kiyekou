<?php

namespace App\Support;

use App\Models\Langue;

/**
 * Texte d'une notification, traduisible (lot 3) : la phrase française est gardée telle quelle,
 * avec sa clé et ses valeurs, pour l'afficher ensuite dans la langue de celui qui la lit.
 */
final class TexteNotification
{
    /**
     * @param  array<string, string|int|float|null>  $valeurs
     * @return array{message: string, cle: string, valeurs: array<string, string|int|float|null>}
     */
    public static function de(string $cle, array $valeurs = []): array
    {
        return ['message' => __($cle, $valeurs, Langue::SOURCE), 'cle' => $cle, 'valeurs' => $valeurs];
    }

    /** @param  array<string, mixed>  $donnees  données enregistrées de la notification */
    public static function affiche(array $donnees): string
    {
        return isset($donnees['cle']) ? __($donnees['cle'], $donnees['valeurs'] ?? []) : (string) ($donnees['message'] ?? '');
    }
}
