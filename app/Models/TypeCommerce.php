<?php

namespace App\Models;

use App\Enums\FamilleType;
use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TypeCommerce extends Model
{
    use EstUnReferentiel;

    protected $table = 'types_commerce';

    protected $fillable = ['famille', 'nom', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['famille' => FamilleType::class, 'actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function scopeDeFamille(Builder $query, FamilleType $famille): Builder
    {
        return $query->where('famille', $famille->value);
    }

    public function marchands(): BelongsToMany
    {
        return $this->belongsToMany(Marchand::class, 'marchand_type_commerce', 'type_commerce_id', 'marchand_id');
    }
}
