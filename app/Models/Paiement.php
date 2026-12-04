<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Paiement Mixx by Yas ou Flooz d'une commande ou d'un panier, sur le compte du marché (lot 3). */
class Paiement extends Model
{
    public const EN_ATTENTE = 'en_attente';

    public const REUSSI = 'reussi';

    public const ECHOUE = 'echoue';

    public const EXPIRE = 'expire';

    public const RESEAUX = ['mixx' => 'Mixx by Yas', 'flooz' => 'Flooz'];

    protected $fillable = [
        'reference', 'marche_id', 'commande_id', 'panier_id', 'montant', 'reseau', 'telephone', 'statut', 'pilote',
        'reference_operateur', 'message', 'verifie_le', 'confirme_le',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'integer',
            'verifie_le' => 'datetime',
            'confirme_le' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public static function nouvelleReference(): string
    {
        do {
            $reference = 'KP-'.Str::upper(Str::random(12));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function panier(): BelongsTo
    {
        return $this->belongsTo(Panier::class);
    }

    /** Commandes couvertes et part de chacune. */
    public function commandes(): BelongsToMany
    {
        return $this->belongsToMany(Commande::class, 'paiement_commande')->withPivot('montant');
    }

    public function remboursements(): HasMany
    {
        return $this->hasMany(Remboursement::class);
    }

    /** Code que voit le client : celui du panier ou de la commande payée. */
    public function codeObjet(): string
    {
        return $this->panier?->code ?? $this->commande?->code ?? '';
    }

    public function libelleReseau(): string
    {
        return self::RESEAUX[$this->reseau] ?? $this->reseau;
    }

    public function libelleStatut(): string
    {
        return match ($this->statut) {
            self::REUSSI => __('Payé'),
            self::ECHOUE => __('Refusé'),
            self::EXPIRE => __('Abandonné'),
            default => __('En attente'),
        };
    }

    public function tonStatut(): string
    {
        return match ($this->statut) {
            self::REUSSI => 'badge-feuille',
            self::ECHOUE => 'badge-piment',
            self::EXPIRE => 'badge-cendre',
            default => 'badge-mais',
        };
    }

    public function estSimule(): bool
    {
        return $this->pilote === 'simulation';
    }

    /**
     * Réseau le plus probable d'un numéro togolais, pour présélectionner le bon bouton :
     * 70 à 73 et 90 à 93 chez Yas, 78, 79 et 96 à 99 chez Moov. Le client peut toujours changer.
     */
    public static function reseauProbable(?string $telephone): string
    {
        return in_array(substr((string) $telephone, 0, 2), ['78', '79', '96', '97', '98', '99'], true) ? 'flooz' : 'mixx';
    }
}
