<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Produit de première nécessité dont la direction suit le prix semaine après semaine (DIR-12). */
class ProduitSuivi extends Model
{
    protected $table = 'produits_suivis';

    protected $fillable = ['marche_id', 'nom', 'mot_cle', 'base', 'unite_id', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(Unite::class);
    }

    public function releves(): HasMany
    {
        return $this->hasMany(RelevePrix::class);
    }

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    /** « au kilo », « au litre », « le bol » : la façon dont les prix sont comparés. */
    public function reference(): string
    {
        return match (true) {
            $this->base === 'kg' => 'au kilo',
            $this->base === 'l' => 'au litre',
            $this->unite !== null => 'le '.$this->unite->nom,
            default => 'à l\'unité de vente',
        };
    }
}
