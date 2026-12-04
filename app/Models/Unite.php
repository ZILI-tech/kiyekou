<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unite extends Model
{
    use EstUnReferentiel;

    protected $fillable = ['nom', 'abreviation', 'ordre', 'actif', 'base', 'quantite_base'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'ordre' => 'integer', 'quantite_base' => 'float'];
    }

    public function marchandises(): HasMany
    {
        return $this->hasMany(Marchandise::class);
    }

    /** « 50 kg », « 1 litre » : ce que vaut l'unité quand elle correspond à une quantité fixe (REC-09). */
    public function equivalence(): ?string
    {
        if (! $this->quantite_base || ! isset(Marchandise::BASES[$this->base])) {
            return null;
        }

        return Marchandise::quantiteLisible($this->quantite_base, $this->base);
    }
}
