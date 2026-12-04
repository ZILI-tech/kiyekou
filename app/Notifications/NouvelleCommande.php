<?php

namespace App\Notifications;

use App\Models\Commande;
use App\Support\TexteNotification;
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
        $valeurs = ['code' => $c->code, 'client' => $c->client_nom, 'telephone' => tel($c->client_telephone), 'n' => $articles, 'passage' => mb_strtolower((string) $c->heure_passage)];
        $cle = match (true) {
            $c->heure_passage && $articles > 1 => a_traduire('Nouvelle commande :code de :client (:telephone), :n articles, passage :passage.'),
            (bool) $c->heure_passage => a_traduire('Nouvelle commande :code de :client (:telephone), :n article, passage :passage.'),
            $articles > 1 => a_traduire('Nouvelle commande :code de :client (:telephone), :n articles.'),
            default => a_traduire('Nouvelle commande :code de :client (:telephone), :n article.'),
        };

        return [
            'type' => 'nouvelle_commande',
            'code' => $c->code,
            'client_nom' => $c->client_nom,
            'client_telephone' => $c->client_telephone,
            ...TexteNotification::de($cle, $valeurs),
            'lien' => route('marchand.commandes.show', $c->code, false),
        ];
    }
}
