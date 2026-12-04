<?php

namespace App\Notifications;

use App\Enums\StatutMarchand;
use App\Models\Marchand;
use Illuminate\Notifications\Notification;

/** Informe le marchand d'une décision de la direction sur sa fiche. */
class InscriptionTraitee extends Notification
{
    public function __construct(public Marchand $marchand, public ?string $precision = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $motif = $this->marchand->motif_statut ? ' Motif : '.$this->marchand->motif_statut : '';
        $message = $this->precision ?? match ($this->marchand->statut) {
            StatutMarchand::Actif => 'Votre fiche est validée : votre vitrine est visible des clients.',
            StatutMarchand::Refuse => 'Votre inscription a été refusée.'.$motif,
            StatutMarchand::Suspendu => 'Votre compte marchand est suspendu.'.$motif,
            StatutMarchand::EnAttente => 'Votre fiche est en attente de validation.',
        };

        return [
            'type' => 'inscription_traitee',
            'message' => $message,
            'lien' => route('marchand.fiche', [], false),
        ];
    }
}
