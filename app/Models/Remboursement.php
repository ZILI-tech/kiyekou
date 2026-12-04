<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Argent rendu au client sur son numéro Mixx by Yas ou Flooz, par la direction du marché. */
class Remboursement extends Model
{
    public const A_FAIRE = 'a_faire';

    public const EFFECTUE = 'effectue';

    /** @traduisible Libellés montrés dans l'interface, traduits à l'affichage avec __(). */
    public const MOTIFS = [
        'annulation' => 'Commande annulée',
        'expiration' => 'Commande expirée',
        'indisponible' => 'Article indisponible',
        'deja_fermee' => 'Commande déjà terminée au moment du paiement',
    ];

    protected $fillable = [
        'paiement_id', 'commande_id', 'montant', 'reseau', 'telephone', 'motif', 'statut', 'reference', 'effectue_par', 'effectue_le',
    ];

    protected function casts(): array
    {
        return ['montant' => 'integer', 'effectue_le' => 'datetime'];
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'effectue_par');
    }

    public function libelleMotif(): string
    {
        return __(self::MOTIFS[$this->motif] ?? $this->motif);
    }

    public function estFait(): bool
    {
        return $this->statut === self::EFFECTUE;
    }
}
