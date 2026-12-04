<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prix d'un produit suivi un jour donné : moyenne, minimum et maximum des offres à jour (DIR-12). */
class RelevePrix extends Model
{
    protected $table = 'releves_prix';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d';

    protected $fillable = ['produit_suivi_id', 'jour', 'prix_moyen', 'prix_min', 'prix_max', 'offres'];

    protected function casts(): array
    {
        return [
            'jour' => 'date',
            'prix_moyen' => 'integer',
            'prix_min' => 'integer',
            'prix_max' => 'integer',
            'offres' => 'integer',
        ];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(ProduitSuivi::class, 'produit_suivi_id');
    }
}
