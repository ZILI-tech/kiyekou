<?php

namespace App\Notifications;

use App\Models\Marchandise;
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
        $message = $m->quantite <= 0
            ? "« {$m->designation} » est épuisée : elle n'est plus proposée aux clients."
            : 'Stock bas : il reste '.qte_unite($m->quantite, $m->unite?->nom)." de « {$m->designation} ».";

        return [
            'type' => 'stock_bas',
            'message' => $message,
            'lien' => route('marchand.marchandises.index', [], false),
        ];
    }
}
