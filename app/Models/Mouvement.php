<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne du compte d'un marchand auprès du marché : vente payée en ligne et remise (en plus),
 * reversement de la direction (en moins). Le solde est la somme des lignes.
 */
class Mouvement extends Model
{
    public const VENTE = 'vente';

    public const REVERSEMENT = 'reversement';

    protected $fillable = ['marchand_id', 'type', 'montant', 'commande_id', 'reversement_id', 'libelle'];

    protected function casts(): array
    {
        return ['montant' => 'integer'];
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }
}
