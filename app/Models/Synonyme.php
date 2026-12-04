<?php

namespace App\Models;

use App\Support\Texte;
use Illuminate\Database\Eloquent\Model;

/** Deux façons de nommer la même chose : « arachide » et « cacahuète » (REC-07). */
class Synonyme extends Model
{
    protected $fillable = ['marche_id', 'terme', 'equivalent', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Synonyme $synonyme) {
            $synonyme->terme_normalise = implode(' ', Texte::mots($synonyme->terme));
            $synonyme->equivalent_normalise = implode(' ', Texte::mots($synonyme->equivalent));
        });
        static::saved(fn () => app()->forgetInstance('synonymes.actifs'));
        static::deleted(fn () => app()->forgetInstance('synonymes.actifs'));
    }

    /**
     * Paires actives du marché, chargées une fois par requête.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function paires(): array
    {
        if (app()->bound('synonymes.actifs')) {
            return app('synonymes.actifs');
        }

        $paires = static::query()
            ->where('marche_id', Marche::courant()->id)
            ->where('actif', true)
            ->get(['terme_normalise', 'equivalent_normalise'])
            ->filter(fn (Synonyme $s) => $s->terme_normalise !== '' && $s->equivalent_normalise !== '')
            ->map(fn (Synonyme $s) => [$s->terme_normalise, $s->equivalent_normalise])
            ->values()
            ->all();
        app()->instance('synonymes.actifs', $paires);

        return $paires;
    }
}
