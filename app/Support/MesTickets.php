<?php

namespace App\Support;

/**
 * Codes des commandes et paniers passés depuis ce téléphone : seul ce navigateur voit le code
 * de remise de la livraison, que le client donne au livreur à la réception.
 */
class MesTickets
{
    private const CLE = 'mes_tickets';

    public static function ajouter(string $code): void
    {
        $codes = array_values(array_unique([$code, ...session(self::CLE, [])]));
        session([self::CLE => array_slice($codes, 0, 30)]);
    }

    public static function contient(string $code): bool
    {
        return in_array($code, session(self::CLE, []), true);
    }
}
