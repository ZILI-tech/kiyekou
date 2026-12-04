<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Support\TexteNotification;
use Illuminate\Notifications\Notification;

class CommandeAnnuleeParClient extends Notification
{
    public function __construct(public Commande $commande) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'commande_annulee',
            'code' => $this->commande->code,
            ...TexteNotification::de(':client a annulé la commande :code.', ['client' => $this->commande->client_nom, 'code' => $this->commande->code]),
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
