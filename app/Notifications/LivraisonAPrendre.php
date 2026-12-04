<?php

namespace App\Notifications;

use App\Models\Livraison;
use App\Support\TexteNotification;
use Illuminate\Notifications\Notification;

/** Nouvelle livraison à prendre, pour les livreurs du marché. */
class LivraisonAPrendre extends Notification
{
    public function __construct(public Livraison $livraison) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'livraison',
            ...TexteNotification::de('Livraison à prendre : :quartier, :frais de frais.', ['quartier' => $this->livraison->quartier?->nom, 'frais' => fcfa($this->livraison->frais)]),
            'lien' => route('livreur.show', $this->livraison, false),
        ];
    }
}
