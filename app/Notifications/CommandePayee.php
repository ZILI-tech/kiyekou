<?php

namespace App\Notifications;

use App\Models\Commande;
use Illuminate\Notifications\Notification;

/** Le client a payé sa commande en ligne : rien à encaisser au retrait. */
class CommandePayee extends Notification
{
    public function __construct(public Commande $commande) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'commande_payee',
            'message' => 'Commande '.$this->commande->code.' payée en ligne : '.fcfa($this->commande->montant_paye).'. Ne demandez rien au client.',
            'lien' => route('marchand.commandes.show', $this->commande->code, false),
        ];
    }
}
