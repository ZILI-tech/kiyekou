<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    use EstUnReferentiel;

    protected $fillable = ['marche_id', 'nom', 'description', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'ordre' => 'integer'];
    }

    public function marche(): BelongsTo
    {
        return $this->belongsTo(Marche::class);
    }

    public function marchands(): HasMany
    {
        return $this->hasMany(Marchand::class);
    }
}
