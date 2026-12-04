<?php

namespace App\Notifications;

use App\Models\Annonce;
use App\Support\TexteNotification;
use Illuminate\Notifications\Notification;

/** Annonce de la direction, signalée dans l'espace du marchand (DIR-13). */
class AnnoncePubliee extends Notification
{
    public function __construct(public Annonce $annonce) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'annonce',
            ...TexteNotification::de('Annonce de la direction : :titre', ['titre' => $this->annonce->titre]),
            'lien' => route('marchand.annonces', [], false),
        ];
    }
}
