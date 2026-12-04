<?php

namespace App\Notifications;

use App\Models\Commande;
use Illuminate\Notifications\Notification;

/** Prévient le marchand d'une commande, avec toutes les coordonnées du client (CMD-07). */
class NouvelleCommande extends Notification
{
    public function __construct(public Commande $commande) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $c = $this->commande;
        $articles = $c->lignes()->count();
        $passage = $c->heure_passage ? ', passage '.mb_strtolower($c->heure_passage) : '';

        return [
            'type' => 'nouvelle_commande',
            'code' => $c->code,
            'client_nom' => $c->client_nom,
            'client_telephone' => $c->client_telephone,
            'message' => "Nouvelle commande {$c->code} de {$c->client_nom} (".tel($c->client_telephone)."), {$articles} article".($articles > 1 ? 's' : '').$passage.'.',
            'lien' => route('marchand.commandes.show', $c->code, false),
        ];
    }
}
