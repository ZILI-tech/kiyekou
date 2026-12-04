<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un marchand signale un client à la direction (DIR-11). */
class Signalement extends Model
{
    /** @traduisible Libellés montrés dans l'interface, traduits à l'affichage avec __(). */
    public const MOTIFS = [
        'absent' => "N'est jamais venu retirer",
        'faux_numero' => 'Faux numéro ou mauvais nom',
        'comportement' => 'Comportement abusif',
        'autre' => 'Autre motif',
    ];

    public const OUVERT = 'ouvert';

    public const BLOQUE = 'bloque';

    public const CLASSE = 'classe';

    protected $fillable = ['marchand_id', 'commande_id', 'telephone', 'motif', 'details', 'statut', 'decision', 'traite_par', 'traite_le'];

    protected function casts(): array
    {
        return ['traite_le' => 'datetime'];
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_par');
    }

    public function libelleMotif(): string
    {
        return __(self::MOTIFS[$this->motif] ?? $this->motif);
    }

    public function libelleStatut(): string
    {
        return match ($this->statut) {
            self::BLOQUE => __('Numéro bloqué'),
            self::CLASSE => __('Classé sans suite'),
            default => __('À traiter'),
        };
    }
}
