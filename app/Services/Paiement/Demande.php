<?php

namespace App\Services\Paiement;

/** Réponse de l'agrégateur à une demande de paiement. */
final class Demande
{
    public function __construct(
        /** Adresse de la page de paiement de l'agrégateur ; null : le client valide sur son téléphone. */
        public readonly ?string $redirection = null,
        /** Demande refusée tout de suite (numéro inconnu, réseau indisponible…), avec la raison. */
        public readonly ?string $refus = null,
        public readonly ?string $referenceOperateur = null,
    ) {}
}
