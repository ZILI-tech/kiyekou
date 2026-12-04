<?php

namespace App\Services\Paiement;

use App\Models\Paiement;
use Illuminate\Http\Request;

/**
 * Pilote d'essai : aucune demande ne part, aucun argent ne circule. La page d'attente du client
 * propose « Simuler la validation » et « Simuler un refus » à la place du téléphone.
 */
class Simulation implements Passerelle
{
    public function demarrer(Paiement $paiement): Demande
    {
        return new Demande;
    }

    public function verifier(Paiement $paiement): ?string
    {
        return null;
    }

    public function notification(Request $request): ?array
    {
        return null;
    }
}
