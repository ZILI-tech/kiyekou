<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marche extends Model
{
    protected $fillable = [
        'nom', 'ville', 'presentation', 'photo', 'jours_ouverture', 'horaires',
        'latitude', 'longitude', 'zoom', 'telephone_contact', 'email_contact',
        'delai_expiration_heures', 'max_commandes_ouvertes',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'zoom' => 'integer',
            'delai_expiration_heures' => 'integer',
            'max_commandes_ouvertes' => 'integer',
        ];
    }

    /**
     * Le marché servi par cette installation. La V1 n'en ouvre qu'un ;
     * il est créé avec des valeurs par défaut s'il n'existe pas encore.
     */
    public static function courant(): self
    {
        if (app()->bound('marche.courant')) {
            return app('marche.courant');
        }

        $marche = static::query()->orderBy('id')->first() ?? static::create([
            'nom' => 'Mon marché',
            'latitude' => 6.1319,
            'longitude' => 1.2228,
        ]);
        app()->instance('marche.courant', $marche);

        return $marche;
    }

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }

    public function marchands(): HasMany
    {
        return $this->hasMany(Marchand::class);
    }
}
