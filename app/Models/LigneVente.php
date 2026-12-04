<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneVente extends Model
{
    protected $table = 'vente_lignes';

    protected $fillable = ['vente_id', 'marchandise_id', 'designation', 'quantite', 'montant'];

    protected function casts(): array
    {
        return ['quantite' => 'float', 'montant' => 'integer'];
    }

    public function vente(): BelongsTo
    {
        return $this->belongsTo(Vente::class);
    }

    public function marchandise(): BelongsTo
    {
        return $this->belongsTo(Marchandise::class);
    }
}
