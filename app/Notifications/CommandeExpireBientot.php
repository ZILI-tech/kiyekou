<?php

namespace App\Notifications;

use App\Models\Commande;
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
            'message' => "La commande {$c->code} de {$c->client_nom} expire le ".$c->limite_retrait->translatedFormat('j F à H\hi').' : appelez le client au '.tel($c->client_telephone).'.',
            'lien' => route('marchand.commandes.show', $c->code, false),
        ];
    }
}
