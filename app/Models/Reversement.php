<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Argent reversé par la direction au marchand : ses ventes payées en ligne (lot 3). */
class Reversement extends Model
{
    /** @traduisible Libellés montrés dans l'interface, traduits à l'affichage avec __(). */
    public const MOYENS = ['mixx' => 'Mixx by Yas', 'flooz' => 'Flooz', 'especes' => 'Espèces'];

    protected $fillable = ['marchand_id', 'montant', 'reseau', 'telephone', 'reference', 'note', 'effectue_par', 'effectue_le'];

    protected function casts(): array
    {
        return ['montant' => 'integer', 'effectue_le' => 'datetime'];
    }

    public function marchand(): BelongsTo
    {
        return $this->belongsTo(Marchand::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'effectue_par');
    }

    public function libelleMoyen(): string
    {
        return __(self::MOYENS[$this->reseau] ?? $this->reseau);
    }
}
