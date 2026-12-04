<?php

namespace App\Models;

use App\Models\Concerns\EstUnReferentiel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Categorie extends Model
{
    use EstUnReferentiel;

    protected $table = 'categories';

    protected $fillable = ['parent_id', 'nom', 'slug', 'pictogramme', 'description', 'premiere_necessite', 'ordre', 'actif'];

    protected function casts(): array
    {
        return ['premiere_necessite' => 'boolean', 'actif' => 'boolean', 'ordre' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Categorie $categorie) {
            if (blank($categorie->slug) || $categorie->isDirty('nom')) {
                $base = Str::slug($categorie->nom) ?: 'categorie';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $categorie->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $categorie->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('ordre')->orderBy('nom');
    }

    public function marchands(): BelongsToMany
    {
        return $this->belongsToMany(Marchand::class, 'categorie_marchand');
    }

    public function marchandises(): HasMany
    {
        return $this->hasMany(Marchandise::class);
    }

    public function scopeRacines(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /** @return list<int> la catégorie et ses sous-catégories */
    public function idsAvecEnfants(): array
    {
        return [$this->id, ...$this->enfants()->pluck('id')->all()];
    }

    public function libelle(): string
    {
        return trim(($this->pictogramme ? $this->pictogramme.' ' : '').$this->nom);
    }
}
