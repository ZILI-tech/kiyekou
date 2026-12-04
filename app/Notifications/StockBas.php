<?php

namespace App\Notifications;

use App\Models\Marchandise;
use App\Support\TexteNotification;
use Illuminate\Notifications\Notification;

/** Prévient le marchand qu'une marchandise est épuisée ou passe sous son seuil d'alerte (MAR-07). */
class StockBas extends Notification
{
    public function __construct(public Marchandise $marchandise) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $m = $this->marchandise;
        $texte = $m->quantite <= 0
            ? TexteNotification::de('« :designation » est épuisée : elle n\'est plus proposée aux clients.', ['designation' => $m->designation])
            : TexteNotification::de('Stock bas : il reste :quantite de « :designation ».', ['quantite' => qte_unite($m->quantite, $m->unite?->nom), 'designation' => $m->designation]);

        return [
            'type' => 'stock_bas',
            ...$texte,
            'lien' => route('marchand.marchandises.index', [], false),
        ];
    }
}
