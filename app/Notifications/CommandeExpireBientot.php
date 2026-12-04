<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Support\TexteNotification;
use Illuminate\Notifications\Notification;

/** Commande ouverte dont la limite de retrait approche. */
class CommandeExpireBientot extends Notification
{
    public function __construct(public Commande $commande) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $c = $this->commande;

        return [
            'type' => 'expiration_proche',
            'code' => $c->code,
            ...TexteNotification::de('La commande :code de :client expire le :date : appelez le client au :telephone.', [
                'code' => $c->code, 'client' => $c->client_nom, 'date' => $c->limite_retrait->format('d/m à H\hi'), 'telephone' => tel($c->client_telephone),
            ]),
            'lien' => route('marchand.commandes.show', $c->code, false),
        ];
    }
}
