<?php

namespace App\Notifications;

use App\Models\Signalement;
use Illuminate\Notifications\Notification;

/** Prévient la direction qu'un marchand a signalé un client (DIR-11). */
class SignalementRecu extends Notification
{
    public function __construct(public Signalement $signalement) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $s = $this->signalement;

        return [
            'type' => 'signalement',
            'message' => "{$s->marchand->nom_commercial} signale le ".tel($s->telephone).' : '.mb_strtolower($s->libelleMotif()).'.',
            'lien' => route('direction.signalements.index', [], false),
        ];
    }
}
