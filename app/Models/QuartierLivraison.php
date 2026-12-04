<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Quartier desservi par la livraison à domicile, avec ses frais (lot 3). */
class QuartierLivraison extends Model
{
    use EstUnReferentiel;

    protected $table = 'quartiers_livraison';

    protected $fillable = ['marche_id', 'nom', 'frais', 'description', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['frais' => 'integer', 'actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class, 'quartier_id');
    }
}
