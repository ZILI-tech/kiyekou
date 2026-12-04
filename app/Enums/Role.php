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
            self::Direction => __('Direction du marché'),
            self::Agent => __('Agent recenseur'),
            self::Marchand => __('Marchand'),
            self::Client => __('Client'),
            self::Livreur => __('Livreur'),
        };
    }
}
