<?php

namespace App\Models;

use App\Enums\StatutCommande;
use App\Notifications\CommandeExpiree;
use App\Services\Livraisons;
use App\Services\Paiements;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    protected $fillable = [
        'code', 'marchand_id', 'client_id', 'client_nom', 'client_telephone', 'client_whatsapp',
        'client_quartier', 'heure_passage', 'note', 'statut', 'total_estime', 'total_final',
        'limite_retrait', 'acceptee_le', 'prete_le', 'livree_le', 'annulee_le', 'expiree_le',
        'annulee_par', 'motif_annulation', 'panier_id', 'alerte_expiration_le',
        'paiement_id', 'montant_paye', 'payee_le', 'livraison_id',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutCommande::class,
            'total_estime' => 'integer',
            'total_final' => 'integer',
            'limite_retrait' => 'datetime',
            'acceptee_le' => 'datetime',
            'prete_le' => 'datetime',
            'livree_le' => 'datetime',
            'annulee_le' => 'datetime',
            'expiree_le' => 'datetime',
            'alerte_expiration_le' => 'datetime',
            'montant_paye' => 'integer',
            'payee_le' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function panier(): BelongsTo
    {
        return $this->belongsTo(Panier::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCommande::class);
    }

    public function vente(): HasOne
    {
        return $this->hasOne(Vente::class);
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class);
    }

    public function remboursements(): HasMany
    {
        return $this->hasMany(Remboursement::class);
    }

    /** État montré au client : une commande remise au livreur n'est pas encore livrée chez lui. */
    public function libelleClient(): string
    {
        if ($this->livraison && $this->statut === StatutCommande::Livree && $this->livraison->statut !== Livraison::LIVREE) {
            return __('Remise au livreur');
        }

        return $this->statut->libelle();
    }

    public function explicationClient(): string
    {
        if ($this->livraison && $this->livraison->estEnCours()) {
            return match ($this->statut) {
                StatutCommande::Prete => __('Votre commande est prête : le livreur va la chercher.'),
                StatutCommande::Livree => __('Le livreur a récupéré votre commande.'),
                default => $this->statut->explication(),
            };
        }

        return $this->statut->explication();
    }

    /** Payée en ligne (Mixx by Yas ou Flooz) : rien à encaisser au retrait. */
    public function estPayee(): bool
    {
        return $this->payee_le !== null;
    }

    public function scopeOuvertes(Builder $query): Builder
    {
        return $query->whereIn('statut', array_map(fn ($s) => $s->value, StatutCommande::ouverts()));
    }

    public function estOuverte(): bool
    {
        return $this->statut->estOuvert();
    }

    /** Somme des lignes disponibles dont le prix est connu. */
    public function totalCalcule(): int
    {
        return (int) $this->lignes
            ->where('indisponible', false)
            ->sum(fn (LigneCommande $ligne) => $ligne->montant ?? 0);
    }

    /** Une ligne libre encore sans prix empêche de marquer la commande prête. */
    public function aDesPrixManquants(): bool
    {
        return $this->lignes->contains(fn (LigneCommande $l) => ! $l->indisponible && $l->prix_unitaire === null);
    }

    public function totalAffiche(): int
    {
        return $this->total_final ?? $this->total_estime;
    }

    /** Coordonnées masquées au marchand 30 jours après la remise (RG-10). */
    public function coordonneesMasquees(): bool
    {
        return $this->livree_le !== null && $this->livree_le->lt(now()->subDays(30));
    }

    /** Commande ouverte dont la limite de retrait approche (alerte et page de suivi). */
    public function expireBientot(): bool
    {
        if (! $this->estOuverte() || ! $this->limite_retrait || $this->limite_retrait->isPast()) {
            return false;
        }

        return $this->limite_retrait->lte(now()->addHours(Marche::courant()->alerte_expiration_heures));
    }

    public function expirerSiDepassee(): void
    {
        if ($this->estOuverte() && $this->limite_retrait && $this->limite_retrait->isPast()) {
            $this->update(['statut' => StatutCommande::Expiree, 'expiree_le' => now()]);
            $this->marchand?->user?->notify(new CommandeExpiree($this));
            // Payée en ligne puis jamais retirée : le client est remboursé.
            Paiements::ajuster($this);
            Livraisons::suivre($this->livraison);
        }
    }

    /** Expire toutes les commandes ouvertes dont le délai de retrait est dépassé (RG-13). */
    public static function expirerEnRetard(): int
    {
        $commandes = static::ouvertes()
            ->where('limite_retrait', '<', now())
            ->with('marchand.user')
            ->get();

        $commandes->each->expirerSiDepassee();

        return $commandes->count();
    }
}
