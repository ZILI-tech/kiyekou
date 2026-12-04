<?php

namespace App\Services\Assistant;

use App\Models\Marchandise;
use Illuminate\Support\Collection;

/** Un ingrédient du panier proposé : l'offre retenue, sa quantité et les autres offres du marché. */
final class LigneProposee
{
    public float $quantite = 0;

    public bool $retenue = false;

    /** @param  Collection<int, Marchandise>  $offres  offres du marché, l'offre retenue en premier */
    public function __construct(
        public readonly string $cle,
        public readonly string $libelle,
        public readonly bool $essentiel,
        public readonly int $part,
        public readonly float $minimum,
        public Marchandise $choix,
        public readonly Collection $offres,
    ) {}

    /** Pas des boutons + et − : 1, ou la quantité minimale si elle est inférieure (0,5 kg). */
    public function pas(): float
    {
        return $this->minimum > 0 && $this->minimum < 1 ? $this->minimum : 1.0;
    }

    public function montant(?float $quantite = null): int
    {
        return (int) round($this->choix->prix * ($quantite ?? $this->quantite));
    }
}
