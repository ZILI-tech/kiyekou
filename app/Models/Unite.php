<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unite extends Model
{
    use EstUnReferentiel;

    protected $fillable = ['nom', 'abreviation', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function marchandises(): HasMany
    {
        return $this->hasMany(Marchandise::class);
    }
}
