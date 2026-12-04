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
            self::Boutique => __('Boutique'),
            self::Magasin => __('Magasin'),
            self::Etal => __('Étal ou table'),
            self::Hangar => __('Hangar'),
            self::Sol => __('Au sol'),
            self::Ambulant => __('Ambulant'),
        };
    }

    public function pluriel(): string
    {
        return match ($this) {
            self::Boutique => __('Boutiques'),
            self::Magasin => __('Magasins'),
            self::Etal => __('Étals et tables'),
            self::Hangar => __('Hangars'),
            self::Sol => __('Vendeurs au sol'),
            self::Ambulant => __('Ambulants'),
        };
    }

    /** La quantité en stock est obligatoire pour les boutiques et magasins (point 2 du cahier). */
    public function avecStock(): bool
    {
        return in_array($this, [self::Boutique, self::Magasin], true);
    }
}
