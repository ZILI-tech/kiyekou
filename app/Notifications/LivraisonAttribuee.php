<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Notifications\Notification;

/** Le marchand sait quel livreur viendra chercher la commande. */
class LivraisonAttribuee extends Notification
{
    public function __construct(public Commande $commande, public User $livreur) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'livraison',
            'message' => 'Commande '.$this->commande->code.' à livrer : '.$this->livreur->nom_complet.' ('.tel($this->livreur->telephone).') viendra la chercher.',
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
