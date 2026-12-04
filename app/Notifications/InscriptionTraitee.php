<?php

namespace App\Notifications;

use App\Enums\StatutMarchand;
use App\Models\Marchand;
use App\Support\TexteNotification;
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
        $motif = $this->marchand->motif_statut;
        $cle = $this->precision ?? match ($this->marchand->statut) {
            StatutMarchand::Actif => a_traduire('Votre fiche est validée : votre vitrine est visible des clients.'),
            StatutMarchand::Refuse => $motif ? a_traduire('Votre inscription a été refusée. Motif : :motif') : a_traduire('Votre inscription a été refusée.'),
            StatutMarchand::Suspendu => $motif ? a_traduire('Votre compte marchand est suspendu. Motif : :motif') : a_traduire('Votre compte marchand est suspendu.'),
            StatutMarchand::EnAttente => a_traduire('Votre fiche est en attente de validation.'),
        };

        return [
            'type' => 'inscription_traitee',
            ...TexteNotification::de($cle, ['motif' => $motif]),
            'lien' => route('marchand.fiche', [], false),
        ];
    }
}
