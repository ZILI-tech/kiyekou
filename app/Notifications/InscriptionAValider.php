<?php

namespace App\Notifications;

use App\Models\Marchand;
use Illuminate\Notifications\Notification;

/** Prévient la direction d'une auto-inscription ou d'un changement d'emplacement. */
class InscriptionAValider extends Notification
{
    public function __construct(public Marchand $marchand, public string $motif = 'inscription') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $message = $this->motif === 'emplacement'
            ? "Changement d'emplacement à valider : {$this->marchand->nom_commercial}."
            : "Nouvelle inscription à valider : {$this->marchand->nom_commercial}.";

        return [
            'type' => 'inscription_a_valider',
            'marchand_id' => $this->marchand->id,
            'message' => $message,
            'lien' => route('direction.marchands.show', $this->marchand, false),
        ];
    }
}
