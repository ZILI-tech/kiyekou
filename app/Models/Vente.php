<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vente extends Model
{
    public const COMMANDE = 'commande';

    public const DIRECTE = 'directe';

    protected $fillable = ['marchand_id', 'commande_id', 'origine', 'montant', 'vendu_le', 'note'];

    protected function casts(): array
    {
        return ['montant' => 'integer', 'vendu_le' => 'datetime'];
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneVente::class);
    }
}
