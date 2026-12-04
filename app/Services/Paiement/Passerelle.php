<?php

namespace App\Services\Paiement;

use App\Models\Paiement;
use Illuminate\Http\Request;

/**
 * Ce qu'un agrégateur de paiement doit savoir faire pour KIYèKOU. Pour brancher PayGate Global,
 * FedaPay, CinetPay ou un autre : une classe qui suit ce contrat, enregistrée dans
 * AppServiceProvider sous le nom « paiement.passerelle.<pilote> », puis PAIEMENT_PILOTE=<pilote>.
 */
interface Passerelle
{
    /**
     * Envoie la demande de paiement : message de validation sur le téléphone du client (USSD),
     * ou page de paiement de l'agrégateur vers laquelle rediriger le client.
     */
    public function demarrer(Paiement $paiement): Demande;

    /** Interroge l'agrégateur : Paiement::REUSSI, Paiement::ECHOUE, ou null si rien n'a changé. */
    public function verifier(Paiement $paiement): ?string;

    /**
     * Lit et authentifie l'avis de paiement envoyé par l'agrégateur à KIYèKOU.
     *
     * @return array{reference: string, statut: string, reference_operateur?: ?string, message?: ?string}|null
     */
    public function notification(Request $request): ?array;
}
