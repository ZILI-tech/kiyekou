<?php

namespace App\Enums;

enum StatutCommande: string
{
    case Nouvelle = 'nouvelle';
    case EnPreparation = 'en_preparation';
    case Prete = 'prete';
    case Livree = 'livree';
    case Annulee = 'annulee';
    case Expiree = 'expiree';

    public function libelle(): string
    {
        return match ($this) {
            self::Nouvelle => __('Nouvelle'),
            self::EnPreparation => __('En préparation'),
            self::Prete => __('Prête'),
            self::Livree => __('Livrée'),
            self::Annulee => __('Annulée'),
            self::Expiree => __('Expirée'),
        };
    }

    /** Phrase montrée au client sur la page de suivi. */
    public function explication(): string
    {
        return match ($this) {
            self::Nouvelle => __('Le marchand a reçu votre commande et va la préparer.'),
            self::EnPreparation => __('Le marchand prépare votre commande.'),
            self::Prete => __('Votre commande est prête : présentez ce QR code au marchand.'),
            self::Livree => __('Commande remise. Merci et à bientôt au marché.'),
            self::Annulee => __('Cette commande est annulée.'),
            self::Expiree => __("Cette commande a expiré : elle n'a pas été retirée dans le délai."),
        };
    }

    public function estOuvert(): bool
    {
        return in_array($this, self::ouverts(), true);
    }

    /** @return list<self> */
    public static function ouverts(): array
    {
        return [self::Nouvelle, self::EnPreparation, self::Prete];
    }

    public function ton(): string
    {
        return match ($this) {
            self::Nouvelle => 'badge-mais',
            self::EnPreparation => 'badge-teinture',
            self::Prete, self::Livree => 'badge-feuille',
            self::Annulee => 'badge-piment',
            self::Expiree => 'badge-cendre',
        };
    }
}
