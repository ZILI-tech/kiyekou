<?php

namespace App\Models;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Enums\Sexe;
use App\Enums\StatutMarchand;
use App\Support\Texte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Marchand extends Model
{
    /** @traduisible Libellés montrés dans l'interface, traduits à l'affichage avec __(). */
    public const JOURS = [
        'lun' => 'Lundi', 'mar' => 'Mardi', 'mer' => 'Mercredi', 'jeu' => 'Jeudi',
        'ven' => 'Vendredi', 'sam' => 'Samedi', 'dim' => 'Dimanche',
    ];

    protected $fillable = [
        'user_id', 'marche_id', 'zone_id', 'nom_commercial', 'sexe', 'description', 'je_vends_aussi',
        'installation', 'allee', 'numero_emplacement', 'repere', 'latitude', 'longitude', 'precision_gps',
        'photo', 'photo_emplacement', 'whatsapp', 'telephone2', 'contact_public', 'jours_presence',
        'horaires', 'nif', 'numero_attribue', 'statut', 'motif_statut', 'emplacement_a_valider',
        'inscrit_par', 'valide_par', 'valide_le', 'reseau_paiement', 'numero_paiement',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutMarchand::class,
            'installation' => Installation::class,
            'sexe' => Sexe::class,
            'jours_presence' => 'array',
            'contact_public' => 'boolean',
            'emplacement_a_valider' => 'boolean',
            'valide_le' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'precision_gps' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function marche(): BelongsTo
    {
        return $this->belongsTo(Marche::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function secteurs(): BelongsToMany
    {
        return $this->belongsToMany(Secteur::class, 'marchand_secteur');
    }

    public function types(): BelongsToMany
    {
        return $this->belongsToMany(TypeCommerce::class, 'marchand_type_commerce', 'marchand_id', 'type_commerce_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Categorie::class, 'categorie_marchand');
    }

    public function marchandises(): HasMany
    {
        return $this->hasMany(Marchandise::class);
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function ventes(): HasMany
    {
        return $this->hasMany(Vente::class);
    }

    public function inscripteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inscrit_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function visites(): HasMany
    {
        return $this->hasMany(VisiteMarchand::class);
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class);
    }

    /** Code du jour (« lun » … « dim ») utilisé pour les jours de présence. */
    public static function codeJour(?\DateTimeInterface $date = null): string
    {
        $jour = (int) Carbon::instance($date ?? now())->dayOfWeekIso;

        return array_keys(self::JOURS)[$jour - 1];
    }

    /** Marchands qui ont déclaré être au marché aujourd'hui (ACC-08). */
    public function scopePresentsAujourdhui(Builder $query): Builder
    {
        return $query->whereJsonContains('jours_presence', self::codeJour());
    }

    public function estPresentAujourdhui(): bool
    {
        return in_array(self::codeJour(), $this->jours_presence ?? [], true);
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(Mouvement::class);
    }

    public function reversements(): HasMany
    {
        return $this->hasMany(Reversement::class);
    }

    /** Ce que la direction doit au marchand : ventes payées en ligne et remises, moins les reversements. */
    public function solde(): int
    {
        return (int) $this->mouvements()->sum('montant');
    }

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('statut', StatutMarchand::Actif->value);
    }

    public function estActif(): bool
    {
        return $this->statut === StatutMarchand::Actif;
    }

    /** Texte normalisé utilisé par la recherche « Marchands qui peuvent en avoir » (REC-06). */
    public function majRecherche(): void
    {
        $this->load('categories');
        $texte = implode(' ', array_filter([
            $this->nom_commercial,
            $this->je_vends_aussi,
            $this->description,
            $this->categories->pluck('nom')->implode(' '),
        ]));

        $this->forceFill(['recherche' => Texte::normaliser($texte)])->saveQuietly();
    }

    /** « Zone vivrier, allée 3, n° 12 » */
    public function emplacement(): string
    {
        return implode(', ', array_filter([
            $this->zone?->nom,
            $this->allee ? __('allée :allee', ['allee' => $this->allee]) : null,
            $this->numero_emplacement ? __('n° :numero', ['numero' => $this->numero_emplacement]) : null,
        ]));
    }

    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->nom_commercial)) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($m) => mb_substr($m, 0, 1), array_slice($mots, 0, 2))));
    }

    public function itineraireUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.$this->latitude.','.$this->longitude;
    }

    /** @return Collection<int, TypeCommerce> */
    public function typesDeFamille(FamilleType $famille): Collection
    {
        return $this->types->filter(fn (TypeCommerce $type) => $type->famille === $famille)->values();
    }

    public function joursLisibles(): string
    {
        $jours = $this->jours_presence ?? [];
        if (count($jours) === 7) {
            return __('Tous les jours');
        }

        return implode(', ', array_map(fn ($j) => __(self::JOURS[$j] ?? $j), $jours));
    }
}
