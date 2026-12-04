<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commandes passées en une fois chez plusieurs marchands : une commande par marchand,
 * un seul code et un seul QR code pour le client (RG-07, CMD-14).
 */
class Panier extends Model
{
    public const ASSISTANT = 'assistant';

    public const PANIER = 'panier';

    protected $fillable = [
        'code', 'marche_id', 'client_id', 'client_nom', 'client_telephone', 'client_whatsapp',
        'client_quartier', 'heure_passage', 'note', 'total_estime', 'origine', 'budget', 'plat_id',
    ];

    protected function casts(): array
    {
        return [
            'total_estime' => 'integer',
            'budget' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class);
    }

    public function plat(): BelongsTo
    {
        return $this->belongsTo(Plat::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function estOuvert(): bool
    {
        return $this->commandes->contains(fn (Commande $c) => $c->estOuverte());
    }

    /** Total affiché : totaux finaux des commandes quand ils sont connus, hors commandes annulées ou expirées. */
    public function totalAffiche(): int
    {
        return (int) $this->commandes
            ->filter(fn (Commande $c) => ! in_array($c->statut->value, ['annulee', 'expiree'], true))
            ->sum(fn (Commande $c) => $c->totalAffiche());
    }
}
