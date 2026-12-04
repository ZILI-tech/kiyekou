<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Traduction d'un texte de l'interface : la clé est le texte français. */
class Traduction extends Model
{
    protected $fillable = ['langue_id', 'cle', 'texte', 'modifie_par'];

    protected static function booted(): void
    {
        static::saving(fn (Traduction $traduction) => $traduction->empreinte = sha1($traduction->cle));
    }

    public function langue(): BelongsTo
    {
        return $this->belongsTo(Langue::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
