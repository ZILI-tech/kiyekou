<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Models\User;
use App\Support\TexteNotification;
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
            ...TexteNotification::de('Commande :code à livrer : :livreur (:telephone) viendra la chercher.', ['code' => $this->commande->code, 'livreur' => $this->livreur->nom_complet, 'telephone' => tel($this->livreur->telephone)]),
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
