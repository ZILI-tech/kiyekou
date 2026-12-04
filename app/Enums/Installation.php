<?php

namespace App\Enums;

enum Installation: string
{
    case Boutique = 'boutique';
    case Magasin = 'magasin';
    case Etal = 'etal';
    case Hangar = 'hangar';
    case Sol = 'sol';
    case Ambulant = 'ambulant';

    public function libelle(): string
    {
        return match ($this) {
            self::Boutique => 'Boutique',
            self::Magasin => 'Magasin',
            self::Etal => 'Étal ou table',
            self::Hangar => 'Hangar',
            self::Sol => 'Au sol',
            self::Ambulant => 'Ambulant',
        };
    }

    public function pluriel(): string
    {
        return match ($this) {
            self::Boutique => 'Boutiques',
            self::Magasin => 'Magasins',
            self::Etal => 'Étals et tables',
            self::Hangar => 'Hangars',
            self::Sol => 'Vendeurs au sol',
            self::Ambulant => 'Ambulants',
        };
    }

    /** La quantité en stock est obligatoire pour les boutiques et magasins (point 2 du cahier). */
    public function avecStock(): bool
    {
        return in_array($this, [self::Boutique, self::Magasin], true);
    }
}
