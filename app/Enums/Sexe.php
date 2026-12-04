<?php

namespace App\Enums;

enum Sexe: string
{
    case Femme = 'F';
    case Homme = 'M';

    public function libelle(): string
    {
        return match ($this) {
            self::Femme => __('Femme'),
            self::Homme => __('Homme'),
        };
    }

    public function revendeur(): string
    {
        return match ($this) {
            self::Femme => __('Revendeuse'),
            self::Homme => __('Revendeur'),
        };
    }
}
