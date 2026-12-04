<?php

namespace App\Enums;

enum StatutMarchand: string
{
    case EnAttente = 'en_attente';
    case Actif = 'actif';
    case Refuse = 'refuse';
    case Suspendu = 'suspendu';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => __('En attente de validation'),
            self::Actif => __('Actif'),
            self::Refuse => __('Refusé'),
            self::Suspendu => __('Suspendu'),
        };
    }

    /** Classe CSS du badge (voir resources/css/app.css). */
    public function ton(): string
    {
        return match ($this) {
            self::EnAttente => 'badge-mais',
            self::Actif => 'badge-feuille',
            self::Refuse, self::Suspendu => 'badge-piment',
        };
    }
}
