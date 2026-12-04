<?php

namespace App\Models;

use App\Support\Texte;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Compteur des recherches tapées par les clients, pour les recherches fréquentes (REC-08). */
class Recherche extends Model
{
    protected $fillable = ['marche_id', 'terme', 'libelle', 'nombre', 'resultats', 'derniere_le'];

    protected function casts(): array
    {
        return [
            'nombre' => 'integer',
            'resultats' => 'integer',
            'derniere_le' => 'datetime',
        ];
    }

    public static function noter(string $saisie, int $resultats): void
    {
        $terme = implode(' ', Texte::mots($saisie));
        if ($terme === '' || mb_strlen($terme) > 60) {
            return;
        }

        $recherche = static::firstOrNew(['marche_id' => Marche::courant()->id, 'terme' => $terme]);
        $recherche->libelle = mb_strtolower(trim(preg_replace('/\s+/', ' ', $saisie)));
        $recherche->nombre = $recherche->nombre + 1;
        $recherche->resultats = $resultats;
        $recherche->derniere_le = now();
        $recherche->save();
    }

    /**
     * Recherches les plus tapées ces 30 derniers jours, qui ont donné des résultats.
     *
     * @return Collection<int, static>
     */
    public static function frequentes(int $nombre = 8)
    {
        return static::query()
            ->where('marche_id', Marche::courant()->id)
            ->where('resultats', '>', 0)
            ->where('derniere_le', '>=', now()->subDays(30))
            ->orderByDesc('nombre')
            ->limit($nombre)
            ->get();
    }
}
