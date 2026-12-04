<?php

namespace App\Notifications;

use App\Models\Livraison;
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
            'message' => 'Livraison à prendre : '.$this->livraison->quartier?->nom.', '.fcfa($this->livraison->frais).' de frais.',
            'lien' => route('livreur.show', $this->livraison, false),
        ];
    }
}
