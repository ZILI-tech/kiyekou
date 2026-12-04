<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneCommande extends Model
{
    protected $table = 'commande_lignes';

    protected $fillable = [
        'commande_id', 'marchandise_id', 'designation', 'quantite', 'unite',
        'prix_unitaire', 'montant', 'indisponible',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'float',
            'prix_unitaire' => 'integer',
            'montant' => 'integer',
            'indisponible' => 'boolean',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function marchandise(): BelongsTo
    {
        return $this->belongsTo(Marchandise::class);
    }

    /** Ligne saisie par le client hors des marchandises affichées. */
    public function estLibre(): bool
    {
        return $this->marchandise_id === null;
    }

    public function recalculer(): void
    {
        $this->montant = $this->prix_unitaire === null ? null : (int) round($this->prix_unitaire * $this->quantite);
    }
}
