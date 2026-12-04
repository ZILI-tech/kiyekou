<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Numéro de client qui ne peut plus commander, bloqué par la direction (DIR-11). */
class NumeroBloque extends Model
{
    protected $table = 'numeros_bloques';

    protected $fillable = ['telephone', 'motif', 'bloque_par', 'signalement_id'];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bloque_par');
    }

    public function signalement(): BelongsTo
    {
        return $this->belongsTo(Signalement::class);
    }

    public static function estBloque(?string $telephone): bool
    {
        return $telephone !== null && $telephone !== '' && static::where('telephone', $telephone)->exists();
    }
}
