<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientPlat extends Model
{
    protected $table = 'plat_ingredients';

    protected $fillable = ['plat_id', 'libelle', 'mot_cle', 'essentiel', 'part', 'quantite_min', 'ordre'];

    protected function casts(): array
    {
        return [
            'essentiel' => 'boolean',
            'part' => 'integer',
            'quantite_min' => 'float',
            'ordre' => 'integer',
        ];
    }

    public function plat(): BelongsTo
    {
        return $this->belongsTo(Plat::class);
    }
}
