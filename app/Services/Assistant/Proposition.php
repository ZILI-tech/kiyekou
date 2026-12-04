<?php

namespace App\Services\Assistant;

use App\Models\Plat;
use App\Support\Geo;

/** Le panier que l'assistant propose pour un budget (BUD-03 à BUD-05). */
final class Proposition
{
    /**
     * @param  list<LigneProposee>  $lignes
     * @param  list<array{libelle: string, essentiel: bool}>  $manquants  ingrédients sans offre au marché
     */
    public function __construct(
        public readonly int $budget,
        public readonly ?Plat $plat,
        public readonly ?string $produit,
        public readonly array $lignes,
        public readonly array $manquants,
        public readonly bool $suffisant,
        public readonly ?int $budgetMinimum,
        public readonly ?int $personnes = null,
    ) {}

    public function total(): int
    {
        return array_sum(array_map(fn (LigneProposee $l) => $l->retenue ? $l->montant() : 0, $this->lignes));
    }

    public function reste(): int
    {
        return $this->budget - $this->total();
    }

    public function titre(): string
    {
        return $this->plat?->nom ?? ($this->produit ? mb_convert_case($this->produit, MB_CASE_TITLE) : __('Panier'));
    }

    /** @return list<LigneProposee> */
    public function retenues(): array
    {
        return array_values(array_filter($this->lignes, fn (LigneProposee $l) => $l->retenue));
    }

    public function nombreMarchands(): int
    {
        return count(array_unique(array_map(fn (LigneProposee $l) => $l->choix->marchand_id, $this->retenues())));
    }

    /** Données pour l'écran d'ajustement (Alpine.js). */
    public function pourEcran(): array
    {
        return [
            'budget' => $this->budget,
            'lignes' => array_map(fn (LigneProposee $l) => [
                'cle' => $l->cle,
                'libelle' => $l->libelle,
                'essentiel' => $l->essentiel,
                'retenue' => $l->retenue,
                'quantite' => $l->quantite > 0 ? $l->quantite : $l->minimum,
                'minimum' => $l->minimum,
                'pas' => $l->pas(),
                'choisi' => $l->choix->id,
                'offres' => $l->offres->map(fn ($m) => [
                    'id' => $m->id,
                    'designation' => $m->designation,
                    'prix' => $m->prix,
                    'unite' => $m->unite->nom,
                    'marchand' => $m->marchand->nom_commercial,
                    'marchand_id' => $m->marchand_id,
                    'vitrine' => route('vitrine', $m->marchand),
                    'emplacement' => $m->marchand->emplacement(),
                    'present' => empty($m->marchand->jours_presence) ? null : $m->marchand->estPresentAujourdhui(),
                    'distance' => $m->getAttribute('distance') !== null ? Geo::lisible($m->getAttribute('distance')) : null,
                ])->values()->all(),
            ], $this->lignes),
        ];
    }
}
