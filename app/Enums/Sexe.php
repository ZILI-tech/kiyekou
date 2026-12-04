<?php

namespace App\Enums;

enum Sexe: string
{
    case Femme = 'F';
    case Homme = 'M';

    public function libelle(): string
    {
        return match ($this) {
            self::Femme => 'Femme',
            self::Homme => 'Homme',
        };
    }

    public function revendeur(): string
    {
        return match ($this) {
            self::Femme => 'Revendeuse',
            self::Homme => 'Revendeur',
        };
    }
}
