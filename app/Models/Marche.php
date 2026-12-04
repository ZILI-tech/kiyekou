<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Marche extends Model
{
    protected $fillable = [
        'nom', 'ville', 'presentation', 'photo', 'jours_ouverture', 'horaires',
        'latitude', 'longitude', 'zoom', 'telephone_contact', 'email_contact',
        'delai_expiration_heures', 'max_commandes_ouvertes', 'delai_prix_jours', 'alerte_expiration_heures',
        'sms_evenements', 'paiement_en_ligne', 'commission_paiement', 'livraison_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'zoom' => 'integer',
            'delai_expiration_heures' => 'integer',
            'max_commandes_ouvertes' => 'integer',
            'delai_prix_jours' => 'integer',
            'alerte_expiration_heures' => 'integer',
            'sms_evenements' => 'array',
            'paiement_en_ligne' => 'boolean',
            'commission_paiement' => 'float',
            'livraison_active' => 'boolean',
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

    /** Un SMS part-il pour cet événement ? Sans choix enregistré, tous les événements sont actifs. */
    public function smsPour(string $evenement): bool
    {
        return $this->sms_evenements === null || in_array($evenement, $this->sms_evenements, true);
    }

    /** Date avant laquelle un prix inchangé est « à confirmer » (RG-19). */
    public function limitePrixAJour(): Carbon
    {
        return now()->subDays(max(1, (int) ($this->delai_prix_jours ?? 14)));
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
