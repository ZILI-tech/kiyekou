<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Fiche « plat » de l'assistant budget : ses ingrédients, essentiels ou facultatifs,
 * avec leur part indicative du budget et leur quantité minimale (BUD-02).
 */
class Plat extends Model
{
    use EstUnReferentiel;

    protected $fillable = ['marche_id', 'nom', 'pictogramme', 'description', 'mots_cles', 'actif', 'ordre', 'personnes'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'personnes' => 'integer',
            'ordre' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Plat $plat) {
            if (blank($plat->slug) || $plat->isDirty('nom')) {
                $base = Str::slug($plat->nom) ?: 'plat';
                $slug = $base;
                $n = 2;
                while (static::where('slug', $slug)->when($plat->exists, fn ($q) => $q->where('id', '!=', $plat->id))->exists()) {
                    $slug = $base.'-'.$n++;
                }
                $plat->slug = $slug;
            }
            $plat->recherche = Texte::normaliser($plat->nom.' '.str_replace(',', ' ', (string) $plat->mots_cles));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function marche(): BelongsTo
    {
        return $this->belongsTo(Marche::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(IngredientPlat::class)->orderBy('ordre')->orderBy('id');
    }

    /** @return list<string> */
    public function motsCles(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->mots_cles))));
    }
}
