<?php

namespace App\Models;

use App\Enums\StatutCommande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Livraison à domicile d'une commande, ou de toutes les commandes d'un panier (lot 3).
 * Le livreur récupère chaque commande chez son marchand, puis la remet au client contre le code
 * de remise que seul le client connaît. Les frais se paient au livreur, à la livraison.
 */
class Livraison extends Model
{
    public const A_PRENDRE = 'a_prendre';

    public const ATTRIBUEE = 'attribuee';

    public const EN_ROUTE = 'en_route';

    public const LIVREE = 'livree';

    public const ANNULEE = 'annulee';

    protected $fillable = [
        'marche_id', 'quartier_id', 'adresse', 'client_nom', 'client_telephone', 'frais', 'code_remise', 'statut',
        'livreur_id', 'attribuee_le', 'en_route_le', 'livree_le', 'annulee_le', 'motif_annulation', 'note_livreur',
    ];

    protected $hidden = ['code_remise'];

    protected function casts(): array
    {
        return [
            'frais' => 'integer',
            'attribuee_le' => 'datetime',
            'en_route_le' => 'datetime',
            'livree_le' => 'datetime',
            'annulee_le' => 'datetime',
        ];
    }

    public function quartier(): BelongsTo
    {
        return $this->belongsTo(QuartierLivraison::class, 'quartier_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'livreur_id');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function scopeEnCours(Builder $query): Builder
    {
        return $query->whereIn('statut', [self::A_PRENDRE, self::ATTRIBUEE, self::EN_ROUTE]);
    }

    public function estEnCours(): bool
    {
        return in_array($this->statut, [self::A_PRENDRE, self::ATTRIBUEE, self::EN_ROUTE], true);
    }

    /** Code de la commande ou du panier : c'est le QR code que le livreur présente aux marchands. */
    public function code(): string
    {
        $commande = $this->commandes->first();

        return $commande?->panier?->code ?? $commande?->code ?? '';
    }

    public function libelleStatut(): string
    {
        return match ($this->statut) {
            self::A_PRENDRE => __('En attente d\'un livreur'),
            self::ATTRIBUEE => __('Livreur en chemin vers les marchands'),
            self::EN_ROUTE => __('En route vers vous'),
            self::LIVREE => __('Livrée'),
            default => __('Livraison annulée'),
        };
    }

    public function ton(): string
    {
        return match ($this->statut) {
            self::A_PRENDRE => 'badge-mais',
            self::ATTRIBUEE, self::EN_ROUTE => 'badge-teinture',
            self::LIVREE => 'badge-feuille',
            default => 'badge-cendre',
        };
    }

    /** Commandes encore à récupérer chez les marchands, ou déjà récupérées (hors annulées et expirées). */
    public function commandesActives()
    {
        return $this->commandes->reject(fn (Commande $c) => in_array($c->statut, [StatutCommande::Annulee, StatutCommande::Expiree], true));
    }

    /** Ce que le livreur avance aux marchands : les commandes qui ne sont pas payées en ligne. */
    public function aAvancer(): int
    {
        return (int) $this->commandesActives()->reject(fn (Commande $c) => $c->estPayee())->sum(fn (Commande $c) => $c->totalCalcule());
    }

    /** Ce que le livreur encaisse chez le client : marchandises non payées en ligne, et frais de livraison. */
    public function aEncaisser(): int
    {
        return $this->aAvancer() + $this->frais;
    }
}
