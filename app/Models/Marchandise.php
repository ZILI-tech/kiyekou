<?php

namespace App\Models;

use App\Enums\StatutMarchand;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Marchandise extends Model
{
    protected $fillable = [
        'marchand_id', 'categorie_id', 'unite_id', 'designation', 'description', 'prix',
        'quantite', 'disponible', 'visible', 'premiere_necessite', 'photo',
    ];

    protected function casts(): array
    {
        return [
            'prix' => 'integer',
            'quantite' => 'float',
            'disponible' => 'boolean',
            'visible' => 'boolean',
            'premiere_necessite' => 'boolean',
            'prix_maj_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Marchandise $marchandise) {
            if (! $marchandise->exists || $marchandise->isDirty('prix')) {
                $marchandise->prix_maj_le = now();
            }
            // Épuisée dès que la quantité suivie tombe à zéro (VIT-04).
            if ($marchandise->quantite !== null && $marchandise->quantite <= 0) {
                $marchandise->disponible = false;
            }
            if ($marchandise->isDirty(['designation', 'description', 'categorie_id']) || blank($marchandise->recherche)) {
                $categorie = Categorie::find($marchandise->categorie_id);
                $marchandise->recherche = Texte::normaliser(
                    $marchandise->designation.' '.$marchandise->description.' '.$categorie?->nom
                );
            }
        });
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(Unite::class);
    }

    /** Marchandises proposées au public : disponibles, visibles, chez un marchand actif. */
    public function scopeEnVente(Builder $query): Builder
    {
        return $query->where('marchandises.disponible', true)
            ->where('marchandises.visible', true)
            ->whereHas('marchand', fn (Builder $q) => $q->where('statut', StatutMarchand::Actif->value));
    }

    public function scopePremiereNecessite(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('marchandises.premiere_necessite', true)
            ->orWhereHas('categorie', fn (Builder $c) => $c->where('premiere_necessite', true)));
    }

    public function estPremiereNecessite(): bool
    {
        return $this->premiere_necessite || (bool) $this->categorie?->premiere_necessite;
    }

    /** Diminue le stock suivi après une vente (RG-14). */
    public function retirerDuStock(float $quantite): void
    {
        if ($this->quantite === null) {
            return;
        }
        $this->quantite = max(0, $this->quantite - $quantite);
        $this->save();
    }
}
