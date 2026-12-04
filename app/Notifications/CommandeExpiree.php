<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Support\TexteNotification;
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
            ...TexteNotification::de('La commande :code a expiré : elle n\'a pas été retirée dans le délai.', ['code' => $this->commande->code]),
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
