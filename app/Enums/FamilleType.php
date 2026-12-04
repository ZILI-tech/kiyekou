<?php

namespace App\Enums;

enum FamilleType: string
{
    case Vente = 'vente';
    case Statut = 'statut';

    public function libelle(): string
    {
        return match ($this) {
            self::Vente => __('Mode de vente'),
            self::Statut => __('Statut'),
        };
    }
}
