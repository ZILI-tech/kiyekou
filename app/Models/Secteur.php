<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Secteur extends Model
{
    use EstUnReferentiel;

    protected $fillable = ['nom', 'description', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function marchands(): BelongsToMany
    {
        return $this->belongsToMany(Marchand::class, 'marchand_secteur');
    }
}
