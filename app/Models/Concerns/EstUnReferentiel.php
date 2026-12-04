<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Listes tenues par la direction : actives ou désactivées, rangées par ordre.
 * Une valeur déjà utilisée n'est jamais supprimée, seulement désactivée (RG-04).
 */
trait EstUnReferentiel
{
    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('actif', true)->orderBy('ordre')->orderBy('nom');
    }

    public function scopeRanges(Builder $query): Builder
    {
        return $query->orderBy('ordre')->orderBy('nom');
    }
}
