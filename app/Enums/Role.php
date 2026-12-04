<?php

namespace App\Enums;

enum Role: string
{
    case Direction = 'direction';
    case Agent = 'agent';
    case Marchand = 'marchand';
    case Client = 'client';
    case Livreur = 'livreur';

    public function libelle(): string
    {
        return match ($this) {
            self::Direction => 'Direction du marché',
            self::Agent => 'Agent recenseur',
            self::Marchand => 'Marchand',
            self::Client => 'Client',
            self::Livreur => 'Livreur',
        };
    }
}
