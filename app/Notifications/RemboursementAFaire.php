<?php

namespace App\Notifications;

use App\Models\Remboursement;
use Illuminate\Notifications\Notification;

/** La direction doit rendre de l'argent à un client qui avait payé en ligne. */
class RemboursementAFaire extends Notification
{
    public function __construct(public Remboursement $remboursement) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $r = $this->remboursement;

        return [
            'type' => 'remboursement',
            'message' => 'Remboursement à faire : '.fcfa($r->montant).' au '.tel($r->telephone).' ('.$r->libelleMotif().', commande '.$r->commande?->code.').',
            'lien' => route('direction.remboursements.index', [], false),
        ];
    }
}
