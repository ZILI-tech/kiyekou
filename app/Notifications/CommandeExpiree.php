<?php

namespace App\Notifications;

use App\Models\Commande;
use Illuminate\Notifications\Notification;

class CommandeExpiree extends Notification
{
    public function __construct(public Commande $commande) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'commande_expiree',
            'code' => $this->commande->code,
            'message' => "La commande {$this->commande->code} a expiré : elle n'a pas été retirée dans le délai.",
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
